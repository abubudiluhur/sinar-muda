<?php
require __DIR__ . '/includes/bootstrap.php';
require_role('pelanggan');

$pdo = db();
$no = get_str('no');
$st = $pdo->prepare(
    'SELECT p.*, pl.nama AS nama_plg, pl.no_tlp AS tlp_plg, pk.nama_paket,
            b.no_pembayaran, b.status_verifikasi, b.bukti_bayar AS bukti_lama, b.gateway_order_id
       FROM pesanan p
       JOIN pelanggan pl ON pl.id_plg = p.id_plg
       LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
       LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
      WHERE p.no_pesanan = ? AND p.id_plg = ?'
);
$st->execute([$no, user()['id']]);
$p = $st->fetch();

if (!$p) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect('pesanan-saya.php');
}
if (!bisa_bayar($p, $p['status_verifikasi'])) {
    flash('error', 'Pesanan ini sudah dibayar atau belum siap untuk pembayaran.');
    redirect('pesanan-saya.php');
}

// Endpoint AJAX untuk meminta Snap Token Midtrans dari server-side
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') === 'midtrans_token') {
    header('Content-Type: application/json');
    if (!csrf_valid() || !midtrans_aktif()) {
        http_response_code(400);
        echo json_encode(['error' => 'Midtrans tidak aktif atau sesi tidak valid.']);
        exit;
    }
    $mCfg = config('midtrans');
    $apiUrl = $mCfg['is_production']
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    $orderId = $p['no_pesanan'] . '-' . time();
    $payload = [
        'transaction_details' => [
            'order_id'     => $orderId,
            'gross_amount' => (int) round((float) $p['total']),
        ],
        'customer_details' => [
            'first_name' => $p['nama_pemesan'] ?: $p['nama_plg'],
            'phone'      => $p['no_wa_pemesan'] ?: $p['tlp_plg'],
        ],
        'callbacks' => [
            'finish' => full_url('pesanan-saya.php?payment=pending'),
        ],
    ];

    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($mCfg['server_key'] . ':'),
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 20,
    ]);
    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string) $res, true);
    if ($httpCode >= 200 && $httpCode < 300 && !empty($data['token'])) {
        echo json_encode(['token' => $data['token'], 'order_id' => $orderId]);
    } else {
        http_response_code(502);
        echo json_encode(['error' => $data['error_messages'][0] ?? 'Gagal terhubung ke Midtrans. Gunakan upload bukti manual.']);
    }
    exit;
}

// Fallback Upload Bukti Pembayaran Manual
const MIME_BUKTI = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
$metodeList = ['Transfer Bank', 'QRIS', 'Tunai'];
$tgl_bayar = date('Y-m-d');
$metode = $metodeList[0];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') !== 'midtrans_token') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid.';
    } else {
        $tgl_bayar = post('tgl_bayar');
        $metode    = post('metode_bayar');
        $f = $_FILES['bukti'] ?? null;
        $ext = null;

        if (!valid_date($tgl_bayar) || $tgl_bayar > date('Y-m-d')) $err['tgl_bayar'] = 'Tanggal bayar tidak valid.';
        if (!in_array($metode, $metodeList, true)) $err['metode_bayar'] = 'Pilih metode pembayaran.';

        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) $err['bukti'] = 'Unggah bukti pembayaran (JPG, PNG, WEBP, atau PDF).';
        elseif ($f['error'] !== UPLOAD_ERR_OK) $err['bukti'] = 'Unggahan gagal.';
        elseif ($f['size'] > 2 * 1024 * 1024) $err['bukti'] = 'Ukuran file maksimal 2 MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = MIME_BUKTI[$mime] ?? null;
            if ($ext === null) $err['bukti'] = 'Format file harus JPG, PNG, WEBP, atau PDF.';
        }

        if (!$err) {
            $dir = __DIR__ . '/storage/bukti';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $nama = 'bukti_' . $p['no_pesanan'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
                $err['_'] = 'File gagal disimpan di server.';
            } else {
                try {
                    if ($p['no_pembayaran'] !== null) {
                        $pdo->prepare("UPDATE pembayaran SET tgl_bayar=?, metode_bayar=?, bukti_bayar=?, jum_bayar=?,
                                       status_verifikasi='Menunggu', tgl_verifikasi=NULL, id_admin=NULL WHERE no_pembayaran=?")
                            ->execute([$tgl_bayar, $metode, $nama, $p['total'], $p['no_pembayaran']]);
                        if ($p['bukti_lama'] && is_file($dir . '/' . basename($p['bukti_lama']))) {
                            @unlink($dir . '/' . basename($p['bukti_lama']));
                        }
                    } else {
                        $pdo->prepare('INSERT INTO pembayaran (no_pembayaran, jum_bayar, tgl_bayar, metode_bayar, bukti_bayar,
                                       status_verifikasi, tgl_verifikasi, no_pesanan, id_admin) VALUES (?,?,?,?,?,?,NULL,?,NULL)')
                            ->execute([next_id('pembayaran', 'no_pembayaran', 'BYR', 3), $p['total'], $tgl_bayar, $metode, $nama, 'Menunggu', $p['no_pesanan']]);
                    }
                    catat_log_pesanan($pdo, $p['no_pesanan'], $p['status_pesanan'], $p['status_pesanan'], 'Pelanggan mengunggah bukti pembayaran (' . $metode . ').', user()['nama']);
                    flash('ok', 'Bukti pembayaran dikirim. Menunggu verifikasi admin.');
                    redirect('pesanan-saya.php');
                } catch (PDOException $ex) {
                    @unlink($dir . '/' . $nama);
                    $err['_'] = 'Pembayaran gagal disimpan.';
                }
            }
        }
    }
}

$rekTujuan = sanggar('rekening') ?: (config('sanggar')['rekening'] ?? '-');
$qrisImg   = sanggar('qris') ?: (config('sanggar')['qris'] ?? 'assets/img/qris.jpeg');

$judul = 'Pembayaran ' . $p['no_pesanan'];
$aktif = 'pesanan-saya';
require __DIR__ . '/includes/header.php';
?>
<div class="two">
  <div class="card">
    <h1>Pembayaran <?= e($p['no_pesanan']) ?></h1>
    <p class="mt">Invoice: <b><?= e($p['no_invoice'] ?: $p['no_pesanan']) ?></b> · Total tagihan: <b><?= e(rupiah($p['total'])) ?></b></p>

    <?php if (midtrans_aktif()): ?>
      <div style="padding:16px;background:var(--sf);margin:16px 0;border-radius:4px">
        <h2 style="margin-bottom:6px">Pembayaran Otomatis (QRIS, Virtual Account, E-Wallet)</h2>
        <p class="mt" style="font-size:13px;margin-bottom:12px">Status pesanan terverifikasi otomatis setelah transaksi selesai.</p>
        <button type="button" class="btn" id="btn-midtrans">Bayar Online Sekarang</button>
      </div>
      <hr style="border:0;border-top:1px solid var(--ln);margin:24px 0">
    <?php endif; ?>

    <h2>Upload Bukti Transfer Manual</h2>

    <div id="info-rekening" style="padding:14px;background:var(--sf);border:1px solid var(--ln);border-radius:4px;margin:12px 0">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <div>
          <div class="mt" style="font-size:12px">Nomor Rekening Tujuan:</div>
          <div id="teks-rekening" style="font-size:16px;font-weight:600;margin-top:2px"><?= e($rekTujuan) ?></div>
        </div>
        <button type="button" class="btn s sm" onclick="salinRekening(this)">Salin No. Rek</button>
      </div>
    </div>

    <div id="info-qris" style="display:none;padding:16px;background:var(--sf);border:1px solid var(--ln);border-radius:4px;margin:12px 0;text-align:center">
      <div class="mt" style="font-size:12px;margin-bottom:8px">Scan Kode QRIS Berikut:</div>
      <img src="<?= e(url($qrisImg)) ?>" alt="QRIS Sanggar Sinar Muda" style="max-width:240px;width:100%;height:auto;border-radius:4px;border:1px solid var(--ln)">
      <div class="mt" style="font-size:12px;margin-top:8px">A.n. Sanggar Sinar Muda</div>
    </div>

    <?php if ($p['status_verifikasi'] === 'Ditolak'): ?>
      <div class="note">Pembayaran sebelumnya ditolak. Silakan unggah ulang bukti transfer yang valid.</div>
    <?php endif; ?>
    <?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate><?= csrf_field() ?>
      <div class="row">
        <div><label for="tgl_bayar">Tanggal Bayar</label>
          <input id="tgl_bayar" name="tgl_bayar" type="date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($tgl_bayar) ?>"><?= fe($err, 'tgl_bayar') ?></div>
        <div><label for="metode_bayar">Metode</label>
          <select id="metode_bayar" name="metode_bayar" onchange="toggleInfoBayar()">
            <?php foreach ($metodeList as $m): ?><option <?= $metode === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
          </select><?= fe($err, 'metode_bayar') ?></div>
      </div>
      <label for="bukti">File Bukti Transfer (JPG, PNG, WEBP, PDF maks 2MB)</label>
      <input id="bukti" name="bukti" type="file" accept="image/jpeg,image/png,image/webp,application/pdf"><?= fe($err, 'bukti') ?>
      <div class="actions">
        <button class="btn" type="submit">Kirim Bukti Pembayaran</button>
        <a class="btn s" href="<?= e(url('pesanan-saya.php')) ?>">Kembali</a>
      </div>
    </form>
  </div>

  <div class="card sticky">
    <h2>Rincian Tagihan</h2>
    <div class="sum"><span>No. Pesanan</span><span><?= e($p['no_pesanan']) ?></span></div>
    <div class="sum"><span>Tanggal Acara</span><span><?= e($p['tgl_acara']) ?></span></div>
    <div class="sum t"><span>Total Bayar</span><span><?= e(rupiah($p['total'])) ?></span></div>
  </div>
</div>

<script>
function toggleInfoBayar() {
  var m = document.getElementById('metode_bayar').value;
  var boxRek = document.getElementById('info-rekening');
  var boxQris = document.getElementById('info-qris');
  if (boxRek) boxRek.style.display = (m === 'Transfer Bank') ? 'block' : 'none';
  if (boxQris) boxQris.style.display = (m === 'QRIS') ? 'block' : 'none';
}
function salinRekening(btn) {
  var teks = document.getElementById('teks-rekening').textContent;
  var angkaOnly = teks.match(/\d{6,}/);
  var hasil = angkaOnly ? angkaOnly[0] : teks;
  navigator.clipboard.writeText(hasil).then(function() {
    var lama = btn.textContent;
    btn.textContent = 'Tersalin!';
    setTimeout(function() { btn.textContent = lama; }, 2000);
  });
}
toggleInfoBayar();
</script>

<?php if (midtrans_aktif()): $mCfg = config('midtrans'); ?>
<script src="<?= $mCfg['is_production'] ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' ?>"
        data-client-key="<?= e($mCfg['client_key']) ?>"></script>
<script>
document.getElementById('btn-midtrans').addEventListener('click', function () {
  var btn = this; btn.disabled = true; btn.textContent = 'Memproses...';
  var fd = new FormData();
  fd.append('csrf', <?= json_encode(csrf_token()) ?>);
  fd.append('aksi', 'midtrans_token');
  fetch(location.href, { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      if (!d.token) { alert(d.error || 'Gagal memulai pembayaran.'); btn.disabled = false; btn.textContent = 'Bayar Online Sekarang'; return; }
      window.snap.pay(d.token, {
        onSuccess: function () { location.href = <?= json_encode(url('pesanan-saya.php')) ?>; },
        onPending: function () { location.href = <?= json_encode(url('pesanan-saya.php')) ?>; },
        onError: function () { alert('Pembayaran gagal diproses.'); btn.disabled = false; btn.textContent = 'Bayar Online Sekarang'; },
        onClose: function () { btn.disabled = false; btn.textContent = 'Bayar Online Sekarang'; }
      });
    })
    .catch(() => { alert('Koneksi gagal.'); btn.disabled = false; btn.textContent = 'Bayar Online Sekarang'; });
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>