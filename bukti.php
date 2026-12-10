<?php
// Menampilkan bukti bayar hanya kepada pemiliknya atau admin.
require __DIR__ . '/includes/bootstrap.php';

$no = $_GET['no'] ?? '';
$u = user();
if (!$u || !is_string($no)) { http_response_code(403); exit('Akses ditolak.'); }

$st = db()->prepare(
    'SELECT b.bukti_bayar, p.id_plg FROM pembayaran b JOIN pesanan p ON p.no_pesanan = b.no_pesanan WHERE b.no_pembayaran = ?'
);
$st->execute([$no]);
$r = $st->fetch();
if (!$r || !($u['role'] === 'admin' || ($u['role'] === 'pelanggan' && $u['id'] === $r['id_plg']))) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$path = __DIR__ . '/storage/bukti/' . basename((string) $r['bukti_bayar']);
if (!is_file($path)) { http_response_code(404); exit('File tidak ditemukan.'); }

header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
