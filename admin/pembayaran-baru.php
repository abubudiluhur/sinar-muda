<?php
// Admin mencatat pembayaran yang diterima langsung (tunai atau transfer di luar website).
// Pembayaran ini langsung berstatus Terverifikasi karena dicatat oleh admin sendiri.
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$no = $_GET['no'] ?? '';
$no = is_string($no) ? $no : '';
$st = $pdo->prepare(
    'SELECT p.no_pesanan, p.total, p.status_pesanan, pl.nama AS pelanggan, b.no_pembayaran
       FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
       LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
      WHERE p.no_pesanan = ?'
);
$st->execute([$no]);
$p = $st->fetch();
if (!$p) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect('admin/pesanan.php');
}
if ($p['no_pembayaran'] !== null || $p['status_pesanan'] === 'Dibatalkan') {
    flash('error', 'Pesanan ini sudah memiliki pembayaran atau sudah dibatalkan.');
    redirect('admin/pesanan-detail.php?no=' . urlencode($no));
}

const MIME_BUKTI_ADMIN = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
$metodeList = ['Tunai', 'Transfer Bank', 'QRIS'];
$tgl_bayar = date('Y-m-d');
$metode = $metodeList[0];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $tgl_bayar = post('tgl_bayar');
        $metode = post('metode_bayar');
        $f = $_FILES['bukti'] ?? null;
        $ext = null;

        if (!valid_date($tgl_bayar)) { $err['tgl_bayar'] = 'Tanggal bayar wajib diisi.'; }
        elseif ($tgl_bayar > date('Y-m-d')) { $err['tgl_bayar'] = 'Tanggal bayar tidak boleh di masa depan.'; }
        if (!in_array($metode, $metodeList, true)) { $err['metode_bayar'] = 'Pilih metode pembayaran.'; }

        // Bukti bersifat opsional untuk pembayaran yang dicatat admin.
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK) { $err['bukti'] = 'Unggahan gagal. Coba lagi.'; }
            elseif ($f['size'] > 2 * 1024 * 1024) { $err['bukti'] = 'Ukuran file maksimal 2 MB.'; }
            else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $ext = MIME_BUKTI_ADMIN[$mime] ?? null;
                if ($ext === null) { $err['bukti'] = 'Format harus JPG, PNG, WEBP, atau PDF.'; }
            }
        }

        if (!$err) {
            $nama = null;
            $dir = __DIR__ . '/../storage/bukti';
            if ($ext !== null) {
                if (!is_dir($dir)) { mkdir($dir, 0775, true); }
                $nama = 'bukti_' . $p['no_pesanan'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
                    $err['_'] = 'File gagal disimpan di server.';
                }
            }
            if (!$err) {
                try {
                    $pdo->prepare('INSERT INTO pembayaran (no_pembayaran, jum_bayar, tgl_bayar, metode_bayar, bukti_bayar,
                                   status_verifikasi, tgl_verifikasi, no_pesanan, id_admin) VALUES (?,?,?,?,?,?,?,?,?)')
                        ->execute([next_id('pembayaran', 'no_pembayaran', 'BYR', 3), $p['total'], $tgl_bayar, $metode, $nama,
                                   'Terverifikasi', date('Y-m-d'), $p['no_pesanan'], user()['id']]);
                    flash('ok', 'Pembayaran untuk ' . $p['no_pesanan'] . ' dicatat dan terverifikasi.');
                    redirect('admin/pesanan-detail.php?no=' . urlencode($no));
                } catch (PDOException $ex) {
                    if ($nama) { @unlink($dir . '/' . $nama); }
                    $err['_'] = $ex->getCode() === '23000' ? 'Pesanan ini sudah memiliki pembayaran.' : 'Pembayaran gagal disimpan. Silakan coba lagi.';
                }
            }
        }
    }
}

$judul = 'Catat pembayaran';
$aktif = 'admin';
$sub_aktif = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<div class="head"><h1>Catat pembayaran <?= e($no) ?></h1>
  <a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($no))) ?>">Kembali ke pesanan</a></div>
<div class="card" style="max-width:520px;margin-top:16px">
  <p class="mt">Pelanggan: <?= e($p['pelanggan']) ?>. Pembayaran satu kali penuh sebesar total pesanan, langsung berstatus Terverifikasi.</p>
  <?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" novalidate><?= csrf_field() ?>
    <label>Jumlah bayar</label>
    <input value="<?= e(rupiah($p['total'])) ?>" disabled>
    <div class="row">
      <div><label for="tgl_bayar">Tanggal bayar</label>
        <input id="tgl_bayar" name="tgl_bayar" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($tgl_bayar) ?>"><?= fe($err, 'tgl_bayar') ?></div>
      <div><label for="metode_bayar">Metode</label>
        <select id="metode_bayar" name="metode_bayar">
          <?php foreach ($metodeList as $m): ?><option <?= $metode === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
        </select><?= fe($err, 'metode_bayar') ?></div>
    </div>
    <label for="bukti">Bukti bayar <span class="mt">(opsional)</span></label>
    <input id="bukti" name="bukti" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><?= fe($err, 'bukti') ?>
    <p class="actions"><button class="btn">Catat pembayaran</button>
      <a class="btn s" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($no))) ?>">Batal</a></p>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
