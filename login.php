<?php
require __DIR__ . '/includes/bootstrap.php';
redirect_if_logged_in();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $username = post('username');
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '') { $errors[] = 'Username wajib diisi.'; }
        if ($password === '') { $errors[] = 'Password wajib diisi.'; }
        if (!$errors) {
            $st = db()->prepare('SELECT id_plg, nama, password FROM pelanggan WHERE username = ?');
            $st->execute([$username]);
            $row = $st->fetch();
            if ($row && password_verify($password, $row['password'])) {
                login_as('pelanggan', $row['id_plg'], $row['nama']);
                flash('ok', 'Berhasil masuk. Selamat datang, ' . explode(' ', $row['nama'])[0] . '.');
                ke_tujuan();
            }
            $errors[] = 'Username atau password salah.';
        }
    }
}

$judul = 'Masuk';
$aktif = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth">
  <h1>Masuk</h1>
  <p class="mt">Belum punya akun? <a href="<?= e(url('daftar.php')) ?>">Daftar</a></p>
  <?php foreach ($errors as $m): ?><div class="err"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" maxlength="50" autocomplete="username" value="<?= e(post('username')) ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password">
    <p><button class="btn" style="width:100%">Masuk</button></p>
  </form>
  <p class="mt" style="font-size:12px">Admin sanggar? <a href="<?= e(url('admin/login.php')) ?>">Masuk di sini</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
