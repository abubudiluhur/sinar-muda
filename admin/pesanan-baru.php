<?php
// Admin mencatat pesanan secara manual (misalnya pesanan yang masuk lewat WhatsApp).
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$pelangganList = $pdo->query('SELECT id_plg, nama, no_tlp FROM pelanggan ORDER BY nama')->fetchAll();
$paketList     = $pdo->query('SELECT * FROM paket ORDER BY harga')->fetchAll();
$alatList      = $pdo->query('SELECT * FROM alat_musik ORDER BY nama_alat')->fetchAll();
$personelList  = $pdo->query("SELECT id_personel, nama, peran_instrumen FROM personel WHERE status_aktif = 'Aktif' ORDER BY nama")->fetchAll();
$paketMap      = array_column($paketList, null, 'kd_paket');
$alatMap       = array_column($alatList, null, 'kd_alat');
$plgMap        = array_column($pelangganList, null, 'id_plg');
$personelMap   = array_column($personelList, null, 'id_personel');

$mode = 'paket';
$id_plg = '';
$kd_paket = $paketList[0]['kd_paket'] ?? '';
$qty = [];
$pp = '1';
$id_personel = '';
$biaya = '0';
$status = 'Menunggu';
$tgl_acara = $jam_acara = $jenis_acara = $lokasi_acara = '';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $mode         = post('mode') === 'alat' ? 'alat' : 'paket';
        $id_plg       = post('id_plg');
        $kd_paket     = post('kd_paket');
        $pp           = post('pakai_personel') === '0' ? '0' : '1';
        $id_personel  = post('id_personel');
        $biaya        = post('biaya');
        $status       = post('status');
        $tgl_acara    = post('tgl_acara');
        $jam_acara    = post('jam_acara');
        $jenis_acara  = post('jenis_acara');
        $lokasi_acara = post('lokasi_acara');

        $raw = $_POST['qty'] ?? [];
        if (is_array($raw)) {
            foreach ($raw as $k => $v) {
                if (isset($alatMap[$k]) && is_numeric($v) && (int) $v > 0) { $qty[$k] = (int) $v; }
            }
        }

        if (!isset($plgMap[$id_plg])) { $err['id_plg'] = 'Pilih pelanggan.'; }
        if (!in_array($status, STATUS_PESANAN, true)) { $err['status'] = 'Pilih status yang tersedia.'; }
        if ($tgl_acara === '' || !valid_date($tgl_acara)) { $err['tgl_acara'] = 'Tanggal acara wajib diisi dengan format yang benar.'; }
        if (!valid_time($jam_acara)) { $err['jam_acara'] = 'Jam acara wajib diisi (format JJ:MM).'; }
        if (mb_strlen($jenis_acara) > 100) { $err['jenis_acara'] = 'Jenis acara maksimal 100 karakter.'; }

        $items = [];
        $total = 0.0;
        $biayaNilai = 0.0;
        $pakai = 1;
        if ($mode === 'paket') {
            if (!isset($paketMap[$kd_paket])) { $err['paket'] = 'Pilih paket yang tersedia.'; }
            else { $total = (float) $paketMap[$kd_paket]['harga']; }
        } else {
            $pakai = (int) $pp;
            foreach ($qty as $k => $n) {
                $a = $alatMap[$k];
                if ($n > (int) $a['jumlah_stok']) { $err['alat'] = 'Jumlah ' . $a['nama_alat'] . ' melebihi stok (' . $a['jumlah_stok'] . ').'; }
                $items[] = ['kd_alat' => $k, 'jumlah' => $n, 'harga_sewa' => $a['harga_sewa']];
                $total += $n * (float) $a['harga_sewa'];
            }
            if (!$items) { $err['alat'] = 'Pilih minimal satu alat musik.'; }
            if ($lokasi_acara === '') { $err['lokasi_acara'] = 'Lokasi acara wajib diisi untuk pesanan alat terpisah.'; }
            if ($biaya === '') { $biaya = '0'; }
            if (!is_numeric($biaya) || (float) $biaya < 0 || (float) $biaya > 9999999999.99) { $err['biaya'] = 'Biaya transportasi harus angka 0 atau lebih.'; }
            else { $biayaNilai = round((float) $biaya, 2); $total += $biayaNilai; }
        }

        $idP = null;
        if ($pakai && $id_personel !== '') {
            if (!isset($personelMap[$id_personel])) { $err['id_personel'] = 'Pilih personel yang aktif.'; }
            else { $idP = $id_personel; }
        }

        if (!$err) {
            try {
                $pdo->beginTransaction();
                $no = next_id('pesanan', 'no_pesanan', 'PSN', 3);
                $pdo->prepare(
                    'INSERT INTO pesanan (no_pesanan, tgl_pesanan, tgl_acara, jam_acara, jenis_acara, lokasi_acara,
                                          total, status_pesanan, id_plg, kd_paket, id_personel, pakai_personel, biaya_transportasi)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $no, date('Y-m-d'), $tgl_acara, $jam_acara . ':00', $jenis_acara ?: null, $lokasi_acara ?: null,
                    $total, $status, $id_plg, $mode === 'paket' ? $kd_paket : null, $idP, $pakai, $biayaNilai,
                ]);
                $ins = $pdo->prepare('INSERT INTO detail_pesanan (no_pesanan, kd_alat, jumlah, harga_sewa) VALUES (?,?,?,?)');
                foreach ($items as $it) { $ins->execute([$no, $it['kd_alat'], $it['jumlah'], $it['harga_sewa']]); }
                $pdo->commit();
                flash('ok', 'Pesanan ' . $no . ' berhasil dicatat.');
                redirect('admin/pesanan-detail.php?no=' . urlencode($no));
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $err['_'] = 'Pesanan gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}

$judul = 'Pesanan baru';
$aktif = 'admin';
$sub_aktif = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="head"><h1>Pesanan baru</h1>
  <a class="lnk" href="<?= e(url('admin/pesanan.php')) ?>">Kembali ke daftar</a></div>
<p class="mt" style="margin-bottom:16px">Untuk mencatat pesanan yang masuk di luar website, misalnya lewat WhatsApp. Pelanggan harus sudah terdaftar
  (<a class="lnk" href="<?= e(url('admin/master.php?t=pelanggan&a=baru')) ?>">tambah pelanggan</a>).</p>
<?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>

<form method="post" novalidate id="f"><?= csrf_field() ?>
<div class="card" style="max-width:720px">
  <label for="id_plg" style="margin-top:0">Pelanggan</label>
  <select id="id_plg" name="id_plg">
    <option value="">— Pilih pelanggan —</option>
    <?php foreach ($pelangganList as $p): ?>
      <option value="<?= e($p['id_plg']) ?>" <?= $id_plg === $p['id_plg'] ? 'selected' : '' ?>><?= e($p['nama']) ?><?= $p['no_tlp'] ? ' · ' . e($p['no_tlp']) : '' ?></option>
    <?php endforeach; ?>
  </select><?= fe($err, 'id_plg') ?>

  <label>Cara pemesanan</label>
  <div class="choices">
    <label class="choice"><input type="radio" name="mode" value="paket" <?= $mode === 'paket' ? 'checked' : '' ?>> Pakai paket</label>
    <label class="choice"><input type="radio" name="mode" value="alat" <?= $mode === 'alat' ? 'checked' : '' ?>> Pilih alat sendiri</label>
  </div>

  <div id="bagian-paket" <?= $mode === 'paket' ? '' : 'hidden' ?>>
    <label for="kd_paket">Paket</label>
    <select id="kd_paket" name="kd_paket">
      <?php foreach ($paketList as $p): ?>
        <option value="<?= e($p['kd_paket']) ?>" <?= $kd_paket === $p['kd_paket'] ? 'selected' : '' ?>><?= e($p['nama_paket']) ?> – <?= e(rupiah($p['harga'])) ?></option>
      <?php endforeach; ?>
    </select><?= fe($err, 'paket') ?>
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
    <label for="biaya">Biaya transportasi (Rp)</label>
    <input id="biaya" name="biaya" type="number" min="0" step="1" value="<?= e($biaya) ?>"><?= fe($err, 'biaya') ?>
  </div>

  <label for="id_personel">Tugaskan personel <span class="mt">(opsional, bisa diisi nanti)</span></label>
  <select id="id_personel" name="id_personel">
    <option value="">Belum ditugaskan</option>
    <?php foreach ($personelList as $r): ?>
      <option value="<?= e($r['id_personel']) ?>" <?= $id_personel === $r['id_personel'] ? 'selected' : '' ?>><?= e($r['nama']) ?> – <?= e($r['peran_instrumen']) ?></option>
    <?php endforeach; ?>
  </select><?= fe($err, 'id_personel') ?>

  <div class="row">
    <div><label for="tgl_acara">Tanggal acara</label>
      <input id="tgl_acara" name="tgl_acara" type="date" value="<?= e($tgl_acara) ?>"><?= fe($err, 'tgl_acara') ?></div>
    <div><label for="jam_acara">Jam acara</label>
      <input id="jam_acara" name="jam_acara" type="time" value="<?= e($jam_acara) ?>"><?= fe($err, 'jam_acara') ?></div>
  </div>
  <label for="jenis_acara">Jenis acara <span class="mt">(opsional)</span></label>
  <input id="jenis_acara" name="jenis_acara" maxlength="100" value="<?= e($jenis_acara) ?>"><?= fe($err, 'jenis_acara') ?>
  <label for="lokasi_acara">Lokasi acara</label>
  <textarea id="lokasi_acara" name="lokasi_acara" rows="2"><?= e($lokasi_acara) ?></textarea><?= fe($err, 'lokasi_acara') ?>
  <label for="status">Status</label>
  <select id="status" name="status">
    <?php foreach (STATUS_PESANAN as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
  </select><?= fe($err, 'status') ?>
  <p class="mt" style="font-size:12px">Total dihitung otomatis dari paket atau alat yang dipilih.</p>
  <p class="actions"><button class="btn">Simpan pesanan</button><a class="btn s" href="<?= e(url('admin/pesanan.php')) ?>">Batal</a></p>
</div>
</form>
<script>
(function () {
  var f = document.getElementById('f');
  function ubah() {
    var m = f.querySelector('input[name=mode]:checked').value;
    document.getElementById('bagian-paket').hidden = m !== 'paket';
    document.getElementById('bagian-alat').hidden = m !== 'alat';
  }
  f.addEventListener('change', ubah); ubah();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
