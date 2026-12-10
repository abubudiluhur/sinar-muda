<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$bulan = get_str('bulan');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $bulan = date('Y-m');
}

$st = $pdo->prepare(
    "SELECT p.*, pl.nama AS pelanggan, pk.nama_paket, pr.nama AS personel
       FROM pesanan p
       JOIN pelanggan pl ON pl.id_plg = p.id_plg
       LEFT JOIN paket pk ON pk.kd_paket = p.kd_paket
       LEFT JOIN personel pr ON pr.id_personel = p.id_personel
      WHERE DATE_FORMAT(p.tgl_acara, '%Y-%m') = ?
        AND p.status_pesanan <> 'Dibatalkan'
      ORDER BY p.tgl_acara ASC, p.jam_acara ASC"
);
$st->execute([$bulan]);
$jadwalList = $st->fetchAll();

$bookedDates = [];
foreach ($jadwalList as $j) {
    $bookedDates[$j['tgl_acara']][] = $j;
}

$alatStok = $pdo->query('SELECT * FROM alat_musik ORDER BY nama_alat')->fetchAll();

$awal = new DateTime($bulan . '-01');
$hariDalamBulan = (int) $awal->format('t');
$hariPertama = (int) $awal->format('N'); // 1 (Senin) .. 7 (Minggu)
$prevBulan = (clone $awal)->modify('-1 month')->format('Y-m');
$nextBulan = (clone $awal)->modify('+1 month')->format('Y-m');

$judul = 'Kalender Jadwal & Stok';
$aktif = 'admin';
$sub_aktif = 'jadwal';
require __DIR__ . '/../includes/header.php';
?>
<div class="head">
  <h1>Kalender Jadwal & Ketersediaan Stok</h1>
  <div class="actions" style="margin-top:0">
    <a class="btn s sm" href="?bulan=<?= e($prevBulan) ?>">← Sebelumnya</a>
    <span style="padding:8px 12px;font-weight:600"><?= e($awal->format('F Y')) ?></span>
    <a class="btn s sm" href="?bulan=<?= e($nextBulan) ?>">Berikutnya →</a>
  </div>
</div>

<div class="card" style="margin:16px 0 24px">
  <h2>Kalender Booking (<?= e($bulan) ?>)</h2>
  <div class="tbl">
    <table>
      <tr><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th></tr>
      <tr>
      <?php
      for ($k = 1; $k < $hariPertama; $k++) echo '<td></td>';
      for ($tgl = 1; $tgl <= $hariDalamBulan; $tgl++) {
          $iso = $bulan . '-' . str_pad((string) $tgl, 2, '0', STR_PAD_LEFT);
          $ada = $bookedDates[$iso] ?? [];
          echo '<td style="vertical-align:top;min-width:115px;white-space:normal;' . ($ada ? 'background:var(--sf)' : '') . '">';
          echo '<b>' . $tgl . '</b>';
          foreach ($ada as $ev) {
              echo '<div style="margin-top:4px;font-size:11px;padding:3px 6px;background:var(--pr);color:#fff;border-radius:2px">'
                 . '<a href="' . e(url('admin/pesanan-detail.php?no=' . urlencode($ev['no_pesanan']))) . '" style="color:#fff;text-decoration:none">'
                 . e(substr($ev['jam_acara'], 0, 5)) . ' ' . e($ev['no_pesanan']) . '</a></div>';
          }
          echo '</td>';
          if ((($tgl + $hariPertama - 1) % 7) === 0 && $tgl < $hariDalamBulan) echo '</tr><tr>';
      }
      ?>
      </tr>
    </table>
  </div>
</div>

<div class="two">
  <div class="card">
    <h2>Daftar Jadwal Terbooking (<?= count($jadwalList) ?>)</h2>
    <?php if (!$jadwalList): ?>
      <p class="mt">Semua tanggal pada bulan ini masih tersedia.</p>
    <?php else: ?>
      <?php foreach ($jadwalList as $j): ?>
        <div class="sum">
          <span>
            <b><?= e($j['tgl_acara']) ?></b> (<?= e(substr($j['jam_acara'], 0, 5)) ?>) · <?= e($j['no_pesanan']) ?><br>
            <small class="mt"><?= e($j['pelanggan']) ?> · <?= e($j['nama_paket'] ?: 'Alat Terpisah') ?> · Personel: <?= e($j['personel'] ?: 'Belum ditugaskan') ?></small>
          </span>
          <a class="lnk" href="<?= e(url('admin/pesanan-detail.php?no=' . urlencode($j['no_pesanan']))) ?>">Kelola</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Ketersediaan Stok Alat Musik</h2>
    <div class="tbl">
      <table>
        <tr><th>Kode</th><th>Nama Alat</th><th>Stok</th><th>Kondisi</th></tr>
        <?php foreach ($alatStok as $a): ?>
        <tr>
          <td><?= e($a['kd_alat']) ?></td>
          <td><?= e($a['nama_alat']) ?></td>
          <td><b><?= (int) $a['jumlah_stok'] ?></b></td>
          <td><?= e($a['kondisi']) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>