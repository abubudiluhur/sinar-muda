<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');

$pdo = db();
$idPlg = user()['id'];

// Pindahkan session cart jika baru saja login sebelum checkout
if (!empty($_SESSION['cart'])) {
    $ins = $pdo->prepare('INSERT INTO keranjang (id_plg, tipe_item, kode_item, jumlah) VALUES (?,?,?,?)
                          ON DUPLICATE KEY UPDATE jumlah = jumlah + VALUES(jumlah)');
    foreach ($_SESSION['cart'] as $key => $qty) {
        [$t, $k] = explode(':', $key, 2);
        $ins->execute([$idPlg, $t, $k, max(1, (int) $qty)]);
    }
    unset($_SESSION['cart']);
}

$stPlg = $pdo->prepare('SELECT * FROM pelanggan WHERE id_plg = ?');
$stPlg->execute([$idPlg]);
$plg = $stPlg->fetch();

// Muat item keranjang
$stCart = $pdo->prepare('SELECT tipe_item, kode_item, jumlah FROM keranjang WHERE id_plg = ?');
$stCart->execute([$idPlg]);
$cartRows = $stCart->fetchAll();

if (!$cartRows) {
    flash('error', 'Keranjang Anda kosong. Pilih paket atau alat musik terlebih dahulu.');
    redirect('paket.php');
}

$paketItem = null;
$alatItems = [];
$subtotal = 0.0;

foreach ($cartRows as $c) {
    if ($c['tipe_item'] === 'paket') {
        $st = $pdo->prepare('SELECT * FROM paket WHERE kd_paket = ?');
        $st->execute([$c['kode_item']]);
        if ($pk = $st->fetch()) {
            $paketItem = $pk;
            $subtotal += (float) $pk['harga'];
        }
    } else {
        $st = $pdo->prepare('SELECT * FROM alat_musik WHERE kd_alat = ?');
        $st->execute([$c['kode_item']]);
        if ($al = $st->fetch()) {
            $qty = (int) $c['jumlah'];
            $alatItems[] = ['data' => $al, 'jumlah' => $qty, 'sub' => $qty * (float) $al['harga_sewa']];
            $subtotal += $qty * (float) $al['harga_sewa'];
        }
    }
}

$nama_pemesan = $plg['nama'];
$no_wa        = (string) $plg['no_tlp'];
$jenis_acara  = '';
$tgl_acara    = '';
$jam_acara    = '';
$lokasi_acara = (string) $plg['alamat'];
$catatan      = '';
$pp           = $paketItem ? '1' : '0';
$err          = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $nama_pemesan = post('nama_pemesan');
        $no_wa        = preg_replace('/[^0-9]/', '', post('no_wa'));
        $jenis_acara  = post('jenis_acara');
        $tgl_acara    = post('tgl_acara');
        $jam_acara    = post('jam_acara');
        $lokasi_acara = post('lokasi_acara');
        $catatan      = post('catatan');
        $pp           = $paketItem ? '1' : (post('pakai_personel') === '1' ? '1' : '0');

        if ($nama_pemesan === '') $err['nama_pemesan'] = 'Nama pemesan wajib diisi.';
        if ($no_wa === '' || strlen($no_wa) < 9) $err['no_wa'] = 'Nomor WhatsApp wajib diisi (minimal 9 digit angka).';
        if ($jenis_acara === '') $err['jenis_acara'] = 'Jenis acara wajib diisi.';
        if (!valid_date($tgl_acara)) $err['tgl_acara'] = 'Tanggal acara wajib diisi.';
        elseif ($tgl_acara < date('Y-m-d')) $err['tgl_acara'] = 'Tanggal acara tidak boleh mundur sebelum hari ini.';
        if (!valid_time($jam_acara)) $err['jam_acara'] = 'Jam acara wajib diisi.';
        if ($lokasi_acara === '') $err['lokasi_acara'] = 'Lokasi pertunjukan wajib diisi.';

        if (!$err) {
            try {
                $pdo->beginTransaction();

                // 1. Validasi stok terkini dengan row lock (FOR UPDATE) mencegah race condition
                foreach ($alatItems as $it) {
                    $lock = $pdo->prepare('SELECT nama_alat, jumlah_stok FROM alat_musik WHERE kd_alat = ? FOR UPDATE');
                    $lock->execute([$it['data']['kd_alat']]);
                    $curAlat = $lock->fetch();
                    if (!$curAlat || $it['jumlah'] > (int) $curAlat['jumlah_stok']) {
                        throw new RuntimeException('Stok ' . ($curAlat['nama_alat'] ?? 'alat') . ' tidak mencukupi.');
                    }
                }

                // 2. Validasi bentrok jadwal jika memesan paket / personel penuh di tanggal & jam berdekatan
                if ($paketItem !== null || $pp === '1') {
                    $cekJadwal = $pdo->prepare(
                        "SELECT COUNT(*) FROM pesanan
                          WHERE tgl_acara = ? AND kd_paket IS NOT NULL
                            AND status_pesanan IN ('Menunggu','Dikonfirmasi')
                            AND ABS(TIME_TO_SEC(TIMEDIFF(jam_acara, ?))) < 14400"
                    );
                    $cekJadwal->execute([$tgl_acara, $jam_acara . ':00']);
                    if ((int) $cekJadwal->fetchColumn() > 0) {
                        throw new RuntimeException('Jadwal pertunjukan pada tanggal dan jam tersebut sudah terisi. Silakan pilih waktu lain atau hubungi admin via WhatsApp.');
                    }
                }

                $no = next_id('pesanan', 'no_pesanan', 'PSN', 3);
                $noInv = 'INV-' . date('Ymd') . '-' . $no;

                $pdo->prepare(
                    'INSERT INTO pesanan (no_pesanan, no_invoice, tgl_pesanan, tgl_acara, jam_acara, jenis_acara, lokasi_acara,
                                          catatan, total, status_pesanan, id_plg, nama_pemesan, no_wa_pemesan, kd_paket,
                                          id_personel, pakai_personel, biaya_transportasi, diskon)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,0,0)'
                )->execute([
                    $no, $noInv, date('Y-m-d'), $tgl_acara, $jam_acara . ':00', $jenis_acara, $lokasi_acara,
                    $catatan ?: null, $subtotal, 'Menunggu', $idPlg, $nama_pemesan, $no_wa,
                    $paketItem ? $paketItem['kd_paket'] : null, (int) $pp,
                ]);

                $insDet = $pdo->prepare('INSERT INTO detail_pesanan (no_pesanan, kd_alat, jumlah, harga_sewa) VALUES (?,?,?,?)');
                foreach ($alatItems as $it) {
                    $insDet->execute([$no, $it['data']['kd_alat'], $it['jumlah'], $it['data']['harga_sewa']]);
                }

                // Kosongkan keranjang & catat log status
                $pdo->prepare('DELETE FROM keranjang WHERE id_plg = ?')->execute([$idPlg]);
                catat_log_pesanan($pdo, $no, null, 'Menunggu', 'Pesanan dibuat oleh pelanggan melalui checkout.', $plg['nama']);

                $pdo->commit();
                flash('ok', 'Pesanan ' . $no . ' berhasil dibuat! Silakan lanjutkan pembayaran.');
                redirect($paketItem ? 'bayar.php?no=' . urlencode($no) : 'pesanan-saya.php');
            } catch (RuntimeException $re) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err['_'] = $re->getMessage();
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err['_'] = 'Terjadi kesalahan sistem saat menyimpan pesanan. Silakan coba lagi.';
            }
        }
    }
}

$judul = 'Checkout Pemesanan';
$aktif = 'keranjang';
require __DIR__ . '/includes/header.php';
?>
<h1>Checkout Pemesanan</h1>
<p class="mt" style="margin-bottom:24px">Lengkapi detail acara dan lokasi pertunjukan Anda.</p>
<?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>

<form method="post" novalidate><?= csrf_field() ?>
<div class="two">
  <div class="card">
    <h2>Informasi Pemesan & Acara</h2>
    <div class="row">
      <div>
        <label for="nama_pemesan">Nama Lengkap Pemesan</label>
        <input id="nama_pemesan" name="nama_pemesan" value="<?= e($nama_pemesan) ?>"><?= fe($err, 'nama_pemesan') ?>
      </div>
      <div>
        <label for="no_wa">Nomor WhatsApp Aktif</label>
        <input id="no_wa" name="no_wa" inputmode="numeric" placeholder="0812xxxxxxxx" value="<?= e($no_wa) ?>"><?= fe($err, 'no_wa') ?>
      </div>
    </div>

    <label for="jenis_acara">Jenis Acara</label>
    <input id="jenis_acara" name="jenis_acara" placeholder="Pernikahan Adat Betawi, Khitanan, Syukuran, Acara Kantor" value="<?= e($jenis_acara) ?>"><?= fe($err, 'jenis_acara') ?>

    <div class="row">
      <div>
        <label for="tgl_acara">Tanggal Acara</label>
        <input id="tgl_acara" name="tgl_acara" type="date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($tgl_acara) ?>"><?= fe($err, 'tgl_acara') ?>
      </div>
      <div>
        <label for="jam_acara">Jam Mulai Acara</label>
        <input id="jam_acara" name="jam_acara" type="time" value="<?= e($jam_acara) ?>"><?= fe($err, 'jam_acara') ?>
      </div>
    </div>

    <?php if (!$paketItem): ?>
      <label>Kebutuhan Personel</label>
      <div class="choices">
        <label class="choice"><input type="radio" name="pakai_personel" value="1" <?= $pp === '1' ? 'checked' : '' ?>> Dengan Personel</label>
        <label class="choice"><input type="radio" name="pakai_personel" value="0" <?= $pp === '0' ? 'checked' : '' ?>> Sewa Alat Saja</label>
      </div>
    <?php endif; ?>

    <label for="lokasi_acara">Alamat / Lokasi Pertunjukan Lengkap</label>
    <textarea id="lokasi_acara" name="lokasi_acara" rows="3" placeholder="Nama gedung / jalan, kelurahan, kecamatan, kota"><?= e($lokasi_acara) ?></textarea><?= fe($err, 'lokasi_acara') ?>

    <label for="catatan">Catatan Tambahan <span class="mt">(opsional)</span></label>
    <textarea id="catatan" name="catatan" rows="2" placeholder="Permintaan lagu Betawi khusus, jadwal gladi resik, dll."><?= e($catatan) ?></textarea>
  </div>

  <div class="card sticky">
    <h2>Ringkasan Pesanan</h2>
    <?php if ($paketItem): ?>
      <div class="sum">
        <span><b><?= e($paketItem['nama_paket']) ?></b><br><small class="mt"><?= (int) $paketItem['durasi_jam'] ?> jam · <?= (int) $paketItem['jumlah_personel'] ?> personel</small></span>
        <span><?= e(rupiah($paketItem['harga'])) ?></span>
      </div>
    <?php endif; ?>
    <?php foreach ($alatItems as $it): ?>
      <div class="sum">
        <span><?= e($it['data']['nama_alat']) ?> × <?= (int) $it['jumlah'] ?></span>
        <span><?= e(rupiah($it['sub'])) ?></span>
      </div>
    <?php endforeach; ?>
    <div class="sum">
      <span>Biaya Transportasi</span>
      <span><?= $paketItem ? 'Termasuk Paket' : 'Ditetapkan Admin' ?></span>
    </div>
    <div class="sum t">
      <span>Total <?= $paketItem ? 'Pembayaran' : 'Sementara' ?></span>
      <span><?= e(rupiah($subtotal)) ?></span>
    </div>
    <p class="mt" style="font-size:12px">
      <?= $paketItem
          ? 'Setelah konfirmasi checkout, Anda langsung diarahkan ke halaman pembayaran.'
          : 'Untuk sewa alat tanpa paket, admin akan menghitung biaya transportasi sesuai jarak lokasi terlebih dahulu.' ?>
    </p>
    <button class="btn" type="submit" style="width:100%" data-track="purchase_submit">Konfirmasi & Buat Pesanan</button>
  </div>
</div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>