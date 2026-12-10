<?php
// Endpoint Webhook Server-to-Server dari Midtrans.
// Mengonfirmasi status pembayaran hanya berdasarkan signature key SHA512 resmi Midtrans.
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$rawBody = file_get_contents('php://input');
$notif = json_decode($rawBody, true);
if (!is_array($notif) || empty($notif['order_id'])) {
    http_response_code(400);
    exit('Invalid payload');
}

$serverKey = config('midtrans')['server_key'] ?? '';
$expectedSig = hash('sha512', $notif['order_id'] . ($notif['status_code'] ?? '') . ($notif['gross_amount'] ?? '') . $serverKey);
if ($serverKey === '' || empty($notif['signature_key']) || !hash_equals($expectedSig, $notif['signature_key'])) {
    http_response_code(403);
    exit('Invalid signature');
}

// Ekstrak no_pesanan dari format PSN001-1730000000
$noPesanan = explode('-', $notif['order_id'])[0];
$txStatus  = $notif['transaction_status'] ?? '';
$fraud     = $notif['fraud_status'] ?? 'accept';
$grossAmt  = (float) ($notif['gross_amount'] ?? 0);
$txId      = $notif['transaction_id'] ?? '';
$payType   = strtoupper((string) ($notif['payment_type'] ?? 'Midtrans'));

$pdo = db();
$st = $pdo->prepare('SELECT * FROM pesanan WHERE no_pesanan = ?');
$st->execute([$noPesanan]);
$p = $st->fetch();

if (!$p || abs($grossAmt - (float) $p['total']) > 1.0) {
    http_response_code(404);
    exit('Order mismatch');
}

$statusVerif = null;
if (($txStatus === 'capture' && $fraud === 'accept') || $txStatus === 'settlement') {
    $statusVerif = 'Terverifikasi';
} elseif (in_array($txStatus, ['deny', 'cancel', 'expire'], true)) {
    $statusVerif = 'Ditolak';
}

if ($statusVerif !== null) {
    $pdo->beginTransaction();
    try {
        $cek = $pdo->prepare('SELECT no_pembayaran, status_verifikasi FROM pembayaran WHERE no_pesanan = ? FOR UPDATE');
        $cek->execute([$noPesanan]);
        $byr = $cek->fetch();

        if ($byr) {
            if ($byr['status_verifikasi'] !== 'Terverifikasi') {
                $pdo->prepare('UPDATE pembayaran SET status_verifikasi=?, tgl_verifikasi=CURDATE(), metode_bayar=?, gateway_order_id=?, gateway_transaction_id=?, gateway_status=?, raw_response=? WHERE no_pembayaran=?')
                    ->execute([$statusVerif, 'Midtrans (' . $payType . ')', $notif['order_id'], $txId, $txStatus, $rawBody, $byr['no_pembayaran']]);
            }
        } else {
            $pdo->prepare('INSERT INTO pembayaran (no_pembayaran, gateway_order_id, gateway_transaction_id, gateway_status, raw_response, jum_bayar, tgl_bayar, metode_bayar, status_verifikasi, tgl_verifikasi, no_pesanan) VALUES (?,?,?,?,?,?,CURDATE(),?,?,CURDATE(),?)')
                ->execute([next_id('pembayaran', 'no_pembayaran', 'BYR', 3), $notif['order_id'], $txId, $txStatus, $rawBody, $grossAmt, 'Midtrans (' . $payType . ')', $statusVerif, $noPesanan]);
        }

        if ($statusVerif === 'Terverifikasi' && $p['status_pesanan'] === 'Menunggu') {
            $pdo->prepare("UPDATE pesanan SET status_pesanan = 'Dikonfirmasi' WHERE no_pesanan = ?")->execute([$noPesanan]);
            kelola_stok_pesanan($pdo, $noPesanan, 'kurangi');
            catat_log_pesanan($pdo, $noPesanan, 'Menunggu', 'Dikonfirmasi', 'Pembayaran online terverifikasi otomatis via Midtrans (' . $payType . ').', 'Sistem Midtrans');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        exit('Processing error');
    }
}

http_response_code(200);
echo 'OK';