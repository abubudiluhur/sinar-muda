</main>
<footer>
  <div class="fi">
    <div>
      <div class="lg">Sanggar Sinar Muda</div>
      <p class="mt">Pelestari seni pertunjukan musik tradisional Gambang Kromong Betawi dan penyewaan alat musik lengkap untuk wilayah <?= e(sanggar('area_layanan')) ?>.</p>
      <p><a class="btn s sm" href="<?= e(wa_link('Halo Sanggar Sinar Muda, saya ingin bertanya tentang pemesanan Gambang Kromong.')) ?>" target="_blank" rel="noopener" data-track="wa_footer">Hubungi via WhatsApp</a></p>
    </div>
    <div>
      <b>Layanan & Informasi</b>
      <a href="<?= e(url('paket.php')) ?>">Paket Pertunjukan</a>
      <a href="<?= e(url('alat.php')) ?>">Sewa Alat Musik</a>
      <a href="<?= e(url('blog.php')) ?>">Artikel Budaya Betawi</a>
      <a href="<?= e(url('tentang.php')) ?>">Tentang & Kontak</a>
    </div>
    <div>
      <b>Pelanggan</b>
      <a href="<?= e(url('keranjang.php')) ?>">Keranjang Pemesanan</a>
      <a href="<?= e(url('pesanan-saya.php')) ?>">Lacak Pesanan</a>
      <a href="<?= e(url('login.php')) ?>">Masuk Akun</a>
      <a href="<?= e(url('daftar.php')) ?>">Daftar Pelanggan</a>
    </div>
  </div>
</footer>
<div id="toast">
<?php foreach (flash() ?? [] as [$tipe, $pesan]): ?>
  <div class="tt <?= $tipe === 'error' ? 'e' : '' ?>" role="status"><?= e($pesan) ?></div>
<?php endforeach; ?>
</div>
<script>
setTimeout(function(){document.querySelectorAll('#toast .tt').forEach(function(t){t.remove()})},4500);
document.addEventListener('click',function(ev){
  var el=ev.target.closest('[data-track]');
  if(el && typeof gtag==='function'){gtag('event',el.getAttribute('data-track'),{event_category:'engagement'});}
});
</script>
<?php if (!is_admin()): $jmlCartFloat = cart_count(); ?>
  <a href="<?= e(url('keranjang.php')) ?>" 
     class="cart-float no-print" 
     title="Keranjang Pemesanan (<?= $jmlCartFloat ?>)" 
     aria-label="Keranjang Pemesanan">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
    <?php if ($jmlCartFloat > 0): ?><span class="cart-float-badge"><?= $jmlCartFloat ?></span><?php endif; ?>
  </a>
  <style>
    .cart-float{position:fixed;right:22px;bottom:22px;z-index:90;width:52px;height:52px;border-radius:999px;background:var(--pr);color:#fff;display:inline-flex;align-items:center;justify-content:center;text-decoration:none;box-shadow:0 4px 14px rgba(0,0,0,.22);transition:transform .15s ease}
    .cart-float:hover{transform:translateY(-2px);color:#fff}
    .cart-float-badge{position:absolute;top:-3px;right:-3px;min-width:20px;height:20px;padding:0 5px;border-radius:999px;background:#1A1816;color:#fff;font-size:11px;font-weight:600;line-height:20px;text-align:center;border:2px solid #fff}
    @media print{.no-print{display:none!important}}
  </style>
<?php endif; ?>
</body>
</html>