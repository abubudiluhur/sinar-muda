<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();
$paket   = $pdo->query('SELECT * FROM paket ORDER BY harga')->fetchAll();
$alat    = $pdo->query('SELECT * FROM alat_musik ORDER BY kd_alat LIMIT 4')->fetchAll();
$artikel = $pdo->query("SELECT * FROM artikel WHERE status = 'Terbit' ORDER BY created_at DESC LIMIT 3")->fetchAll();

$faqs = [
    ['Apa saja yang termasuk dalam paket pertunjukan Gambang Kromong?', 'Seluruh paket pertunjukan Sanggar Sinar Muda sudah mencakup formasi pemain musik tradisional sesuai paket, instrumen lengkap, serta biaya transportasi ke lokasi acara.'],
    ['Bisakah menyewa alat musik Gambang Kromong tanpa personel?', 'Bisa. Anda dapat memilih alat musik satuan seperti Gambang, Kromong, Kendang, atau Gong di menu Alat Musik dan memilih opsi Sewa Alat Saja saat checkout.'],
    ['Bagaimana cara memastikan tanggal acara tidak bentrok?', 'Sistem pemesanan kami memvalidasi ketersediaan tanggal dan personel secara otomatis saat proses checkout. Anda juga dapat berkonsultasi langsung melalui tombol WhatsApp.'],
    ['Metode pembayaran apa saja yang didukung?', 'Kami mendukung pembayaran online otomatis (QRIS, Virtual Account, E-Wallet melalui Midtrans) maupun transfer bank dengan unggah bukti pembayaran.'],
];

$judul = 'Jasa Pertunjukan Gambang Kromong Betawi & Sewa Alat Musik';
$aktif = 'index';
$schema_json = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => ['LocalBusiness', 'MusicGroup'],
            'name' => 'Sanggar Sinar Muda',
            'description' => config('seo')['default_desc'],
            'url' => full_url('index.php'),
            'telephone' => sanggar('telepon'),
            'areaServed' => sanggar('area_layanan'),
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn($f) => [
                '@type' => 'Question',
                'name' => $f[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ], $faqs),
        ],
    ],
];
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="hc">
    <span class="hero-label">KESENIAN TRADISIONAL BETAWI</span>
    <h1>Jasa Pertunjukan Musik Gambang Kromong Betawi</h1>
    <p>
      Hadirkan nuansa autentik budaya Betawi untuk pernikahan, khitanan, dan acara istimewa Anda.
      Tersedia paket pertunjukan lengkap maupun sewa alat musik satuan.
    </p>
    <div class="hb">
      <a class="btn" href="<?= e(url('paket.php')) ?>">Lihat Paket Pertunjukan</a>
      <a class="btn s" href="<?= e(wa_link('Halo Sanggar Sinar Muda, saya ingin cek ketersediaan jadwal Gambang Kromong.')) ?>" target="_blank" rel="noopener" data-track="wa_hero">Konsultasi WhatsApp</a>
    </div>
  </div>
</section>

<div class="trust" style="margin-bottom:56px">
  <div><b>Formasi Autentik</b><span>Pemain berpengalaman & instrumen asli Betawi</span></div>
  <div><b>Harga Transparan</b><span>Paket sudah termasuk personel & transportasi</span></div>
  <div><b>Cek Jadwal Real-Time</b><span>Sistem pemesanan terintegrasi anti-bentrok</span></div>
  <div><b>Invoice & Pembayaran Resmi</b><span>Dukungan pembayaran online & bukti transaksi</span></div>
</div>

<section class="sec">
  <div>
    <h2>Paket Pertunjukan</h2>
    <p class="mt">Pilihan durasi dan formasi pemain sesuai skala acara Anda.</p>
    <a href="<?= e(url('paket.php')) ?>">Semua paket</a>
  </div>
  <?= paket_grid($paket) ?>
</section>

<section class="sec">
  <div>
    <h2>Sewa Alat Musik</h2>
    <p class="mt">Instrumen Gambang, Kromong, Kendang, dan Gong siap pakai.</p>
    <a href="<?= e(url('alat.php')) ?>">Semua alat</a>
  </div>
  <?= alat_grid($alat) ?>
</section>

<section class="sec">
  <div>
    <h2>Pertanyaan Umum (FAQ)</h2>
    <p class="mt">Informasi seputar pemesanan jasa & penyewaan.</p>
  </div>
  <div>
    <?php foreach ($faqs as [$tanya, $jawab]): ?>
      <details class="card" style="margin-bottom:12px">
        <summary style="font-weight:600;cursor:pointer"><?= e($tanya) ?></summary>
        <p class="mt" style="margin:10px 0 0"><?= e($jawab) ?></p>
      </details>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($artikel): ?>
<section class="sec">
  <div>
    <h2>Wawasan Budaya</h2>
    <p class="mt">Mengenal seni Gambang Kromong Betawi.</p>
    <a href="<?= e(url('blog.php')) ?>">Semua artikel</a>
  </div>
  <div class="grid">
    <?php foreach ($artikel as $a): ?>
      <article class="card">
        <h3 style="margin-top:0"><a href="<?= e(url('artikel.php?slug=' . urlencode($a['slug']))) ?>" style="color:inherit;text-decoration:none"><?= e($a['judul']) ?></a></h3>
        <p class="mt" style="font-size:13px"><?= e($a['ringkasan']) ?></p>
        <a class="lnk" href="<?= e(url('artikel.php?slug=' . urlencode($a['slug']))) ?>">Baca artikel</a>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<div class="card" style="text-align:center;padding:40px 24px">
  <h2 style="font-size:26px">Siap Memeriahkan Acara Anda dengan Gambang Kromong?</h2>
  <p class="mt" style="max-width:540px;margin:8px auto 20px">Pilih paket pertunjukan secara online atau diskusikan kebutuhan acara Anda bersama tim Sanggar Sinar Muda.</p>
  <div class="actions" style="justify-content:center">
    <a class="btn" href="<?= e(url('paket.php')) ?>">Pesan Sekarang</a>
    <a class="btn s" href="<?= e(wa_link('Halo Sanggar Sinar Muda, saya ingin memesan jasa Gambang Kromong.')) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>