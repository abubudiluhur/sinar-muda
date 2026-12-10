<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$tabs = ['' => 'Semua', 'Menunggu' => 'Menunggu', 'Terverifikasi' => 'Terverifikasi', 'Ditolak' => 'Ditolak'];
$status = get_str('status');
if (!isset($tabs[$status])) { $status = ''; }
$q = get_str('q');

$where = [];
$par = [];
if ($status !== '') { $where[] = 'b.status_verifikasi = ?'; $par[] = $status; }
if ($q !== '') {
    $where[] = '(b.no_pembayaran LIKE ? OR b.no_pesanan LIKE ? OR pl.nama LIKE ?)';
    $like = '%' . $q . '%';
    array_push($par, $like, $like, $like);
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$from = 'FROM pembayaran b JOIN pesanan p ON p.no_pesanan = b.no_pesanan JOIN pelanggan pl ON pl.id_plg = p.id_plg';

$per = 10;
$st = $pdo->prepare("SELECT COUNT(*) $from $w");
$st->execute($par);
$total = (int) $st->fetchColumn();
$hal = min(halaman(), max(1, (int) ceil($total / $per)));
$offset = ($hal - 1) * $per;

$st = $pdo->prepare(
    "SELECT b.*, pl.nama AS pelanggan, p.total $from $w ORDER BY b.tgl_bayar DESC, b.no_pembayaran DESC LIMIT $per OFFSET $offset"
);
$st->execute($par);
$rows = $st->fetchAll();

$judul = 'Pembayaran';
$aktif = 'admin';
$sub_aktif = 'pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<div class="head"><h1>Pembayaran</h1><span class="mt"><?= $total ?> pembayaran</span></div>
<div class="tabs">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="?<?= e(http_build_query(['status' => $k, 'q' => $q])) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<form method="get" class="tools">
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <input name="q" placeholder="Cari no. pembayaran, no. pesanan, pelanggan" value="<?= e($q) ?>" aria-label="Cari">
  <button class="btn s" style="flex:0">Cari</button>
</form>

<?php if (!$rows): ?>
  <div class="empty">Tidak ada pembayaran yang cocok.</div>
<?php else: ?>
<div class="tbl"><table>
  <tr><th>No.</th><th>Pesanan</th><th>Pelanggan</th><th>Jumlah</th><th>Tgl bayar</th><th>Metode</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e($r['no_pembayaran']) ?></td>
    <td><?= e($r['no_pesanan']) ?></td>
    <td><?= e($r['pelanggan']) ?></td>
    <td><?= e(rupiah($r['jum_bayar'])) ?></td>
    <td><?= e($r['tgl_bayar']) ?></td>
    <td><?= e($r['metode_bayar'] ?: '-') ?></td>
    <td><?= status_badge($r['status_verifikasi']) ?></td>
    <td class="act"><a class="lnk" href="<?= e(url('admin/pembayaran-detail.php?no=' . urlencode($r['no_pembayaran']))) ?>"><?= $r['status_verifikasi'] === 'Menunggu' ? 'Verifikasi' : 'Detail' ?></a></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?= pagination($total, $per, $hal) ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
