<?php
require __DIR__ . '/includes/bootstrap.php';
$s = sanggar();
$judul = 'Tentang Sanggar Sinar Muda & Kontak';
$meta_desc = 'Profil Sanggar Sinar Muda, alamat sanggar, nomor WhatsApp resmi, dan area pelayanan pertunjukan Gambang Kromong Betawi.';
$aktif = 'tentang';
require __DIR__ . '/includes/header.php';
?>
<h1>Tentang Sanggar Sinar Muda</h1>
<p class="mt" style="margin-bottom:32px">Melestarikan warisan seni musik tradisional Gambang Kromong Betawi secara profesional.</p>

<section class="sec">
  <div><h2>Profil Sanggar</h2></div>
  <div>
    <p><?= e($s['profil']) ?></p>
    <?php if (!empty($s['visi'])): ?><p><?= e($s['visi']) ?></p><?php endif; ?>
  </div>
</section>

<section class="sec">
  <div><h2>Layanan Kami</h2></div>
  <div>
    <p>Sanggar Sinar Muda menyediakan jasa pertunjukan musik Gambang Kromong untuk pernikahan adat Betawi, khitanan, syukuran, hingga acara seremonial. Pelanggan dapat memesan paket pertunjukan lengkap maupun menyewa alat musik secara terpisah.</p>
    <div class="actions">
      <a class="btn sm" href="<?= e(url('paket.php')) ?>">Lihat Paket Pertunjukan</a>
      <a class="btn s sm" href="<?= e(url('alat.php')) ?>">Sewa Alat Musik</a>
    </div>
  </div>
</section>

<section class="sec">
  <div><h2>Kontak & Area Layanan</h2></div>
  <div class="card">
    <dl class="dl">
      <dt>Alamat Sanggar</dt><dd><?= e($s['alamat']) ?></dd>
      <dt>Area Pelayanan</dt><dd><?= e($s['area_layanan']) ?></dd>
      <dt>WhatsApp / Telp</dt><dd><a class="lnk" href="<?= e(wa_link('Halo Sanggar Sinar Muda, saya ingin konsultasi jadwal pertunjukan.')) ?>" target="_blank" rel="noopener"><?= e($s['telepon']) ?></a></dd>
      <dt>Jam Layanan</dt><dd><?= e($s['jam_layanan']) ?></dd>
      <dt>Media Sosial</dt><dd><?= e($s['media_sosial']) ?></dd>
    </dl>
    <?php if (!empty($s['maps_embed'])): ?>
      <div style="margin-top:16px"><iframe src="<?= e($s['maps_embed']) ?>" width="100%" height="260" style="border:0" loading="lazy"></iframe></div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>