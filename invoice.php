<?php
require __DIR__ . '/includes/bootstrap.php';

$u = user();
if (!$u) {
    redirect('login.php');
}

$pdo = db();
$no = get_str('no');
$sql = 'SELECT p.*, pl.nama AS nama_plg, pl.alamat AS alamat_plg, pl.no_tlp AS tlp_plg,
               pk.nama_paket, pk.harga AS harga_paket, pk.durasi_jam, pk.jumlah_personel,
               b.no_pembayaran, b.tgl_bayar, b.metode_bayar, b.status_verifikasi
          FROM pesanan p
          JOIN pelanggan pl ON pl.id_plg = p.id_plg
          LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
          LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
         WHERE p.no_pesanan = ?';
$par = [$no];
if ($u['role'] === 'pelanggan') {
    $sql .= ' AND p.id_plg = ?';
    $par[] = $u['id'];
}
$st = $pdo->prepare($sql);
$st->execute($par);
$p = $st->fetch();

if (!$p) {
    http_response_code(403);
    exit('Invoice tidak ditemukan atau Anda tidak memiliki akses.');
}

$det = $pdo->prepare('SELECT d.*, a.nama_alat FROM detail_pesanan d JOIN alat_musik a ON a.kd_alat = d.kd_alat WHERE d.no_pesanan = ?');
$det->execute([$no]);
$items = $det->fetchAll();

$noInv = $p['no_invoice'] ?: ('INV-' . str_replace('-', '', $p['tgl_pesanan']) . '-' . $p['no_pesanan']);
$judul = 'Invoice ' . $noInv;
require __DIR__ . '/includes/header.php';
?>
<style>
@media print {
  .ann, header, footer, .no-print { display: none !important; }
  main { padding: 0; max-width: 100%; }
  .card { border: 0; padding: 0; }
}
</style>

<div class="head no-print">
  <h1>Invoice Pemesanan</h1>
  <div class="actions" style="margin-top:0">
    <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
    <a class="btn s" href="<?= e(url($u['role'] === 'admin' ? 'admin/pesanan-detail.php?no=' . urlencode($no) : 'pesanan-saya.php')) ?>">Kembali</a>
  </div>
</div>

<div class="card" style="max-width:820px;margin:16px auto">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:16px;border-bottom:2px solid var(--tx);padding-bottom:16px;margin-bottom:20px">
    <div>
      <div style="font:600 24px var(--se);color:var(--pr)">Sanggar Sinar Muda</div>
      <div class="mt" style="font-size:13px">Kesenian Musik Tradisional Gambang Kromong Betawi<br><?= e(sanggar('alamat')) ?> · Telp/WA: <?= e(sanggar('telepon')) ?></div>
    </div>
    <div style="text-align:right">
      <div style="font-size:12px;text-transform:uppercase;letter-spacing:.08em" class="mt">Invoice</div>
      <div style="font-weight:600;font-size:16px"><?= e($noInv) ?></div>
      <div class="mt" style="font-size:13px">Tanggal Terbit: <?= e($p['tgl_pesanan']) ?></div>
      <div style="margin-top:6px"><?= status_badge($p['status_verifikasi'] === 'Terverifikasi' ? 'Terverifikasi' : $p['status_pesanan']) ?></div>
    </div>
  </div>

  <div class="two" style="margin-bottom:20px">
    <div>
      <div class="mt" style="font-size:12px">DITAGIHKAN KEPADA:</div>
      <b><?= e($p['nama_pemesan'] ?: $p['nama_plg']) ?></b><br>
      <span class="mt"><?= e($p['no_wa_pemesan'] ?: $p['tlp_plg'] ?: '-') ?></span><br>
      <span class="mt"><?= e($p['alamat_plg'] ?: '-') ?></span>
    </div>
    <div>
      <div class="mt" style="font-size:12px">DETAIL PELAKSANAAN ACARA:</div>
      <b><?= e($p['jenis_acara'] ?: 'Pertunjukan / Sewa') ?></b><br>
      Tanggal & Jam: <?= e($p['tgl_acara']) ?> pukul <?= e(substr($p['jam_acara'], 0, 5)) ?> WIB<br>
      Lokasi: <?= e($p['lokasi_acara'] ?: '-') ?>
    </div>
  </div>

  <div class="tbl">
    <table>
      <tr><th>Deskripsi Layanan / Alat Musik</th><th>Qty</th><th>Harga Satuan</th><th>Subtotal</th></tr>
      <?php if ($p['kd_paket'] !== null): ?>
      <tr>
        <td><b><?= e($p['nama_paket']) ?></b> (Durasi <?= (int) $p['durasi_jam'] ?> jam, <?= (int) $p['jumlah_personel'] ?> personel + transportasi)</td>
        <td>1</td>
        <td><?= e(rupiah($p['harga_paket'])) ?></td>
        <td><?= e(rupiah($p['harga_paket'])) ?></td>
      </tr>
      <?php endif; ?>
      <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['nama_alat']) ?></td>
        <td><?= (int) $it['jumlah'] ?></td>
        <td><?= e(rupiah($it['harga_sewa'])) ?></td>
        <td><?= e(rupiah($it['jumlah'] * $it['harga_sewa'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div style="max-width:340px;margin-left:auto;margin-top:16px">
    <div class="sum"><span>Biaya Transportasi</span><span><?= $p['kd_paket'] !== null ? 'Termasuk Paket' : e(rupiah($p['biaya_transportasi'])) ?></span></div>
    <?php if ((float) ($p['diskon'] ?? 0) > 0): ?>
      <div class="sum"><span>Diskon</span><span>- <?= e(rupiah($p['diskon'])) ?></span></div>
    <?php endif; ?>
    <div class="sum t"><span>Total Pembayaran</span><span><?= e(rupiah($p['total'])) ?></span></div>
  </div>

  <div style="margin-top:24px;padding-top:16px;border-top:1px solid var(--ln);font-size:13px" class="mt">
    <?php if ($p['no_pembayaran']): ?>
      Pembayaran: <b><?= e($p['no_pembayaran']) ?></b> via <?= e($p['metode_bayar']) ?> (<?= e($p['tgl_bayar']) ?>) · Status: <b><?= e($p['status_verifikasi']) ?></b>
    <?php else: ?>
      Status Pembayaran: Belum lunas. Pembayaran dapat dilakukan melalui rekening <?= e(sanggar('rekening')) ?> atau metode online di halaman Pesanan Saya.
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>