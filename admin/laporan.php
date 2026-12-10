<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$dari   = get_str('dari') ?: date('Y-m-01');
$sampai = get_str('sampai') ?: date('Y-m-d');
$status = get_str('status');

$where = ['p.tgl_pesanan BETWEEN ? AND ?'];
$par = [$dari, $sampai];
if (in_array($status, STATUS_PESANAN, true)) {
    $where[] = 'p.status_pesanan = ?';
    $par[] = $status;
}
$w = 'WHERE ' . implode(' AND ', $where);

$st = $pdo->prepare(
    "SELECT p.no_pesanan, p.no_invoice, p.tgl_pesanan, p.tgl_acara, p.jenis_acara, p.total, p.status_pesanan,
            pl.nama AS pelanggan, pk.nama_paket, b.status_verifikasi, b.metode_bayar
       FROM pesanan p
       JOIN pelanggan pl ON pl.id_plg = p.id_plg
       LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
       LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
       $w ORDER BY p.tgl_pesanan ASC"
);
$st->execute($par);
$rows = $st->fetchAll();

// Export CSV kompatibel Microsoft Excel
if (get_str('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-sinar-muda-' . $dari . '-sd-' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 untuk Excel
    fputcsv($out, ['No Pesanan', 'No Invoice', 'Tgl Pesan', 'Tgl Acara', 'Pelanggan', 'Layanan', 'Jenis Acara', 'Total (Rp)', 'Status Pesanan', 'Status Bayar', 'Metode']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['no_pesanan'],
            $r['no_invoice'] ?: $r['no_pesanan'],
            $r['tgl_pesanan'],
            $r['tgl_acara'],
            $r['pelanggan'],
            $r['nama_paket'] ?: 'Sewa Alat Musik',
            $r['jenis_acara'],
            $r['total'],
            $r['status_pesanan'],
            $r['status_verifikasi'] ?: 'Belum Bayar',
            $r['metode_bayar'] ?: '-',
        ]);
    }
    fclose($out);
    exit;
}

$totalOmzet = array_sum(array_map(fn($r) => $r['status_pesanan'] !== 'Dibatalkan' ? (float) $r['total'] : 0, $rows));

$judul = 'Laporan Transaksi';
$aktif = 'admin';
$sub_aktif = 'laporan';
require __DIR__ . '/../includes/header.php';
?>
<style>@media print { .ann, header, footer, .no-print { display:none !important; } }</style>
<div class="head">
  <h1>Laporan Transaksi Sanggar Sinar Muda</h1>
  <div class="actions no-print" style="margin-top:0">
    <a class="btn s sm" href="?<?= e(http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $status, 'export' => 'csv'])) ?>">Export Excel (CSV)</a>
    <button class="btn sm" onclick="window.print()">Cetak / PDF</button>
  </div>
</div>

<form method="get" class="tools no-print">
  <div><label for="dari" style="margin-top:0">Dari Tanggal</label><input id="dari" type="date" name="dari" value="<?= e($dari) ?>"></div>
  <div><label for="sampai" style="margin-top:0">Sampai Tanggal</label><input id="sampai" type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  <div><label for="status" style="margin-top:0">Status</label>
    <select id="status" name="status">
      <option value="">Semua Status</option>
      <?php foreach (STATUS_PESANAN as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select>
  </div>
  <button class="btn s" style="flex:0;align-self:end">Tampilkan</button>
</form>

<div class="card" style="margin-bottom:16px">
  Periode: <b><?= e($dari) ?></b> s.d. <b><?= e($sampai) ?></b> · Jumlah Transaksi: <b><?= count($rows) ?></b> · Total Nilai Transaksi Aktif: <b><?= e(rupiah($totalOmzet)) ?></b>
</div>

<div class="tbl">
  <table>
    <tr><th>No. Pesanan</th><th>Tgl Pesan</th><th>Tgl Acara</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Status</th><th>Pembayaran</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['no_pesanan']) ?></td>
      <td><?= e($r['tgl_pesanan']) ?></td>
      <td><?= e($r['tgl_acara']) ?></td>
      <td><?= e($r['pelanggan']) ?></td>
      <td><?= e($r['nama_paket'] ?: 'Sewa Alat') ?></td>
      <td><?= e(rupiah($r['total'])) ?></td>
      <td><?= status_badge($r['status_pesanan']) ?></td>
      <td><?= e($r['status_verifikasi'] ?: 'Belum Bayar') ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>