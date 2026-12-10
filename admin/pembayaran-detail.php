<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$no = get_str('no');
$sql = 'SELECT b.*, pl.nama AS pelanggan, p.total, p.status_pesanan, a.nama AS admin_nama
          FROM pembayaran b JOIN pesanan p ON p.no_pesanan = b.no_pesanan
          JOIN pelanggan pl ON pl.id_plg = p.id_plg LEFT JOIN admin a ON a.id_admin = b.id_admin
         WHERE b.no_pembayaran = ?';
$st = $pdo->prepare($sql);
$st->execute([$no]);
$b = $st->fetch();
if (!$b) {
    flash('error', 'Pembayaran tidak ditemukan.');
    redirect('admin/pembayaran.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = post('aksi');
    if (!csrf_valid()) {
        flash('error', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    } elseif ($b['status_verifikasi'] !== 'Menunggu') {
        flash('error', 'Pembayaran ini sudah diverifikasi sebelumnya.');
    } elseif (in_array($aksi, ['setuju', 'tolak'], true)) {
        $baru = $aksi === 'setuju' ? 'Terverifikasi' : 'Ditolak';
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE pembayaran SET status_verifikasi = ?, tgl_verifikasi = CURDATE(), id_admin = ? WHERE no_pembayaran = ? AND status_verifikasi = ?')
                ->execute([$baru, user()['id'], $no, 'Menunggu']);

            if ($aksi === 'setuju') {
                if ($b['status_pesanan'] === 'Menunggu') {
                    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'Dikonfirmasi' WHERE no_pesanan = ?")->execute([$b['no_pesanan']]);
                }
                kelola_stok_pesanan($pdo, $b['no_pesanan'], 'kurangi');
                catat_log_pesanan($pdo, $b['no_pesanan'], $b['status_pesanan'], 'Dikonfirmasi', 'Pembayaran ' . $no . ' telah diverifikasi admin.', user()['nama']);
            } else {
                catat_log_pesanan($pdo, $b['no_pesanan'], $b['status_pesanan'], $b['status_pesanan'], 'Bukti pembayaran ' . $no . ' ditolak. Silakan unggah bukti yang valid.', user()['nama']);
            }
            $pdo->commit();
            flash('ok', 'Pembayaran ' . $no . ($aksi === 'setuju' ? ' disetujui & pesanan dikonfirmasi.' : ' ditolak.'));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('error', 'Gagal memproses verifikasi pembayaran.');
        }
    }
    redirect('admin/pembayaran-detail.php?no=' . urlencode($no));
}

$ext = strtolower(pathinfo((string) $b['bukti_bayar'], PATHINFO_EXTENSION));
$buktiUrl = url('bukti.php?no=' . urlencode($b['no_pembayaran']));
$beda = abs((float) $b['jum_bayar'] - (float) $b['total']) > 0.009;

$judul = 'Pembayaran ' . $no;
$aktif = 'admin';
$sub_aktif = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<div class="head"><h1><?= e($no) ?> <?= status_badge($b['status_verifikasi']) ?></h1>
  <a class="lnk" href="<?= e(url('admin/pembayaran.php')) ?>">Kembali ke daftar</a></div>

<div class="two" style="margin-top:16px">
  <div class="card">
    <h2>Bukti bayar</h2>
    <?php if (!$b['bukti_bayar']): ?>
      <p class="mt">Tidak ada bukti bayar.</p>
    <?php elseif ($ext === 'pdf'): ?>
      <p><a class="btn s sm" href="<?= e($buktiUrl) ?>" target="_blank" rel="noopener">Buka PDF</a></p>
    <?php else: ?>
      <a href="<?= e($buktiUrl) ?>" target="_blank" rel="noopener"><img class="bukti" src="<?= e($buktiUrl) ?>" alt="Bukti bayar <?= e($no) ?>"></a>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Data pembayaran</h2>
    <dl class="dl">
      <dt>Pesanan</dt><dd><a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($b['no_pesanan']))) ?>"><?= e($b['no_pesanan']) ?></a> (<?= e($b['status_pesanan']) ?>)</dd>
      <dt>Pelanggan</dt><dd><?= e($b['pelanggan']) ?></dd>
      <dt>Tanggal bayar</dt><dd><?= e($b['tgl_bayar']) ?></dd>
      <dt>Metode</dt><dd><?= e($b['metode_bayar'] ?: '-') ?></dd>
      <dt>Jumlah bayar</dt><dd><b><?= e(rupiah($b['jum_bayar'])) ?></b></dd>
      <dt>Total pesanan</dt><dd><?= e(rupiah($b['total'])) ?></dd>
      <?php if ($b['status_verifikasi'] !== 'Menunggu'): ?>
        <dt>Diverifikasi</dt><dd><?= e($b['admin_nama'] ?: '-') ?> · <?= e($b['tgl_verifikasi']) ?></dd>
      <?php endif; ?>
    </dl>
    <?php if ($beda): ?>
      <div class="note">Jumlah bayar berbeda dari total pesanan saat ini. Periksa sebelum menyetujui.</div>
    <?php endif; ?>
    <?php if ($b['status_verifikasi'] === 'Menunggu'): ?>
      <div class="actions">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="setuju"><button class="btn">Setujui</button></form>
        <form method="post" onsubmit="return confirm('Tolak pembayaran ini? Pelanggan akan diminta mengganti bukti.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="tolak"><button class="btn d">Tolak</button></form>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>