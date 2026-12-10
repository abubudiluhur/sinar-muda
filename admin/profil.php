<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$st = $pdo->prepare('SELECT id_admin, nama, username, no_tlp, password FROM admin WHERE id_admin = ?');
$st->execute([user()['id']]);
$a = $st->fetch();
if (!$a) {
    logout_user();
    flash('error', 'Akun tidak ditemukan. Silakan masuk kembali.');
    redirect('admin/login.php');
}

$nama = $a['nama'];
$no_tlp = (string) $a['no_tlp'];
$errProfil = [];
$errPass = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('admin/profil.php');
    }
    if (post('aksi') === 'password') {
        $lama = (string) ($_POST['lama'] ?? '');
        $baru = (string) ($_POST['baru'] ?? '');
        $konf = (string) ($_POST['konfirmasi'] ?? '');
        if (!password_verify($lama, $a['password'])) { $errPass['lama'] = 'Password lama salah.'; }
        if (strlen($baru) < 8) { $errPass['baru'] = 'Password baru minimal 8 karakter.'; }
        elseif ($baru !== $konf) { $errPass['konfirmasi'] = 'Konfirmasi password tidak sama.'; }
        elseif ($lama === $baru) { $errPass['baru'] = 'Password baru tidak boleh sama dengan password lama.'; }
        if (!$errPass) {
            $pdo->prepare('UPDATE admin SET password = ? WHERE id_admin = ?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $a['id_admin']]);
            session_regenerate_id(true);
            flash('ok', 'Password berhasil diubah.');
            redirect('admin/profil.php');
        }
    } else {
        $nama = post('nama');
        $no_tlp = post('no_tlp');
        if ($nama === '') { $errProfil['nama'] = 'Nama wajib diisi.'; }
        elseif (mb_strlen($nama) > 100) { $errProfil['nama'] = 'Nama maksimal 100 karakter.'; }
        if ($no_tlp !== '' && !preg_match('/^[0-9]{1,15}$/', $no_tlp)) { $errProfil['no_tlp'] = 'No. telepon hanya angka, maksimal 15 digit.'; }
        if (!$errProfil) {
            $pdo->prepare('UPDATE admin SET nama = ?, no_tlp = ? WHERE id_admin = ?')
                ->execute([$nama, $no_tlp ?: null, $a['id_admin']]);
            $_SESSION['user']['nama'] = $nama;
            flash('ok', 'Profil berhasil diperbarui.');
            redirect('admin/profil.php');
        }
    }
}

$judul = 'Profil admin';
$aktif = 'admin';
$sub_aktif = '';
require __DIR__ . '/../includes/header.php';
?>
<h1>Profil saya</h1>
<p class="mt" style="margin-bottom:24px">Kelola data dan password akun admin.</p>
<div class="two">
  <div class="card">
    <h2>Data diri</h2>
    <form method="post" novalidate><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="profil">
      <label>Username</label>
      <input value="<?= e($a['username']) ?>" disabled>
      <label for="nama">Nama</label>
      <input id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>"><?= fe($errProfil, 'nama') ?>
      <label for="no_tlp">No. telepon <span class="mt">(opsional)</span></label>
      <input id="no_tlp" name="no_tlp" inputmode="numeric" maxlength="15" value="<?= e($no_tlp) ?>"><?= fe($errProfil, 'no_tlp') ?>
      <p><button class="btn">Simpan perubahan</button></p>
    </form>
  </div>
  <div class="card">
    <h2>Ganti password</h2>
    <form method="post" novalidate><?= csrf_field() ?>
      <input type="hidden" name="aksi" value="password">
      <label for="lama">Password lama</label>
      <input id="lama" name="lama" type="password" autocomplete="current-password"><?= fe($errPass, 'lama') ?>
      <label for="baru">Password baru</label>
      <input id="baru" name="baru" type="password" autocomplete="new-password"><?= fe($errPass, 'baru') ?>
      <label for="konfirmasi">Ulangi password baru</label>
      <input id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password"><?= fe($errPass, 'konfirmasi') ?>
      <p><button class="btn">Ubah password</button></p>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
