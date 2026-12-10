<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $admin = is_admin();
    logout_user();
    flash('ok', 'Anda sudah keluar.');
    redirect($admin ? 'admin/login.php' : 'index.php');
}
redirect('index.php');
