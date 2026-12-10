<?php
require __DIR__ . '/includes/bootstrap.php';
$artikel = db()->query("SELECT * FROM artikel WHERE status = 'Terbit' ORDER BY created_at DESC")->fetchAll();
$judul = 'Artikel & Wawasan Budaya Gambang Kromong Betawi';
$meta_desc = 'Kumpulan artikel informatif mengenai sejarah Gambang Kromong, alat musik tradisional Betawi, dan panduan acara pernikahan adat.';
$aktif = 'blog';
require __DIR__ . '/includes/header.php';
?>
<h1>Wawasan Budaya & Gambang Kromong</h1>
<p class="mt" style="margin-bottom:28px">Mengenal lebih dekat sejarah, instrumen, dan tradisi pertunjukan musik Betawi.</p>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr))">
  <?php foreach ($artikel as $a): ?>
  <article class="card">
    <?php if (!empty($a['gambar'])): ?>
      <a href="<?= e(url('artikel.php?slug=' . urlencode($a['slug']))) ?>">
        <img src="<?= e(url($a['gambar'])) ?>" alt="<?= e($a['judul']) ?>" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:2px;margin-bottom:12px" loading="lazy">
      </a>
    <?php endif; ?>
    <span class="mt" style="font-size:11px;text-transform:uppercase;letter-spacing:.08em"><?= e($a['kategori']) ?></span>
    <h2 style="margin-top:6px"><a href="<?= e(url('artikel.php?slug=' . urlencode($a['slug']))) ?>" style="color:inherit;text-decoration:none"><?= e($a['judul']) ?></a></h2>
    <p class="mt"><?= e($a['ringkasan']) ?></p>
    <a class="lnk" href="<?= e(url('artikel.php?slug=' . urlencode($a['slug']))) ?>">Baca selengkapnya</a>
  </article>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>