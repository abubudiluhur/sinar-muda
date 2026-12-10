<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();
$tipe = get_str('tipe') === 'alat' ? 'alat' : 'paket';
$kode = get_str('kode');

if ($tipe === 'paket') {
    $st = $pdo->prepare('SELECT * FROM paket WHERE kd_paket = ?');
    $st->execute([$kode]);
    $item = $st->fetch();
} else {
    $st = $pdo->prepare('SELECT * FROM alat_musik WHERE kd_alat = ?');
    $st->execute([$kode]);
    $item = $st->fetch();
    if ($item && is_pelanggan()) {
        $pdo->prepare('INSERT IGNORE INTO lihat (id_plg, kd_alat) VALUES (?, ?)')->execute([user()['id'], $kode]);
    }
}

if (!$item) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$nama = $tipe === 'paket' ? $item['nama_paket'] : $item['nama_alat'];
$harga = $tipe === 'paket' ? (float) $item['harga'] : (float) $item['harga_sewa'];
$stok = $tipe === 'paket' ? 99 : (int) $item['jumlah_stok'];

$judul = $nama;
$meta_desc = ($item['deskripsi'] ?: $nama) . ' – Layanan Sanggar Sinar Muda dengan harga ' . rupiah($harga) . '.';
$aktif = $tipe;
$schema_json = [
    '@context' => 'https://schema.org',
    '@type' => $tipe === 'paket' ? 'Service' : 'Product',
    'name' => $nama,
    'description' => $meta_desc,
    'provider' => ['@type' => 'LocalBusiness', 'name' => 'Sanggar Sinar Muda'],
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'IDR',
        'price' => $harga,
        'availability' => $stok > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
    ],
];
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="Breadcrumb" class="mt" style="font-size:12px;margin-bottom:16px">
  <a href="<?= e(url('index.php')) ?>" style="color:inherit">Beranda</a> /
  <a href="<?= e(url($tipe === 'paket' ? 'paket.php' : 'alat.php')) ?>" style="color:inherit"><?= $tipe === 'paket' ? 'Paket' : 'Alat Musik' ?></a> /
  <span><?= e($nama) ?></span>
</nav>

<div class="two">
  <?php if (!empty($item['gambar'])): ?>
    <div>
      <img src="<?= e(url($item['gambar'])) ?>" alt="<?= e($nama) ?>" style="width:100%;aspect-ratio:4/3;object-fit:cover;border:1px solid var(--ln);border-radius:4px">
    </div>
  <?php else: ?>
    <div class="tile" style="aspect-ratio:1/1;border:1px solid var(--ln)">
      <b><?= e($tipe === 'paket' ? $item['durasi_jam'] . ' Jam' : mb_substr($nama, 0, 1)) ?></b>
      <span><?= e($tipe === 'paket' ? $item['jumlah_personel'] . ' Personel Lengkap' : $item['jenis_alat'] . ' · Kondisi ' . $item['kondisi']) ?></span>
    </div>
  <?php endif; ?>

  <div class="card">
    <span class="mt" style="text-transform:uppercase;font-size:11px;letter-spacing:.08em"><?= $tipe === 'paket' ? 'Paket Pertunjukan' : 'Sewa Alat Musik' ?></span>
    <h1 style="margin-top:4px"><?= e($nama) ?></h1>
    <div style="font-size:24px;font-weight:600;color:var(--pr);margin:12px 0"><?= e(rupiah($harga)) ?></div>

    <p><?= nl2br(e($item['deskripsi'] ?: ($tipe === 'paket'
        ? 'Paket pertunjukan Gambang Kromong lengkap dengan formasi pemain berpengalaman, tata suara standar, dan transportasi alat.'
        : 'Instrumen musik tradisional Gambang Kromong dalam kondisi terawat dan siap pakai untuk memeriahkan acara Anda.'))) ?></p>

    <?php if ($tipe === 'paket'): ?>
      <dl class="dl" style="margin-top:16px">
        <dt>Durasi Tampil</dt><dd><?= (int) $item['durasi_jam'] ?> Jam</dd>
        <dt>Personel</dt><dd><?= (int) $item['jumlah_personel'] ?> Orang</dd>
        <dt>Transportasi</dt><dd>Sudah termasuk (senilai <?= e(rupiah($item['biaya_transportasi'])) ?>)</dd>
        <?php if (!empty($item['fasilitas'])): ?>
          <dt>Fasilitas</dt><dd><?= e($item['fasilitas']) ?></dd>
        <?php endif; ?>
      </dl>
    <?php else: ?>
      <dl class="dl" style="margin-top:16px">
        <dt>Kategori</dt><dd><?= e($item['jenis_alat']) ?></dd>
        <dt>Kondisi</dt><dd><?= e($item['kondisi']) ?></dd>
        <dt>Ketersediaan</dt><dd><?= $stok > 0 ? $stok . ' unit tersedia' : status_badge('Habis') ?></dd>
      </dl>
    <?php endif; ?>

    <?php if ($stok > 0): ?>
      <form method="post" action="<?= e(url('keranjang.php')) ?>" style="margin-top:20px">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="tambah">
        <input type="hidden" name="tipe" value="<?= e($tipe) ?>">
        <input type="hidden" name="kode" value="<?= e($kode) ?>">
        <?php if ($tipe === 'alat'): ?>
          <label for="qty">Jumlah sewa</label>
          <input id="qty" name="jumlah" type="number" min="1" max="<?= $stok ?>" value="1" style="max-width:120px">
        <?php endif; ?>
        <div class="actions">
          <button class="btn" type="submit" data-track="add_to_cart">Tambah ke Keranjang</button>
          <a class="btn s" href="<?= e(url('pesan.php?' . $tipe . '=' . urlencode($kode))) ?>">Pesan Langsung</a>
        </div>
      </form>
    <?php else: ?>
      <p class="err">Stok alat sedang habis disewa.</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>