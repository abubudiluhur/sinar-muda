<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();
$q = get_str('q');
$jenis = get_str('jenis');
$urut = get_str('urut');

$kategoriList = $pdo->query("SELECT DISTINCT jenis_alat FROM alat_musik WHERE jenis_alat IS NOT NULL AND jenis_alat <> '' ORDER BY jenis_alat")->fetchAll(PDO::FETCH_COLUMN);

$where = [];
$par = [];
if ($q !== '') {
    $where[] = '(nama_alat LIKE ? OR deskripsi LIKE ?)';
    $par[] = '%' . $q . '%';
    $par[] = '%' . $q . '%';
}
if ($jenis !== '') {
    $where[] = 'jenis_alat = ?';
    $par[] = $jenis;
}
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$order = match ($urut) {
    'termurah' => 'harga_sewa ASC',
    'termahal' => 'harga_sewa DESC',
    'stok'     => 'jumlah_stok DESC',
    default    => 'nama_alat ASC',
};

$st = $pdo->prepare("SELECT * FROM alat_musik $w ORDER BY $order");
$st->execute($par);
$alat = $st->fetchAll();

$judul = 'Sewa Alat Musik Gambang Kromong';
$meta_desc = 'Penyewaan alat musik Gambang, Kromong, Kendang, Gong, dan Kecrek asli Betawi dalam kondisi prima untuk berbagai acara.';
$aktif = 'alat';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="Breadcrumb" class="mt" style="font-size:12px;margin-bottom:12px">
  <a href="<?= e(url('index.php')) ?>" style="color:inherit">Beranda</a> / <span>Alat Musik</span>
</nav>
<h1>Sewa Alat Musik Tradisional</h1>
<p class="mt" style="margin-bottom:20px">Pilih instrumen satuan sesuai kebutuhan acara, dapat disewa dengan atau tanpa personel.</p>

<form method="get" class="tools">
  <input name="q" placeholder="Cari alat musik (Gambang, Kromong, Gong...)" value="<?= e($q) ?>" aria-label="Cari alat">
  <select name="jenis" aria-label="Kategori alat">
    <option value="">Semua kategori</option>
    <?php foreach ($kategoriList as $kat): ?>
      <option value="<?= e($kat) ?>" <?= $jenis === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="urut" aria-label="Urutkan">
    <option value="nama" <?= $urut === 'nama' ? 'selected' : '' ?>>Nama A–Z</option>
    <option value="termurah" <?= $urut === 'termurah' ? 'selected' : '' ?>>Harga Sewa Terendah</option>
    <option value="termahal" <?= $urut === 'termahal' ? 'selected' : '' ?>>Harga Sewa Tertinggi</option>
    <option value="stok" <?= $urut === 'stok' ? 'selected' : '' ?>>Stok Terbanyak</option>
  </select>
  <button class="acc-ico" type="submit" style="flex:0;padding:8px" title="Filter & Cari" aria-label="Filter & Cari">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
  </button>
</form>

<?= alat_grid($alat) ?>
<?php require __DIR__ . '/includes/footer.php'; ?>