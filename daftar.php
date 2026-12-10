<?php
require __DIR__ . '/includes/bootstrap.php';
redirect_if_logged_in();

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $nama     = post('nama');
        $alamat   = post('alamat');
        $no_tlp   = post('no_tlp');
        $username = post('username');
        $password = (string) ($_POST['password'] ?? '');
        $konfirm  = (string) ($_POST['konfirmasi'] ?? '');

        if ($nama === '') { $err['nama'] = 'Nama wajib diisi.'; }
        elseif (mb_strlen($nama) > 100) { $err['nama'] = 'Nama maksimal 100 karakter.'; }

        if ($no_tlp !== '' && !preg_match('/^[0-9]{1,15}$/', $no_tlp)) { $err['no_tlp'] = 'No. telepon hanya angka, maksimal 15 digit.'; }

        if ($username === '') { $err['username'] = 'Username wajib diisi.'; }
        elseif (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) { $err['username'] = 'Username 3–50 karakter: huruf, angka, atau garis bawah.'; }
        else {
            $st = db()->prepare('SELECT 1 FROM pelanggan WHERE username = ?');
            $st->execute([$username]);
            if ($st->fetchColumn()) { $err['username'] = 'Username sudah dipakai.'; }
        }

        if (strlen($password) < 8) { $err['password'] = 'Password minimal 8 karakter.'; }
        elseif ($password !== $konfirm) { $err['konfirmasi'] = 'Konfirmasi password tidak sama.'; }

        if (!$err) {
            $id = next_id('pelanggan', 'id_plg', 'PLG');
            db()->prepare('INSERT INTO pelanggan (id_plg, nama, alamat, no_tlp, username, password) VALUES (?,?,?,?,?,?)')
                ->execute([$id, $nama, $alamat ?: null, $no_tlp ?: null, $username, password_hash($password, PASSWORD_DEFAULT)]);
            login_as('pelanggan', $id, $nama);
            flash('ok', 'Akun berhasil dibuat. Selamat datang, ' . explode(' ', $nama)[0] . '.');
            ke_tujuan();
        }
    }
}

$judul = 'Daftar';
$aktif = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth">
  <h1>Daftar akun</h1>
  <p class="mt">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
  <?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <label for="nama">Nama lengkap</label>
    <input id="nama" name="nama" maxlength="100" value="<?= e(post('nama')) ?>"><?= fe($err, 'nama') ?>
    <label for="no_tlp">No. telepon <span class="mt">(opsional)</span></label>
    <input id="no_tlp" name="no_tlp" inputmode="numeric" maxlength="15" value="<?= e(post('no_tlp')) ?>"><?= fe($err, 'no_tlp') ?>
    <label for="alamat">Alamat <span class="mt">(opsional)</span></label>
    <textarea id="alamat" name="alamat" rows="2"><?= e(post('alamat')) ?></textarea>
    <label for="username">Username</label>
    <input id="username" name="username" maxlength="50" autocomplete="username" value="<?= e(post('username')) ?>"><?= fe($err, 'username') ?>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="new-password"><?= fe($err, 'password') ?>
    <label for="konfirmasi">Ulangi password</label>
    <input id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password"><?= fe($err, 'konfirmasi') ?>
    <p><button class="btn" style="width:100%">Buat akun</button></p>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
