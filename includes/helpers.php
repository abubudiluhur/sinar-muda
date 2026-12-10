<?php
function config(string $key = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
    }
    return $key === null ? $cfg : ($cfg[$key] ?? null);
}

function sanggar(string $key = null)
{
    static $s = null;
    if ($s === null) {
        $s = require __DIR__ . '/../config/sanggar.php';
    }
    return $key === null ? $s : ($s[$key] ?? '');
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(config('base_url'), '/') . '/' . ltrim($path, '/');
}

function full_url(string $path = ''): string
{
    return rtrim(config('site_url'), '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function rupiah($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

function wa_link(string $pesan = ''): string
{
    $hp = preg_replace('/[^0-9]/', '', (string) sanggar('telepon'));
    if (str_starts_with($hp, '0')) {
        $hp = '62' . substr($hp, 1);
    }
    return 'https://wa.me/' . ($hp ?: '6281200000001') . ($pesan !== '' ? '?text=' . rawurlencode($pesan) : '');
}

function flash(string $type = null, string $msg = null)
{
    if ($type !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function post(string $k): string
{
    return trim((string) ($_POST[$k] ?? ''));
}

function next_id(string $table, string $col, string $prefix, int $pad = 2): string
{
    $start = strlen($prefix) + 1;
    $st = db()->prepare("SELECT MAX(CAST(SUBSTRING($col, $start) AS UNSIGNED)) FROM $table WHERE $col LIKE ?");
    $st->execute([$prefix . '%']);
    $n = (int) $st->fetchColumn();
    return $prefix . str_pad((string) ($n + 1), $pad, '0', STR_PAD_LEFT);
}

function fitur_ada(string $file): bool
{
    return is_file(__DIR__ . '/../' . $file);
}

function fe(array $err, string $k): string
{
    return isset($err[$k]) ? '<div class="field-err">' . e($err[$k]) . '</div>' : '';
}

function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $s);
    return $d !== false && $d->format('Y-m-d') === $s;
}

function valid_time(string $s): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s);
}

function bisa_bayar(array $p, ?string $statusBayar): bool
{
    if ($p['status_pesanan'] === 'Dibatalkan' || $p['status_pesanan'] === 'Selesai') {
        return false;
    }
    if ($statusBayar !== null) {
        return $statusBayar === 'Ditolak';
    }
    if ($p['kd_paket'] !== null) {
        return in_array($p['status_pesanan'], ['Menunggu', 'Dikonfirmasi'], true);
    }
    return $p['status_pesanan'] === 'Dikonfirmasi';
}

function get_str(string $k): string
{
    return isset($_GET[$k]) && is_string($_GET[$k]) ? trim($_GET[$k]) : '';
}

function halaman(): int
{
    return max(1, (int) get_str('hal'));
}

function pagination(int $total, int $per, int $hal): string
{
    $pages = (int) ceil($total / $per);
    if ($pages <= 1) {
        return '';
    }
    $q = $_GET;
    $h = '<div class="pg">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['hal'] = $i;
        $h .= '<a href="?' . e(http_build_query($q)) . '" class="' . ($i === $hal ? 'on' : '') . '">' . $i . '</a>';
    }
    return $h . '</div>';
}

function sort_link(string $label, string $key, string $sort, string $dir): string
{
    $q = $_GET;
    $q['sort'] = $key;
    $q['dir'] = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    unset($q['hal']);
    $arrow = $sort === $key ? ($dir === 'asc' ? ' ↑' : ' ↓') : '';
    return '<a href="?' . e(http_build_query($q)) . '">' . e($label) . $arrow . '</a>';
}

function hitung_total(PDO $pdo, string $no): float
{
    $st = $pdo->prepare('SELECT p.kd_paket, p.biaya_transportasi, p.diskon, pk.harga FROM pesanan p LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket WHERE p.no_pesanan = ?');
    $st->execute([$no]);
    $p = $st->fetch();
    if (!$p) {
        return 0.0;
    }
    $s = $pdo->prepare('SELECT COALESCE(SUM(jumlah * harga_sewa), 0) FROM detail_pesanan WHERE no_pesanan = ?');
    $s->execute([$no]);
    $subtotalAlat = (float) $s->fetchColumn();
    $hargaPaket = $p['kd_paket'] !== null ? (float) $p['harga'] : 0.0;
    $transport = $p['kd_paket'] !== null ? 0.0 : (float) $p['biaya_transportasi'];
    $diskon = (float) ($p['diskon'] ?? 0);
    return max(0.0, $hargaPaket + $subtotalAlat + $transport - $diskon);
}

// Catat setiap perubahan status transaksi untuk audit trail & notifikasi pelanggan
function catat_log_pesanan(PDO $pdo, string $no, ?string $lama, string $baru, string $ket, string $aktor): void
{
    $pdo->prepare('INSERT INTO pesanan_log (no_pesanan, status_lama, status_baru, keterangan, aktor) VALUES (?,?,?,?,?)')
        ->execute([$no, $lama, $baru, $ket, $aktor]);
}

// Manajemen siklus stok alat musik otomatis
function kelola_stok_pesanan(PDO $pdo, string $no, string $aksi): void
{
    $st = $pdo->prepare('SELECT stok_dikurangi FROM pesanan WHERE no_pesanan = ? FOR UPDATE');
    $st->execute([$no]);
    $sudahKurang = (int) $st->fetchColumn();

    $items = $pdo->prepare('SELECT kd_alat, jumlah FROM detail_pesanan WHERE no_pesanan = ?');
    $items->execute([$no]);
    $list = $items->fetchAll();
    if (!$list) {
        return;
    }

    if ($aksi === 'kurangi' && $sudahKurang === 0) {
        $upd = $pdo->prepare('UPDATE alat_musik SET jumlah_stok = GREATEST(0, jumlah_stok - ?) WHERE kd_alat = ?');
        foreach ($list as $it) {
            $upd->execute([(int) $it['jumlah'], $it['kd_alat']]);
        }
        $pdo->prepare('UPDATE pesanan SET stok_dikurangi = 1 WHERE no_pesanan = ?')->execute([$no]);
    } elseif ($aksi === 'kembalikan' && $sudahKurang === 1) {
        $upd = $pdo->prepare('UPDATE alat_musik SET jumlah_stok = jumlah_stok + ? WHERE kd_alat = ?');
        foreach ($list as $it) {
            $upd->execute([(int) $it['jumlah'], $it['kd_alat']]);
        }
        $pdo->prepare('UPDATE pesanan SET stok_dikurangi = 0 WHERE no_pesanan = ?')->execute([$no]);
    }
}

// Hitung jumlah item di keranjang saat ini
function cart_count(): int
{
    if (is_pelanggan()) {
        $st = db()->prepare('SELECT COALESCE(SUM(jumlah),0) FROM keranjang WHERE id_plg = ?');
        $st->execute([user()['id']]);
        return (int) $st->fetchColumn();
    }
    $c = 0;
    foreach ($_SESSION['cart'] ?? [] as $qty) {
        $c += (int) $qty;
    }
    return $c;
}

function midtrans_aktif(): bool
{
    $m = config('midtrans');
    return !empty($m['server_key']) && !empty($m['client_key']);
}

const STATUS_PESANAN = ['Menunggu', 'Dikonfirmasi', 'Selesai', 'Dibatalkan'];