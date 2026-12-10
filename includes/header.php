<?php
$judul      = $judul ?? config('app_name');
$meta_desc  = $meta_desc ?? config('seo')['default_desc'];
$canonical  = $canonical ?? full_url(ltrim($_SERVER['REQUEST_URI'] ?? '', '/'));
$schema_json = $schema_json ?? null;
$aktif      = $aktif ?? '';
$u          = user();

$menu = [
    ['index', 'Beranda', 'index.php'],
    ['paket', 'Paket', 'paket.php'],
    ['alat', 'Alat musik', 'alat.php'],
    ['blog', 'Artikel', 'blog.php'],
    ['tentang', 'Tentang kami', 'tentang.php'],
];
if (is_admin()) {
    $menu = [['admin', 'Panel admin', 'admin/index.php']];
    $subnav = [
        ['dashboard', 'Dashboard', 'admin/index.php'],
        ['pesanan', 'Pesanan', 'admin/pesanan.php'],
        ['jadwal', 'Jadwal & Stok', 'admin/jadwal.php'],
        ['pembayaran', 'Pembayaran', 'admin/pembayaran.php'],
        ['laporan', 'Laporan', 'admin/laporan.php'],
        ['galeri', 'Galeri & Testimoni', 'admin/galeri-testimoni.php'],
        ['pelanggan', 'Pelanggan', 'admin/master.php?t=pelanggan'],
        ['paket', 'Paket', 'admin/master.php?t=paket'],
        ['personel', 'Personel', 'admin/master.php?t=personel'],
        ['alat_musik', 'Alat musik', 'admin/master.php?t=alat_musik'],
        ['artikel', 'Blog SEO', 'admin/artikel.php'],
        ['admin', 'Admin', 'admin/master.php?t=admin'],
    ];
}

// Schema.org Default LocalBusiness / MusicGroup
$baseSchema = [
    '@context' => 'https://schema.org',
    '@type' => ['LocalBusiness', 'MusicGroup'],
    'name' => 'Sanggar Sinar Muda',
    'description' => config('seo')['default_desc'],
    'url' => full_url('index.php'),
    'telephone' => sanggar('telepon'),
    'areaServed' => sanggar('area_layanan'),
    'address' => [
        '@type' => 'PostalAddress',
        'addressLocality' => 'Jakarta',
        'addressRegion' => 'DKI Jakarta',
        'addressCountry' => 'ID',
        'streetAddress' => sanggar('alamat'),
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($judul) ?> – Sanggar Sinar Muda</title>
<meta name="description" content="<?= e($meta_desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if (!empty(config('seo')['gsc_verify'])): ?>
<meta name="google-site-verification" content="<?= e(config('seo')['gsc_verify']) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($judul) ?> – Sanggar Sinar Muda">
<meta property="og:description" content="<?= e($meta_desc) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e($canonical) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Plus+Jakarta+Sans:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
<style>
.acc{display:flex;align-items:center;gap:16px;margin-left:auto}
.acc-ico{display:inline-flex;align-items:center;justify-content:center;position:relative;padding:8px 10px;border-radius:6px;color:inherit;text-decoration:none;background:none;border:0;cursor:pointer;transition:background .15s,color .15s}
.acc-ico:hover,.acc-ico.on{color:var(--pr);background:rgba(142,27,43,.08)}
</style>
<script type="application/ld+json"><?= json_encode($schema_json ?: $baseSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php if (!empty(config('seo')['ga4_id'])): $ga = config('seo')['ga4_id']; ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($ga) ?>');</script>
<?php endif; ?>
</head>
<body>
<div class="ann">Kesenian Tradisional Betawi · Harga paket sudah termasuk personel dan transportasi</div>
<header>
  <div class="bar">
    <a class="logo" href="<?= e(url('index.php')) ?>">Sinar Muda<small>Sanggar Gambang Kromong</small></a>
    <nav aria-label="Navigasi utama">
      <?php foreach ($menu as [$k, $label, $href]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $aktif === $k ? 'on' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="acc">
      <?php if (is_pelanggan()): ?>
        <a href="<?= e(url('pesanan-saya.php')) ?>" class="acc-ico <?= $aktif === 'pesanan-saya' ? 'on' : '' ?>" title="Pesanan Saya" aria-label="Pesanan Saya">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </a>
      <?php endif; ?>
      <?php if ($u): ?>
        <a href="<?= e(url(is_admin() ? 'admin/profil.php' : 'profil.php')) ?>" class="acc-ico <?= $aktif === 'profil' ? 'on' : '' ?>" title="Profil (<?= e($u['nama']) ?>)" aria-label="Profil">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
        <form method="post" action="<?= e(url('logout.php')) ?>" style="display:inline;margin:0"><?= csrf_field() ?>
          <button class="acc-ico" type="submit" title="Keluar" aria-label="Keluar" style="color:var(--er)">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          </button>
        </form>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="acc-ico <?= $aktif === 'login' ? 'on' : '' ?>" title="Masuk Akun" aria-label="Masuk Akun">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
      <?php endif; ?>
    </div>
  </div>
  <?php if (is_admin() && !empty($subnav)): ?>
    <div class="sub"><div class="bar"><nav aria-label="Menu admin">
      <?php foreach ($subnav as [$k, $label, $href]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= ($sub_aktif ?? '') === $k ? 'on' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav></div></div>
  <?php endif; ?>
</header>
<main>