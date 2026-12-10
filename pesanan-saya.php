<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');

$pdo = db();
$idPlg = user()['id'];

$st = $pdo->prepare(
    'SELECT p.*, pk.nama_paket, pr.nama AS nama_personel, b.no_pembayaran, b.status_verifikasi
       FROM pesanan p
       LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
       LEFT JOIN personel pr ON pr.id_personel = p.id_personel
       LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
      WHERE p.id_plg = ?
      ORDER BY p.tgl_pesanan DESC, p.no_pesanan DESC'
);
$st->execute([$idPlg]);
$rows = $st->fetchAll();

$items = [];
$logs = [];
if ($rows) {
    $st = $pdo->prepare(
        'SELECT d.no_pesanan, d.jumlah, a.nama_alat
           FROM detail_pesanan d
           JOIN alat_musik a ON a.kd_alat = d.kd_alat
           JOIN pesanan p ON p.no_pesanan = d.no_pesanan
          WHERE p.id_plg = ? ORDER BY a.nama_alat'
    );
    $st->execute([$idPlg]);
    foreach ($st->fetchAll() as $r) {
        $items[$r['no_pesanan']][] = $r['nama_alat'] . ' × ' . $r['jumlah'];
    }

    $stLog = $pdo->prepare(
        'SELECT l.* FROM pesanan_log l JOIN pesanan p ON p.no_pesanan = l.no_pesanan
          WHERE p.id_plg = ? ORDER BY l.created_at DESC LIMIT 10'
    );
    $stLog->execute([$idPlg]);
    $logs = $stLog->fetchAll();
}

$judul = 'Dashboard & Pesanan Saya';
$aktif = 'pesanan-saya';
require __DIR__ . '/includes/header.php';
?>
<div class="head">
  <div>
    <h1>Pesanan Saya</h1>
    <p class="mt">Pantau jadwal pertunjukan, status pembayaran, dan unduh invoice Anda.</p>
  </div>
  <div class="actions" style="margin-top:0">
    <a class="btn s sm" href="<?= e(url('profil.php')) ?>">Edit Profil</a>
    <a class="btn sm" href="<?= e(url('paket.php')) ?>">+ Pesan Baru</a>
  </div>
</div>

<?php if ($logs): ?>
<div class="card" style="margin:16px 0 24px">
  <h2>Notifikasi & Aktivitas Terkini</h2>
  <?php foreach (array_slice($logs, 0, 4) as $lg): ?>
    <div class="sum" style="font-size:13px">
      <span><b><?= e($lg['no_pesanan']) ?></b> — <?= e($lg['keterangan']) ?></span>
      <span class="mt"><?= e(date('d/m/Y H:i', strtotime($lg['created_at']))) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$rows): ?>
  <div class="card empty">
    Belum ada pesanan.
    <p><a class="btn" href="<?= e(url('paket.php')) ?>">Lihat Paket Pertunjukan</a></p>
  </div>
<?php else: ?>
<div class="ords">
  <?php foreach ($rows as $p):
      $sb = $p['status_verifikasi'];
      $sementara = $p['kd_paket'] === null && (float) $p['biaya_transportasi'] == 0;
      $waPesan = "Halo Admin Sanggar Sinar Muda, saya ingin konfirmasi pesanan *{$p['no_pesanan']}* untuk acara tanggal {$p['tgl_acara']}.";
  ?>
  <div class="card">
    <div class="ord-h"><b><?= e($p['no_pesanan']) ?></b><?= status_badge($p['status_pesanan']) ?></div>
    <p class="mt">
      <?= e($p['jenis_acara'] ?: 'Acara') ?> · <b><?= e($p['tgl_acara']) ?></b> <?= e(substr($p['jam_acara'], 0, 5)) ?> WIB<br>
      <?= e($p['lokasi_acara'] ?: '-') ?><br>
      <?= $p['kd_paket'] !== null ? e($p['nama_paket']) : e(implode(', ', $items[$p['no_pesanan']] ?? [])) ?><br>
      <?php if ($p['pakai_personel']): ?>
        <?= $p['id_personel'] ? 'Personel: ' . e($p['nama_personel']) : 'Personel: menunggu penugasan' ?>
      <?php else: ?>Tanpa personel<?php endif; ?>
    </p>
    <div class="sum"><span>Total<?= $sementara ? ' sementara' : '' ?></span><b><?= e(rupiah($p['total'])) ?></b></div>
    <?php if ($p['kd_paket'] === null): ?>
      <p class="mt" style="font-size:12px;margin:8px 0 0">Transportasi: <?= (float) $p['biaya_transportasi'] > 0 ? e(rupiah($p['biaya_transportasi'])) : 'menunggu penetapan admin' ?></p>
    <?php endif; ?>
    <div class="ord-act">
      <?php if ($sb !== null): ?><span>Bayar: <?= status_badge($sb) ?></span><?php endif; ?>
      <?php if (bisa_bayar($p, $sb)): ?>
        <a class="btn sm" href="<?= e(url('bayar.php?no=' . urlencode($p['no_pesanan']))) ?>"><?= $sb === 'Ditolak' ? 'Ganti Bukti' : 'Bayar Sekarang' ?></a>
      <?php endif; ?>
      <a class="btn s sm" href="<?= e(url('invoice.php?no=' . urlencode($p['no_pesanan']))) ?>">Invoice</a>
      <a class="lnk" href="<?= e(wa_link($waPesan)) ?>" target="_blank" rel="noopener">WhatsApp Admin</a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>