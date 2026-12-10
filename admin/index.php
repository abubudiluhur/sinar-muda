<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$total_pelanggan = (int) $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();
$total_pesanan   = (int) $pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
$pesanan_tunggu  = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'")->fetchColumn();
$pesanan_selesai = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn();
$bayar_tunggu    = (int) $pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status_verifikasi = 'Menunggu'")->fetchColumn();
$pendapatan      = (float) $pdo->query("SELECT COALESCE(SUM(jum_bayar),0) FROM pembayaran WHERE status_verifikasi = 'Terverifikasi'")->fetchColumn();

// Data Grafik Pendapatan 6 Bulan Terakhir
$grafikRows = $pdo->query(
    "SELECT DATE_FORMAT(tgl_bayar, '%Y-%m') AS bln, COALESCE(SUM(jum_bayar),0) AS omzet, COUNT(*) AS trx
       FROM pembayaran
      WHERE status_verifikasi = 'Terverifikasi' AND tgl_bayar >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
      GROUP BY bln ORDER BY bln ASC"
)->fetchAll();

$butuh_personel = $pdo->query(
    "SELECT p.no_pesanan, p.tgl_acara, pl.nama
       FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
      WHERE p.pakai_personel = 1 AND p.id_personel IS NULL AND p.status_pesanan <> 'Dibatalkan'
      ORDER BY p.tgl_acara"
)->fetchAll();

$butuh_konfirmasi = $pdo->query(
    "SELECT p.no_pesanan, p.tgl_acara, p.lokasi_acara, pl.nama
       FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
      WHERE p.kd_paket IS NULL AND p.status_pesanan = 'Menunggu'
      ORDER BY p.tgl_acara"
)->fetchAll();

$terbaru = $pdo->query(
    "SELECT p.no_pesanan, p.tgl_acara, p.total, p.status_pesanan, pl.nama AS pelanggan
       FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
      ORDER BY p.tgl_pesanan DESC, p.no_pesanan DESC LIMIT 6"
)->fetchAll();

$judul = 'Dashboard Bisnis';
$aktif = 'admin';
$sub_aktif = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="head">
  <h1>Dashboard Bisnis Sanggar</h1>
  <div class="actions" style="margin-top:0">
    <a class="btn s sm" href="<?= e(url('admin/pesanan-baru.php')) ?>">+ Catat Pesanan Manual</a>
    <a class="btn sm" href="<?= e(url('admin/laporan.php')) ?>">Export Laporan</a>
  </div>
</div>

<div class="grid" style="margin:20px 0 28px;grid-template-columns:repeat(auto-fit,minmax(165px,1fr))">
  <div class="card"><div class="mt">Total Pelanggan</div><div class="kpi"><?= $total_pelanggan ?></div></div>
  <div class="card"><div class="mt">Total Transaksi</div><div class="kpi"><?= $total_pesanan ?></div></div>
  <div class="card"><div class="mt">Pesanan Menunggu</div><div class="kpi"><?= $pesanan_tunggu ?></div></div>
  <div class="card"><div class="mt">Verifikasi Bayar</div><div class="kpi"><?= $bayar_tunggu ?></div></div>
  <div class="card"><div class="mt">Pesanan Selesai</div><div class="kpi"><?= $pesanan_selesai ?></div></div>
  <div class="card"><div class="mt">Pendapatan Sah</div><div class="kpi" style="font-size:22px"><?= e(rupiah($pendapatan)) ?></div></div>
</div>

<div class="two" style="margin-bottom:24px">
  <div class="card">
    <h2>Grafik Pendapatan & Transaksi (6 Bulan Terakhir)</h2>
    <?php if (!$grafikRows): ?>
      <p class="mt">Belum ada data pendapatan terverifikasi pada periode ini.</p>
    <?php else: $maxOmzet = max(1, max(array_column($grafikRows, 'omzet'))); ?>
      <div style="display:flex;align-items:flex-end;gap:14px;height:180px;padding-top:24px;border-bottom:1px solid var(--ln)">
        <?php foreach ($grafikRows as $g): $pct = round(((float) $g['omzet'] / $maxOmzet) * 100); ?>
          <div style="flex:1;text-align:center">
            <div style="font-size:11px;font-weight:600;margin-bottom:4px"><?= e(rupiah($g['omzet'])) ?></div>
            <div style="height:<?= max(8, $pct) ?>px;background:var(--pr);border-radius:3px 3px 0 0" title="<?= (int) $g['trx'] ?> transaksi"></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;gap:14px;margin-top:6px">
        <?php foreach ($grafikRows as $g): ?>
          <div style="flex:1;text-align:center;font-size:12px" class="mt"><?= e($g['bln']) ?><br>(<?= (int) $g['trx'] ?> trx)</div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Perlu Tindakan Segera</h2>
    <?php if (!$butuh_personel && !$butuh_konfirmasi && !$bayar_tunggu): ?>
      <p class="mt">Semua pesanan dan pembayaran sudah tertangani dengan baik.</p>
    <?php endif; ?>
    <?php if ($bayar_tunggu): ?>
      <div class="sum"><span><b><?= $bayar_tunggu ?></b> pembayaran menunggu verifikasi</span>
        <a class="lnk" href="<?= e(url('admin/pembayaran.php?status=Menunggu')) ?>">Verifikasi</a></div>
    <?php endif; ?>
    <?php foreach ($butuh_konfirmasi as $r): ?>
      <div class="sum"><span><?= e($r['no_pesanan']) ?> · <?= e($r['nama']) ?> (<?= e($r['tgl_acara']) ?>)<br>
        <small class="mt">Sewa alat: tetapkan ongkos kirim & konfirmasi</small></span>
        <a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($r['no_pesanan']))) ?>">Proses</a></div>
    <?php endforeach; ?>
    <?php foreach ($butuh_personel as $r): ?>
      <div class="sum"><span><?= e($r['no_pesanan']) ?> · <?= e($r['nama']) ?> (<?= e($r['tgl_acara']) ?>)<br>
        <small class="mt">Personel belum ditugaskan</small></span>
        <a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($r['no_pesanan']))) ?>">Tugaskan</a></div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="head"><h2>Daftar Transaksi Terbaru</h2><a class="lnk" href="<?= e(url('admin/pesanan.php')) ?>">Lihat Semua Pesanan</a></div>
  <div class="tbl">
    <table>
      <tr><th>No. Pesanan</th><th>Pelanggan</th><th>Tanggal Acara</th><th>Total</th><th>Status</th><th></th></tr>
      <?php foreach ($terbaru as $t): ?>
      <tr>
        <td><?= e($t['no_pesanan']) ?></td>
        <td><?= e($t['pelanggan']) ?></td>
        <td><?= e($t['tgl_acara']) ?></td>
        <td><?= e(rupiah($t['total'])) ?></td>
        <td><?= status_badge($t['status_pesanan']) ?></td>
        <td><a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($t['no_pesanan']))) ?>">Detail</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>