<?php
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (user()['role'] ?? '') === 'admin';
}

function is_pelanggan(): bool
{
    return (user()['role'] ?? '') === 'pelanggan';
}

function login_as(string $role, string $id, string $nama): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = ['role' => $role, 'id' => $id, 'nama' => $nama];
}

function logout_user(): void
{
    unset($_SESSION['user']);
    session_regenerate_id(true);
}

// Halaman wajib login. Admin diarahkan ke login admin, pelanggan ke login pelanggan.
function require_role(string $role): void
{
    if ((user()['role'] ?? '') !== $role) {
        if ($role === 'pelanggan' && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['next'] = $_SERVER['REQUEST_URI'];
        }
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect($role === 'admin' ? 'admin/login.php' : 'login.php');
    }
}

// Jika sudah login, jangan tampilkan lagi halaman masuk/daftar.
function redirect_if_logged_in(): void
{
    if (is_admin()) {
        redirect('admin/index.php');
    }
    if (is_pelanggan()) {
        redirect('index.php');
    }
}

// Setelah login, kembali ke halaman yang tadinya dituju (jika ada).
function ke_tujuan(string $default = 'index.php'): void
{
    $n = $_SESSION['next'] ?? null;
    unset($_SESSION['next']);
    $base = rtrim(config('base_url'), '/') . '/';
    if (is_string($n) && str_starts_with($n, $base) && !preg_match('/[\r\n]/', $n)) {
        header('Location: ' . $n);
        exit;
    }
    redirect($default);
}
