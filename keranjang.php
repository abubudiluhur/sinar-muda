<?php
require __DIR__ . '/includes/bootstrap.php';
$pdo = db();

// Sinkronisasi session cart ke database saat pelanggan sudah login
if (is_pelanggan() && !empty($_SESSION['cart'])) {
    $ins = $pdo->prepare('INSERT INTO keranjang (id_plg, tipe_item, kode_item, jumlah) VALUES (?,?,?,?)
                          ON DUPLICATE KEY UPDATE jumlah = jumlah + VALUES(jumlah)');
    foreach ($_SESSION['cart'] as $key => $qty) {
        [$t, $k] = explode(':', $key, 2);
        $ins->execute([user()['id'], $t, $k, max(1, (int) $qty)]);
    }
    unset($_SESSION['cart']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi formulir tidak valid.');
        redirect('keranjang.php');
    }
    $aksi = post('aksi');
    $tipe = post('tipe') === 'alat' ? 'alat' : 'paket';
    $kode = post('kode');
    $jumlah = max(1, (int) post('jumlah'));

    if ($aksi === 'tambah') {
        if ($tipe === 'paket') {
            $st = $pdo->prepare('SELECT kd_paket FROM paket WHERE kd_paket = ?');
            $st->execute([$kode]);
            if ($st->fetchColumn()) {
                if (is_pelanggan()) {
                    // Hanya 1 paket aktif dalam satu pesanan
                    $pdo->prepare("DELETE FROM keranjang WHERE id_plg = ? AND tipe_item = 'paket'")->execute([user()['id']]);
                    $pdo->prepare('INSERT INTO keranjang (id_plg, tipe_item, kode_item, jumlah) VALUES (?,?,?,1)')
                        ->execute([user()['id'], 'paket', $kode]);
                } else {
                    foreach (array_keys($_SESSION['cart'] ?? []) as $ck) {
                        if (str_starts_with($ck, 'paket:')) unset($_SESSION['cart'][$ck]);
                    }
                    $_SESSION['cart']['paket:' . $kode] = 1;
                }
                flash('ok', 'Paket ditambahkan ke keranjang.');
            }
        } else {
            $st = $pdo->prepare('SELECT jumlah_stok FROM alat_musik WHERE kd_alat = ?');
            $st->execute([$kode]);
            $stok = (int) $st->fetchColumn();
            if ($stok > 0) {
                $qtySimpan = min($stok, $jumlah);
                if (is_pelanggan()) {
                    $cur = $pdo->prepare('SELECT jumlah FROM keranjang WHERE id_plg=? AND tipe_item="alat" AND kode_item=?');
                    $cur->execute([user()['id'], $kode]);
                    $baru = min($stok, (int) $cur->fetchColumn() + $qtySimpan);
                    $pdo->prepare('INSERT INTO keranjang (id_plg, tipe_item, kode_item, jumlah) VALUES (?,?,?,?)
                                   ON DUPLICATE KEY UPDATE jumlah = ?')
                        ->execute([user()['id'], 'alat', $kode, $baru, $baru]);
                } else {
                    $cur = (int) ($_SESSION['cart']['alat:' . $kode] ?? 0);
                    $_SESSION['cart']['alat:' . $kode] = min($stok, $cur + $qtySimpan);
                }
                flash('ok', 'Alat musik ditambahkan ke keranjang.');
            } else {
                flash('error', 'Stok alat musik habis.');
            }
        }
        redirect('keranjang.php');
    } elseif ($aksi === 'ubah') {
        $qBaru = (int) post('jumlah');
        if ($tipe === 'paket') $qBaru = $qBaru > 0 ? 1 : 0;
        else {
            $st = $pdo->prepare('SELECT jumlah_stok FROM alat_musik WHERE kd_alat = ?');
            $st->execute([$kode]);
            $qBaru = min((int) $st->fetchColumn(), max(0, $qBaru));
        }
        if (is_pelanggan()) {
            if ($qBaru <= 0) {
                $pdo->prepare('DELETE FROM keranjang WHERE id_plg=? AND tipe_item=? AND kode_item=?')->execute([user()['id'], $tipe, $kode]);
            } else {
                $pdo->prepare('UPDATE keranjang SET jumlah=? WHERE id_plg=? AND tipe_item=? AND kode_item=?')->execute([$qBaru, user()['id'], $tipe, $kode]);
            }
        } else {
            if ($qBaru <= 0) unset($_SESSION['cart'][$tipe . ':' . $kode]);
            else $_SESSION['cart'][$tipe . ':' . $kode] = $qBaru;
        }
        flash('ok', 'Keranjang diperbarui.');
        redirect('keranjang.php');
    } elseif ($aksi === 'hapus') {
        if (is_pelanggan()) {
            $pdo->prepare('DELETE FROM keranjang WHERE id_plg=? AND tipe_item=? AND kode_item=?')->execute([user()['id'], $tipe, $kode]);
        } else {
            unset($_SESSION['cart'][$tipe . ':' . $kode]);
        }
        flash('ok', 'Item dihapus dari keranjang.');
        redirect('keranjang.php');
    }
}

// Muat isi keranjang dari database/session + validasi harga asli dari DB
$rawItems = [];
if (is_pelanggan()) {
    $st = $pdo->prepare('SELECT tipe_item, kode_item, jumlah FROM keranjang WHERE id_plg = ? ORDER BY id_keranjang');
    $st->execute([user()['id']]);
    $rawItems = $st->fetchAll();
} else {
    foreach ($_SESSION['cart'] ?? [] as $k => $q) {
        [$t, $c] = explode(':', $k, 2);
        $rawItems[] = ['tipe_item' => $t, 'kode_item' => $c, 'jumlah' => (int) $q];
    }
}

$items = [];
$subtotal = 0.0;
$adaPaket = false;
foreach ($rawItems as $r) {
    if ($r['tipe_item'] === 'paket') {
        $st = $pdo->prepare('SELECT kd_paket AS kode, nama_paket AS nama, harga, 1 AS stok FROM paket WHERE kd_paket = ?');
        $st->execute([$r['kode_item']]);
        if ($d = $st->fetch()) {
            $d['tipe'] = 'paket';
            $d['jumlah'] = 1;
            $d['sub'] = (float) $d['harga'];
            $subtotal += $d['sub'];
            $adaPaket = true;
            $items[] = $d;
        }
    } else {
        $st = $pdo->prepare('SELECT kd_alat AS kode, nama_alat AS nama, harga_sewa AS harga, jumlah_stok AS stok FROM alat_musik WHERE kd_alat = ?');
        $st->execute([$r['kode_item']]);
        if ($d = $st->fetch()) {
            $qty = min((int) $d['stok'], max(1, (int) $r['jumlah']));
            $d['tipe'] = 'alat';
            $d['jumlah'] = $qty;
            $d['sub'] = $qty * (float) $d['harga'];
            $subtotal += $d['sub'];
            $items[] = $d;
        }
    }
}

$judul = 'Keranjang Pemesanan';
$aktif = 'keranjang';
require __DIR__ . '/includes/header.php';
?>
<h1>Keranjang Pemesanan</h1>
<p class="mt" style="margin-bottom:24px">Periksa kembali pilihan paket atau alat musik sebelum melanjutkan ke checkout.</p>

<?php if (!$items): ?>
  <div class="card empty">
    <p>Keranjang pemesanan Anda masih kosong.</p>
    <div class="actions" style="justify-content:center">
      <a class="btn" href="<?= e(url('paket.php')) ?>">Pilih Paket</a>
      <a class="btn s" href="<?= e(url('alat.php')) ?>">Sewa Alat Musik</a>
    </div>
  </div>
<?php else: ?>
<div class="two">
  <div class="card">
    <div class="tbl">
      <table>
        <tr><th>Layanan / Alat</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr>
        <?php foreach ($items as $it): ?>
        <tr>
          <td>
            <b><?= e($it['nama']) ?></b><br>
            <small class="mt"><?= $it['tipe'] === 'paket' ? 'Paket Pertunjukan' : 'Alat Musik (Stok: ' . (int) $it['stok'] . ')' ?></small>
          </td>
          <td><?= e(rupiah($it['harga'])) ?></td>
          <td>
            <?php if ($it['tipe'] === 'paket'): ?>
              1
            <?php else: ?>
              <form method="post" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="ubah">
                <input type="hidden" name="tipe" value="alat">
                <input type="hidden" name="kode" value="<?= e($it['kode']) ?>">
                <input type="number" name="jumlah" min="1" max="<?= (int) $it['stok'] ?>" value="<?= (int) $it['jumlah'] ?>" onchange="this.form.submit()" style="width:68px;padding:6px">
              </form>
            <?php endif; ?>
          </td>
          <td><b><?= e(rupiah($it['sub'])) ?></b></td>
          <td>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="tipe" value="<?= e($it['tipe']) ?>">
              <input type="hidden" name="kode" value="<?= e($it['kode']) ?>">
              <button class="lk" type="submit" style="color:var(--er)">Hapus</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

  <div class="card sticky">
    <h2>Ringkasan Keranjang</h2>
    <div class="sum"><span>Subtotal</span><span><?= e(rupiah($subtotal)) ?></span></div>
    <div class="sum"><span>Transportasi</span><span><?= $adaPaket ? 'Termasuk Paket' : 'Dihitung admin' ?></span></div>
    <div class="sum t"><span>Estimasi Total</span><span><?= e(rupiah($subtotal)) ?></span></div>
    <p class="mt" style="font-size:12px">Harga divalidasi langsung dari database server.</p>
    <a class="btn" href="<?= e(url('checkout.php')) ?>" style="width:100%;text-align:center" data-track="begin_checkout">Lanjut ke Checkout</a>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>