<?php
require __DIR__ . '/includes/bootstrap.php';
$slug = get_str('slug');
$st = db()->prepare("SELECT * FROM artikel WHERE slug = ? AND status = 'Terbit'");
$st->execute([$slug]);
$art = $st->fetch();

if (!$art) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$judul = $art['judul'];
$meta_desc = $art['meta_description'] ?: $art['ringkasan'];
$aktif = 'blog';
$schema_json = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $art['judul'],
    'description' => $meta_desc,
    'datePublished' => date('c', strtotime($art['created_at'])),
    'author' => ['@type' => 'Organization', 'name' => 'Sanggar Sinar Muda'],
    'publisher' => ['@type' => 'Organization', 'name' => 'Sanggar Sinar Muda'],
];
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="Breadcrumb" class="mt" style="font-size:12px;margin-bottom:16px">
  <a href="<?= e(url('index.php')) ?>" style="color:inherit">Beranda</a> /
  <a href="<?= e(url('blog.php')) ?>" style="color:inherit">Artikel</a> /
  <span><?= e($art['kategori']) ?></span>
</nav>

<article class="card" style="max-width:760px;margin:auto">
  <span class="mt" style="font-size:12px"><?= e($art['kategori']) ?> · <?= e(date('d M Y', strtotime($art['created_at']))) ?></span>
  <h1 style="margin-top:6px"><?= e($art['judul']) ?></h1>
  <?php if (!empty($art['gambar'])): ?>
    <img src="<?= e(url($art['gambar'])) ?>" alt="<?= e($art['judul']) ?>" style="width:100%;max-height:400px;object-fit:cover;border-radius:3px;margin-top:16px">
  <?php endif; ?>
  <div style="margin-top:20px;line-height:1.8"><?= $art['konten'] ?></div>
  <hr style="border:0;border-top:1px solid var(--ln);margin:28px 0">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <span>Ingin menghadirkan Gambang Kromong di acara Anda?</span>
    <a class="btn sm" href="<?= e(url('paket.php')) ?>">Lihat Paket Pertunjukan</a>
  </div>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>