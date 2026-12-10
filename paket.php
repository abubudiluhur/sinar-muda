<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();
$q = get_str('q');
$urut = get_str('urut');

$where = [];
$par = [];
if ($q !== '') {
    $where[] = '(nama_paket LIKE ? OR deskripsi LIKE ? OR fasilitas LIKE ?)';
    $like = '%' . $q . '%';
    array_push($par, $like, $like, $like);
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$order = match ($urut) {
    'termurah' => 'harga ASC',
    'termahal' => 'harga DESC',
    'durasi'   => 'durasi_jam DESC',
    default    => 'harga ASC',
};

$st = $pdo->prepare("SELECT * FROM paket $w ORDER BY $order");
$st->execute($par);
$paket = $st->fetchAll();

$judul = 'Paket Pertunjukan Gambang Kromong';
$meta_desc = 'Daftar harga paket pertunjukan musik tradisional Gambang Kromong Betawi lengkap dengan personel dan transportasi.';
$aktif = 'paket';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="Breadcrumb" class="mt" style="font-size:12px;margin-bottom:12px">
  <a href="<?= e(url('index.php')) ?>" style="color:inherit">Beranda</a> / <span>Paket Pertunjukan</span>
</nav>
<h1>Paket Pertunjukan Gambang Kromong</h1>
<p class="mt" style="margin-bottom:20px">Harga paket sudah mencakup formasi pemain musik tradisional dan transportasi alat.</p>

<form method="get" class="tools">
  <input name="q" placeholder="Cari nama paket atau fasilitas..." value="<?= e($q) ?>" aria-label="Cari paket">
  <select name="urut" aria-label="Urutkan">
    <option value="termurah" <?= $urut === 'termurah' ? 'selected' : '' ?>>Harga: Terendah ke Tertinggi</option>
    <option value="termahal" <?= $urut === 'termahal' ? 'selected' : '' ?>>Harga: Tertinggi ke Terendah</option>
    <option value="durasi" <?= $urut === 'durasi' ? 'selected' : '' ?>>Durasi: Terlama</option>
  </select>
  <button class="acc-ico" type="submit" style="flex:0;padding:8px" title="Filter & Cari" aria-label="Filter & Cari">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
  </button>
</form>

<?= paket_grid($paket) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>