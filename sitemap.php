<?php
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');

$pdo = db();
$urls = [
    ['loc' => full_url('index.php'), 'priority' => '1.0'],
    ['loc' => full_url('paket.php'), 'priority' => '0.9'],
    ['loc' => full_url('alat.php'), 'priority' => '0.9'],
    ['loc' => full_url('blog.php'), 'priority' => '0.8'],
    ['loc' => full_url('tentang.php'), 'priority' => '0.7'],
];

foreach ($pdo->query('SELECT kd_paket FROM paket')->fetchAll(PDO::FETCH_COLUMN) as $kp) {
    $urls[] = ['loc' => full_url('detail.php?tipe=paket&kode=' . urlencode($kp)), 'priority' => '0.8'];
}
foreach ($pdo->query('SELECT kd_alat FROM alat_musik')->fetchAll(PDO::FETCH_COLUMN) as $ka) {
    $urls[] = ['loc' => full_url('detail.php?tipe=alat&kode=' . urlencode($ka)), 'priority' => '0.8'];
}
foreach ($pdo->query("SELECT slug FROM artikel WHERE status = 'Terbit'")->fetchAll(PDO::FETCH_COLUMN) as $sl) {
    $urls[] = ['loc' => full_url('artikel.php?slug=' . urlencode($sl)), 'priority' => '0.7'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url><loc>" . e($u['loc']) . "</loc><priority>{$u['priority']}</priority></url>\n";
}
echo '</urlset>';