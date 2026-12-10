<?php
require __DIR__ . '/../includes/bootstrap.php';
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
            $st = db()->prepare('SELECT id_admin, nama, password FROM admin WHERE username = ?');
            $st->execute([$username]);
            $row = $st->fetch();
            if ($row && password_verify($password, $row['password'])) {
                login_as('admin', $row['id_admin'], $row['nama']);
                flash('ok', 'Berhasil masuk sebagai admin.');
                redirect('admin/index.php');
            }
            $errors[] = 'Username atau password salah.';
        }
    }
}

$judul = 'Masuk admin';
$aktif = 'login';
require __DIR__ . '/../includes/header.php';
?>
<div class="card auth">
  <h1>Masuk admin</h1>
  <p class="mt">Khusus pengelola Sanggar Sinar Muda.</p>
  <?php foreach ($errors as $m): ?><div class="err"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" maxlength="50" autocomplete="username" value="<?= e(post('username')) ?>">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password">
    <p><button class="btn" style="width:100%">Masuk</button></p>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
