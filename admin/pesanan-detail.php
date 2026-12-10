<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$no = get_str('no');

function muat_pesanan(PDO $pdo, string $no)
{
    $st = $pdo->prepare(
        'SELECT p.*, pl.nama AS pelanggan, pl.no_tlp, pl.alamat, pk.nama_paket, pk.harga AS harga_paket,
                b.no_pembayaran, b.status_verifikasi, b.jum_bayar
           FROM pesanan p JOIN pelanggan pl ON pl.id_plg = p.id_plg
           LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
           LEFT JOIN pembayaran b ON b.no_pesanan = p.no_pesanan
          WHERE p.no_pesanan = ?'
    );
    $st->execute([$no]);
    return $st->fetch();
}

$p = muat_pesanan($pdo, $no);
if (!$p) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect('admin/pesanan.php');
}

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $err['_'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (post('aksi') === 'hapus') {
        if ($p['no_pembayaran'] !== null) {
            $err['_'] = 'Pesanan yang sudah punya pembayaran tidak dapat dihapus. Ubah statusnya menjadi Dibatalkan.';
        } else {
            $pdo->beginTransaction();
            kelola_stok_pesanan($pdo, $no, 'kembalikan');
            $pdo->prepare('DELETE FROM pesanan WHERE no_pesanan = ?')->execute([$no]);
            $pdo->commit();
            flash('ok', 'Pesanan ' . $no . ' dihapus.');
            redirect('admin/pesanan.php');
        }
    } else {
        $status   = post('status');
        $biaya    = post('biaya');
        $diskon   = post('diskon');
        $personel = post('id_personel');
        $catatanLog = post('catatan_log');

        if (!in_array($status, STATUS_PESANAN, true)) { $err['status'] = 'Pilih status yang tersedia.'; }

        $biayaBaru = (float) $p['biaya_transportasi'];
        if ($p['kd_paket'] === null) {
            if ($biaya === '') { $biaya = '0'; }
            if (!is_numeric($biaya) || (float) $biaya < 0 || (float) $biaya > 9999999999.99) {
                $err['biaya'] = 'Biaya transportasi harus angka 0 atau lebih.';
            } else {
                $biayaBaru = round((float) $biaya, 2);
            }
        }

        $diskonBaru = (float) ($p['diskon'] ?? 0);
        if ($diskon !== '') {
            if (!is_numeric($diskon) || (float) $diskon < 0) {
                $err['diskon'] = 'Diskon harus angka 0 atau lebih.';
            } else {
                $diskonBaru = round((float) $diskon, 2);
            }
        }

        $idPersonel = null;
        if ($p['pakai_personel'] && $personel !== '') {
            $c = $pdo->prepare('SELECT status_aktif FROM personel WHERE id_personel = ?');
            $c->execute([$personel]);
            $sa = $c->fetchColumn();
            if ($sa === false) { $err['id_personel'] = 'Personel tidak ditemukan.'; }
            elseif ($sa !== 'Aktif' && $personel !== $p['id_personel']) { $err['id_personel'] = 'Personel ini tidak aktif.'; }
            else { $idPersonel = $personel; }
        }

        if (!$err) {
            $pdo->beginTransaction();
            try {
                $statusLama = $p['status_pesanan'];
                $pdo->prepare('UPDATE pesanan SET status_pesanan = ?, id_personel = ?, biaya_transportasi = ?, diskon = ? WHERE no_pesanan = ?')
                    ->execute([$status, $idPersonel, $biayaBaru, $diskonBaru, $no]);
                $pdo->prepare('UPDATE pesanan SET total = ? WHERE no_pesanan = ?')
                    ->execute([hitung_total($pdo, $no), $no]);

                // Manajemen siklus stok otomatis berdasarkan perubahan status
                if ($status === 'Dikonfirmasi') {
                    kelola_stok_pesanan($pdo, $no, 'kurangi');
                } elseif (in_array($status, ['Selesai', 'Dibatalkan'], true)) {
                    kelola_stok_pesanan($pdo, $no, 'kembalikan');
                }

                // Catat audit trail & notifikasi pelanggan jika ada perubahan
                if ($statusLama !== $status || $catatanLog !== '') {
                    $ket = $catatanLog !== ''
                        ? $catatanLog
                        : "Status pesanan diperbarui dari {$statusLama} menjadi {$status}.";
                    catat_log_pesanan($pdo, $no, $statusLama, $status, $ket, user()['nama']);
                }

                // Peringatan bentrok jadwal personel
                if ($idPersonel !== null && $status !== 'Dibatalkan') {
                    $k = $pdo->prepare("SELECT no_pesanan FROM pesanan WHERE id_personel = ? AND tgl_acara = ? AND no_pesanan <> ? AND status_pesanan <> 'Dibatalkan'");
                    $k->execute([$idPersonel, $p['tgl_acara'], $no]);
                    $bentrok = $k->fetchAll(PDO::FETCH_COLUMN);
                    if ($bentrok) {
                        flash('error', 'Peringatan: personel ini juga bertugas pada ' . implode(', ', $bentrok) . ' di tanggal yang sama.');
                    }
                }

                $pdo->commit();
                flash('ok', 'Pesanan ' . $no . ' berhasil disimpan.');
                redirect('admin/pesanan-detail.php?no=' . urlencode($no));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $err['_'] = 'Gagal menyimpan perubahan pesanan.';
            }
        }
        $p['status_pesanan'] = in_array($status, STATUS_PESANAN, true) ? $status : $p['status_pesanan'];
    }
}

$st = $pdo->prepare('SELECT d.jumlah, d.harga_sewa, a.nama_alat FROM detail_pesanan d JOIN alat_musik a ON a.kd_alat = d.kd_alat WHERE d.no_pesanan = ? ORDER BY a.nama_alat');
$st->execute([$no]);
$items = $st->fetchAll();

$logs = $pdo->prepare('SELECT * FROM pesanan_log WHERE no_pesanan = ? ORDER BY created_at DESC');
$logs->execute([$no]);
$logList = $logs->fetchAll();

$personelList = $pdo->query("SELECT id_personel, nama, peran_instrumen, status_aktif FROM personel WHERE status_aktif = 'Aktif' OR id_personel = " . $pdo->quote((string) $p['id_personel']) . ' ORDER BY nama')->fetchAll();

$judul = 'Pesanan ' . $no;
$aktif = 'admin';
$sub_aktif = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="head">
  <h1><?= e($no) ?> <?= status_badge($p['status_pesanan']) ?></h1>
  <div class="actions" style="margin-top:0">
    <a class="btn s sm" href="<?= e(url('invoice.php?no=' . urlencode($no))) ?>">Cetak Invoice</a>
    <a class="lnk" href="<?= e(url('admin/pesanan.php')) ?>">Kembali ke daftar</a>
  </div>
</div>
<?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>

<div class="two" style="margin-top:16px">
  <div>
    <div class="card" style="margin-bottom:20px">
      <h2>Data Pesanan</h2>
      <dl class="dl">
        <dt>Pelanggan</dt><dd><?= e($p['nama_pemesan'] ?: $p['pelanggan']) ?><br><span class="mt"><?= e($p['no_wa_pemesan'] ?: $p['no_tlp'] ?: '-') ?> · <?= e($p['alamat'] ?: '-') ?></span></dd>
        <dt>Tanggal pesan</dt><dd><?= e($p['tgl_pesanan']) ?></dd>
        <dt>Acara</dt><dd><?= e($p['jenis_acara'] ?: '-') ?> · <?= e($p['tgl_acara']) ?> <?= e(substr($p['jam_acara'], 0, 5)) ?></dd>
        <dt>Lokasi</dt><dd><?= e($p['lokasi_acara'] ?: '-') ?></dd>
        <?php if (!empty($p['catatan'])): ?><dt>Catatan</dt><dd><?= e($p['catatan']) ?></dd><?php endif; ?>
        <dt>Personel</dt><dd><?= $p['pakai_personel'] ? 'Dengan personel' : 'Tanpa personel' ?></dd>
        <dt>Pesanan</dt><dd><?= $p['kd_paket'] !== null ? e($p['nama_paket']) . ' (' . e(rupiah($p['harga_paket'])) . ')' : 'Sewa alat terpisah' ?></dd>
        <dt>Status Stok Alat</dt><dd><?= !empty($p['stok_dikurangi']) ? '<span class="badge b-Dikonfirmasi">Stok Terkunci / Keluar</span>' : '<span class="mt">Belum dikurangi</span>' ?></dd>
      </dl>
      <?php if ($items): ?>
        <div class="tbl"><table>
          <tr><th>Alat</th><th>Jumlah</th><th>Harga sewa</th><th>Subtotal</th></tr>
          <?php foreach ($items as $i): ?>
            <tr><td><?= e($i['nama_alat']) ?></td><td><?= (int) $i['jumlah'] ?></td><td><?= e(rupiah($i['harga_sewa'])) ?></td><td><?= e(rupiah($i['jumlah'] * $i['harga_sewa'])) ?></td></tr>
          <?php endforeach; ?>
        </table></div>
      <?php endif; ?>
      <div class="sum"><span>Biaya transportasi</span><span><?= $p['kd_paket'] !== null ? 'Termasuk paket' : e(rupiah($p['biaya_transportasi'])) ?></span></div>
      <?php if ((float) ($p['diskon'] ?? 0) > 0): ?>
        <div class="sum"><span>Diskon</span><span>- <?= e(rupiah($p['diskon'])) ?></span></div>
      <?php endif; ?>
      <div class="sum t"><span>Total</span><span><?= e(rupiah($p['total'])) ?></span></div>
      <div class="sum"><span>Pembayaran</span>
        <span><?php if ($p['no_pembayaran']): ?><?= status_badge($p['status_verifikasi']) ?> · <a class="lnk" href="<?= e(url('admin/pembayaran-detail.php?no=' . urlencode($p['no_pembayaran']))) ?>"><?= e($p['no_pembayaran']) ?></a><?php else: ?><span class="mt">Belum ada</span> · <a class="lnk" href="<?= e(url('admin/pembayaran-baru.php?no=' . urlencode($no))) ?>">Catat manual</a><?php endif; ?></span></div>
    </div>

    <?php if ($logList): ?>
    <div class="card">
      <h2>Riwayat Aktivitas & Status</h2>
      <?php foreach ($logList as $lg): ?>
        <div class="sum" style="font-size:13px">
          <span><b><?= e($lg['status_baru']) ?></b> — <?= e($lg['keterangan']) ?><br><small class="mt">Oleh: <?= e($lg['aktor']) ?></small></span>
          <span class="mt"><?= e($lg['created_at']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="card sticky">
    <h2>Kelola Pesanan</h2>
    <form method="post" novalidate><?= csrf_field() ?>
      <?php if ($p['kd_paket'] === null): ?>
        <label for="biaya">Biaya transportasi (Rp)</label>
        <input id="biaya" name="biaya" type="number" min="0" step="1" value="<?= e(isset($_POST['biaya']) ? post('biaya') : (float) $p['biaya_transportasi']) ?>"><?= fe($err, 'biaya') ?>
      <?php endif; ?>
      <label for="diskon">Diskon (Rp) <span class="mt">(opsional)</span></label>
      <input id="diskon" name="diskon" type="number" min="0" step="1" value="<?= e(isset($_POST['diskon']) ? post('diskon') : (float) ($p['diskon'] ?? 0)) ?>"><?= fe($err, 'diskon') ?>

      <?php if ($p['pakai_personel']): ?>
        <label for="id_personel">Tugaskan Personel</label>
        <select id="id_personel" name="id_personel">
          <option value="">Belum ditugaskan</option>
          <?php foreach ($personelList as $r): ?>
            <option value="<?= e($r['id_personel']) ?>" <?= $p['id_personel'] === $r['id_personel'] ? 'selected' : '' ?>><?= e($r['nama']) ?> – <?= e($r['peran_instrumen']) ?><?= $r['status_aktif'] !== 'Aktif' ? ' (tidak aktif)' : '' ?></option>
          <?php endforeach; ?>
        </select><?= fe($err, 'id_personel') ?>
      <?php else: ?>
        <p class="mt">Pelanggan memilih sewa tanpa personel.</p>
      <?php endif; ?>

      <label for="status">Status Pesanan</label>
      <select id="status" name="status">
        <?php foreach (STATUS_PESANAN as $s): ?><option <?= $p['status_pesanan'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select><?= fe($err, 'status') ?>
      <p class="mt" style="font-size:12px">Dikonfirmasi = stok alat dikunci. Selesai/Dibatalkan = stok alat dikembalikan otomatis.</p>

      <label for="catatan_log">Pesan Notifikasi ke Pelanggan <span class="mt">(opsional)</span></label>
      <input id="catatan_log" name="catatan_log" placeholder="Contoh: Tim siap hadir 1 jam sebelum acara.">

      <p><button class="btn" style="width:100%">Simpan Perubahan</button></p>
    </form>
    <?php if ($p['no_pembayaran'] === null): ?>
      <form method="post" onsubmit="return confirm('Hapus pesanan <?= e($no) ?>? Tindakan ini tidak bisa dibatalkan.')"><?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus">
        <button class="btn d sm">Hapus pesanan</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>