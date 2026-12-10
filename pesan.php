<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');

$pdo       = db();
$paketList = $pdo->query('SELECT * FROM paket ORDER BY harga')->fetchAll();
$alatList  = $pdo->query('SELECT * FROM alat_musik ORDER BY nama_alat')->fetchAll();
$paketMap  = array_column($paketList, null, 'kd_paket');
$alatMap   = array_column($alatList, null, 'kd_alat');

// Nilai awal formulir
$mode = 'paket';
$kd_paket = $paketList[0]['kd_paket'] ?? '';
$qty = [];
$pp = '1';
$tgl_acara = $jam_acara = $jenis_acara = $lokasi_acara = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $a = $_GET['alat'] ?? null;
    $p = $_GET['paket'] ?? null;
    if (is_string($a) && isset($alatMap[$a])) {
        $mode = 'alat';
        $qty[$a] = 1;
    } elseif (is_string($p) && isset($paketMap[$p])) {
        $kd_paket = $p;
    }
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $mode         = post('mode') === 'alat' ? 'alat' : 'paket';
        $kd_paket     = post('kd_paket');
        $pp           = post('pakai_personel') === '0' ? '0' : '1';
        $tgl_acara    = post('tgl_acara');
        $jam_acara    = post('jam_acara');
        $jenis_acara  = post('jenis_acara');
        $lokasi_acara = post('lokasi_acara');

        $raw = $_POST['qty'] ?? [];
        if (is_array($raw)) {
            foreach ($raw as $k => $v) {
                if (isset($alatMap[$k]) && is_numeric($v) && (int) $v > 0) {
                    $qty[$k] = (int) $v;
                }
            }
        }

        // Validasi data acara
        if ($tgl_acara === '' || !valid_date($tgl_acara)) { $err['tgl_acara'] = 'Tanggal acara wajib diisi dengan format yang benar.'; }
        elseif ($tgl_acara < date('Y-m-d')) { $err['tgl_acara'] = 'Tanggal acara tidak boleh sebelum hari ini.'; }
        if (!valid_time($jam_acara)) { $err['jam_acara'] = 'Jam acara wajib diisi (format JJ:MM).'; }
        if (mb_strlen($jenis_acara) > 100) { $err['jenis_acara'] = 'Jenis acara maksimal 100 karakter.'; }

        // Validasi pilihan & hitung total di server (harga selalu dari database)
        $items = [];
        $total = 0.0;
        if ($mode === 'paket') {
            if (!isset($paketMap[$kd_paket])) { $err['paket'] = 'Pilih paket yang tersedia.'; }
            else { $total = (float) $paketMap[$kd_paket]['harga']; }
        } else {
            foreach ($qty as $k => $n) {
                $a = $alatMap[$k];
                if ($n > (int) $a['jumlah_stok']) {
                    $err['alat'] = 'Jumlah ' . $a['nama_alat'] . ' melebihi stok (' . $a['jumlah_stok'] . ').';
                }
                $items[] = ['kd_alat' => $k, 'jumlah' => $n, 'harga_sewa' => $a['harga_sewa']];
                $total += $n * (float) $a['harga_sewa'];
            }
            if (!$items) { $err['alat'] = 'Pilih minimal satu alat musik.'; }
            if ($lokasi_acara === '') { $err['lokasi_acara'] = 'Lokasi acara wajib diisi untuk pesanan alat terpisah.'; }
        }

        if (!$err) {
            try {
                $pdo->beginTransaction();
                $no = next_id('pesanan', 'no_pesanan', 'PSN', 3);
                $pdo->prepare(
                    'INSERT INTO pesanan (no_pesanan, tgl_pesanan, tgl_acara, jam_acara, jenis_acara, lokasi_acara,
                                          total, status_pesanan, id_plg, kd_paket, id_personel, pakai_personel, biaya_transportasi)
                     VALUES (?,?,?,?,?,?,?,?,?,?,NULL,?,0)'
                )->execute([
                    $no, date('Y-m-d'), $tgl_acara, $jam_acara . ':00', $jenis_acara ?: null, $lokasi_acara ?: null,
                    $total, 'Menunggu', user()['id'], $mode === 'paket' ? $kd_paket : null,
                    $mode === 'paket' ? 1 : (int) $pp,
                ]);
                $ins = $pdo->prepare('INSERT INTO detail_pesanan (no_pesanan, kd_alat, jumlah, harga_sewa) VALUES (?,?,?,?)');
                foreach ($items as $it) {
                    $ins->execute([$no, $it['kd_alat'], $it['jumlah'], $it['harga_sewa']]);
                }
                $pdo->commit();
                flash('ok', 'Pesanan ' . $no . ' berhasil dibuat.');
                redirect('pesanan-saya.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $err['_'] = 'Pesanan gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}

// Data untuk ringkasan langsung di sisi browser (hanya tampilan; total asli dihitung ulang di server)
$js = [
    'paket' => array_map(fn($p) => ['nama' => $p['nama_paket'], 'harga' => (float) $p['harga']], $paketMap),
    'alat'  => array_map(fn($a) => ['nama' => $a['nama_alat'], 'harga' => (float) $a['harga_sewa'], 'stok' => (int) $a['jumlah_stok']], $alatMap),
];

$judul = 'Buat pesanan';
$aktif = 'pesan';
require __DIR__ . '/includes/header.php';
?>
<h1>Buat pesanan</h1>
<p class="mt" style="margin-bottom:24px">Pilih paket lengkap, atau pilih alat musik sendiri.</p>
<?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>

<form method="post" novalidate id="f"><?= csrf_field() ?>
<div class="two">
  <div class="card">
    <label style="margin-top:0">Cara pemesanan</label>
    <div class="choices">
      <label class="choice"><input type="radio" name="mode" value="paket" <?= $mode === 'paket' ? 'checked' : '' ?>> Pakai paket</label>
      <label class="choice"><input type="radio" name="mode" value="alat" <?= $mode === 'alat' ? 'checked' : '' ?>> Pilih alat sendiri</label>
    </div>

    <div id="bagian-paket" <?= $mode === 'paket' ? '' : 'hidden' ?>>
      <label for="kd_paket">Paket</label>
      <select id="kd_paket" name="kd_paket">
        <?php foreach ($paketList as $p): ?>
          <option value="<?= e($p['kd_paket']) ?>" <?= $kd_paket === $p['kd_paket'] ? 'selected' : '' ?>>
            <?= e($p['nama_paket']) ?> – <?= e(rupiah($p['harga'])) ?> (<?= e($p['durasi_jam']) ?> jam, <?= e($p['jumlah_personel']) ?> personel)
          </option>
        <?php endforeach; ?>
      </select>
      <?= fe($err, 'paket') ?>
      <p class="mt" style="font-size:12px">Harga paket sudah termasuk personel dan transportasi.</p>
    </div>

    <div id="bagian-alat" <?= $mode === 'alat' ? '' : 'hidden' ?>>
      <label>Alat musik</label>
      <?php foreach ($alatList as $a): $habis = (int) $a['jumlah_stok'] === 0; ?>
        <div class="qrow">
          <span><?= e($a['nama_alat']) ?><br><small class="mt"><?= e(rupiah($a['harga_sewa'])) ?> · stok <?= (int) $a['jumlah_stok'] ?></small></span>
          <input type="number" min="0" max="<?= (int) $a['jumlah_stok'] ?>" name="qty[<?= e($a['kd_alat']) ?>]"
                 value="<?= (int) ($qty[$a['kd_alat']] ?? 0) ?>" <?= $habis ? 'disabled' : '' ?> aria-label="Jumlah <?= e($a['nama_alat']) ?>">
        </div>
      <?php endforeach; ?>
      <?= fe($err, 'alat') ?>
      <label>Personel</label>
      <div class="choices">
        <label class="choice"><input type="radio" name="pakai_personel" value="1" <?= $pp === '1' ? 'checked' : '' ?>> Dengan personel</label>
        <label class="choice"><input type="radio" name="pakai_personel" value="0" <?= $pp === '0' ? 'checked' : '' ?>> Tanpa personel</label>
      </div>
    </div>

    <div class="row">
      <div><label for="tgl_acara">Tanggal acara</label>
        <input id="tgl_acara" name="tgl_acara" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($tgl_acara) ?>"><?= fe($err, 'tgl_acara') ?></div>
      <div><label for="jam_acara">Jam acara</label>
        <input id="jam_acara" name="jam_acara" type="time" value="<?= e($jam_acara) ?>"><?= fe($err, 'jam_acara') ?></div>
    </div>
    <label for="jenis_acara">Jenis acara <span class="mt">(opsional)</span></label>
    <input id="jenis_acara" name="jenis_acara" maxlength="100" placeholder="Pernikahan, khitanan, syukuran" value="<?= e($jenis_acara) ?>"><?= fe($err, 'jenis_acara') ?>
    <label for="lokasi_acara">Lokasi acara</label>
    <textarea id="lokasi_acara" name="lokasi_acara" rows="2" placeholder="Alamat lengkap"><?= e($lokasi_acara) ?></textarea><?= fe($err, 'lokasi_acara') ?>
  </div>

  <div class="card sticky">
    <h2>Ringkasan</h2>
    <div id="ringkasan"></div>
    <div class="sum t"><span id="label-total">Total</span><span id="total">Rp0</span></div>
    <p class="mt" id="catatan" style="font-size:12px"></p>
    <button class="btn" style="width:100%">Kirim pesanan</button>
  </div>
</div>
</form>

<script>
(function () {
  var D = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var f = document.getElementById('f');
  var rp = function (n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); };
  function mode() { return f.querySelector('input[name=mode]:checked').value; }
  function baris(a, b) {
    var d = document.createElement('div'); d.className = 'sum';
    var x = document.createElement('span'), y = document.createElement('span');
    x.textContent = a; y.textContent = b; d.append(x, y); return d;
  }
  function hitung() {
    var m = mode(), box = document.getElementById('ringkasan'), total = 0;
    box.textContent = '';
    document.getElementById('bagian-paket').hidden = m !== 'paket';
    document.getElementById('bagian-alat').hidden = m !== 'alat';
    if (m === 'paket') {
      var p = D.paket[document.getElementById('kd_paket').value];
      if (p) { total = p.harga; box.append(baris(p.nama, rp(p.harga))); }
      document.getElementById('catatan').textContent = 'Harga sudah termasuk personel dan transportasi.';
      document.getElementById('label-total').textContent = 'Total';
    } else {
      f.querySelectorAll('input[name^="qty["]').forEach(function (i) {
        var k = i.name.slice(4, -1), n = Math.max(0, Math.min(D.alat[k].stok, parseInt(i.value, 10) || 0));
        if (n > 0) { total += n * D.alat[k].harga; box.append(baris(D.alat[k].nama + ' × ' + n, rp(n * D.alat[k].harga))); }
      });
      document.getElementById('catatan').textContent = 'Biaya transportasi ditambahkan admin setelah melihat lokasi acara.';
      document.getElementById('label-total').textContent = 'Total sementara';
    }
    document.getElementById('total').textContent = rp(total);
  }
  f.addEventListener('input', hitung); f.addEventListener('change', hitung); hitung();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
