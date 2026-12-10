<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$q      = get_str('q');
$status = get_str('status');
$sort   = get_str('sort');
$dir    = get_str('dir') === 'asc' ? 'asc' : 'desc';
$sorts  = ['no' => 'p.no_pesanan', 'acara' => 'p.tgl_acara', 'total' => 'p.total'];
if (!isset($sorts[$sort])) { $sort = 'acara'; }
if (!in_array($status, STATUS_PESANAN, true)) { $status = ''; }

$where = [];
$par = [];
if ($status !== '') { $where[] = 'p.status_pesanan = ?'; $par[] = $status; }
if ($q !== '') {
    $where[] = '(p.no_pesanan LIKE ? OR pl.nama LIKE ? OR p.lokasi_acara LIKE ?)';
    $like = '%' . $q . '%';
    array_push($par, $like, $like, $like);
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$from = 'FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
         LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
         LEFT JOIN personel pr ON pr.id_personel = p.id_personel
         LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan';

$per = 10;
$hal = halaman();
$st = $pdo->prepare("SELECT COUNT(*) FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg $w");
$st->execute($par);
$total = (int) $st->fetchColumn();
$hal = min($hal, max(1, (int) ceil($total / $per)));
$offset = ($hal - 1) * $per;

$st = $pdo->prepare(
    "SELECT p.no_pesanan, p.tgl_acara, p.jam_acara, p.total, p.status_pesanan, p.kd_paket, p.pakai_personel,
            p.id_personel, pl.nama AS pelanggan, pk.nama_paket, pr.nama AS personel, b.status_verifikasi
     $from $w ORDER BY {$sorts[$sort]} $dir, p.no_pesanan DESC LIMIT $per OFFSET $offset"
);
$st->execute($par);
$rows = $st->fetchAll();

$judul = 'Pesanan';
$aktif = 'admin';
$sub_aktif = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="head"><h1>Pesanan</h1><span class="mt"><?= $total ?> pesanan</span></div>
<form method="get" class="tools">
  <input name="q" placeholder="Cari no. pesanan, pelanggan, lokasi" value="<?= e($q) ?>" aria-label="Cari">
  <select name="status" aria-label="Status">
    <option value="">Semua status</option>
    <?php foreach (STATUS_PESANAN as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <button class="btn s" style="flex:0">Terapkan</button>
</form>

<?php if (!$rows): ?>
  <div class="empty">Tidak ada pesanan yang cocok.</div>
<?php else: ?>
<div class="tbl"><table>
  <tr>
    <th><?= sort_link('No.', 'no', $sort, $dir) ?></th><th>Pelanggan</th>
    <th><?= sort_link('Tgl acara', 'acara', $sort, $dir) ?></th><th>Pesanan</th><th>Personel</th>
    <th><?= sort_link('Total', 'total', $sort, $dir) ?></th><th>Status</th><th>Bayar</th><th></th>
  </tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['no_pesanan']) ?></td>
    <td><?= e($r['pelanggan']) ?></td>
    <td><?= e($r['tgl_acara']) ?> <?= e(substr($r['jam_acara'], 0, 5)) ?></td>
    <td><?= $r['kd_paket'] !== null ? e($r['nama_paket']) : 'Alat terpisah' ?></td>
    <td><?= $r['pakai_personel'] ? ($r['personel'] ? e($r['personel']) : '<span class="mt">Belum ditugaskan</span>') : '<span class="mt">Tanpa personel</span>' ?></td>
    <td><?= e(rupiah($r['total'])) ?></td>
    <td><?= status_badge($r['status_pesanan']) ?></td>
    <td><?= $r['status_verifikasi'] ? status_badge($r['status_verifikasi']) : '<span class="mt">-</span>' ?></td>
    <td class="act"><a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($r['no_pesanan']))) ?>">Detail</a></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?= pagination($total, $per, $hal) ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
