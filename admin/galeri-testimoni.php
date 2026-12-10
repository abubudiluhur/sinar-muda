<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
const MIME_GALERI = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $act = post('act');
    if ($act === 'tambah_galeri') {
        $judulFoto = post('judul');
        $kat = post('kategori') ?: 'Pertunjukan';
        $ket = post('keterangan');
        $f = $_FILES['foto'] ?? null;
        if ($judulFoto !== '' && $f && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 3 * 1024 * 1024) {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $ext = MIME_GALERI[$mime] ?? null;
            if ($ext) {
                $dir = __DIR__ . '/../assets/img/galeri';
                if (!is_dir($dir)) mkdir($dir, 0775, true);
                $namaFile = 'gal_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($f['tmp_name'], $dir . '/' . $namaFile)) {
                    $pdo->prepare('INSERT INTO galeri (judul, kategori, gambar, keterangan) VALUES (?,?,?,?)')
                        ->execute([$judulFoto, $kat, 'assets/img/galeri/' . $namaFile, $ket ?: null]);
                    flash('ok', 'Foto dokumentasi ditambahkan.');
                }
            } else {
                flash('error', 'Format foto harus JPG, PNG, atau WEBP.');
            }
        } else {
            flash('error', 'Judul foto wajib diisi dan ukuran file maksimal 3 MB.');
        }
        redirect('admin/galeri-testimoni.php');
    } elseif ($act === 'hapus_galeri') {
        $id = (int) post('id');
        $st = $pdo->prepare('SELECT gambar FROM galeri WHERE id_galeri = ?');
        $st->execute([$id]);
        if ($g = $st->fetchColumn()) {
            $full = __DIR__ . '/../' . $g;
            if (is_file($full)) @unlink($full);
            $pdo->prepare('DELETE FROM galeri WHERE id_galeri = ?')->execute([$id]);
            flash('ok', 'Foto dokumentasi dihapus.');
        }
        redirect('admin/galeri-testimoni.php');
    } elseif ($act === 'tambah_testimoni') {
        $namaKlien = post('nama_klien');
        $jenisAcara = post('jenis_acara');
        $isi = post('isi');
        if ($namaKlien !== '' && $isi !== '') {
            $pdo->prepare('INSERT INTO testimoni (nama_klien, jenis_acara, isi) VALUES (?,?,?)')
                ->execute([$namaKlien, $jenisAcara ?: 'Acara Adat', $isi]);
            flash('ok', 'Testimoni pelanggan ditambahkan.');
        }
        redirect('admin/galeri-testimoni.php');
    } elseif ($act === 'hapus_testimoni') {
        $pdo->prepare('DELETE FROM testimoni WHERE id_testimoni = ?')->execute([(int) post('id')]);
        flash('ok', 'Testimoni dihapus.');
        redirect('admin/galeri-testimoni.php');
    }
}

$galeriList = $pdo->query('SELECT * FROM galeri ORDER BY urutan ASC, id_galeri DESC')->fetchAll();
$testiList  = $pdo->query('SELECT * FROM testimoni ORDER BY id_testimoni DESC')->fetchAll();

$judul = 'Galeri & Testimoni';
$aktif = 'admin';
$sub_aktif = 'galeri';
require __DIR__ . '/../includes/header.php';
?>
<h1>Galeri Dokumentasi & Testimoni</h1>
<div class="two" style="margin-top:20px">
  <div class="card">
    <h2>Tambah Dokumentasi Pertunjukan</h2>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
      <input type="hidden" name="act" value="tambah_galeri">
      <label>Judul Foto</label><input name="judul" required placeholder="Pertunjukan Gambang Kromong Pernikahan">
      <label>Kategori</label><input name="kategori" value="Pertunjukan">
      <label>File Foto (JPG/PNG/WEBP, maks 3 MB)</label><input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
      <label>Keterangan Singkat <span class="mt">(opsional)</span></label><input name="keterangan">
      <p><button class="btn">Unggah Foto</button></p>
    </form>
    <hr style="border:0;border-top:1px solid var(--ln);margin:20px 0">
    <?php foreach ($galeriList as $g): ?>
      <div class="sum">
        <span><b><?= e($g['judul']) ?></b><br><small class="mt"><?= e($g['kategori']) ?></small></span>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus_galeri"><input type="hidden" name="id" value="<?= (int) $g['id_galeri'] ?>"><button class="lk" style="color:var(--er)">Hapus</button></form>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h2>Tambah Testimoni Klien</h2>
    <form method="post"><?= csrf_field() ?>
      <input type="hidden" name="act" value="tambah_testimoni">
      <label>Nama Pelanggan</label><input name="nama_klien" required>
      <label>Jenis Acara</label><input name="jenis_acara" placeholder="Pernikahan / Khitanan / Syukuran">
      <label>Isi Testimoni</label><textarea name="isi" rows="3" required></textarea>
      <p><button class="btn">Simpan Testimoni</button></p>
    </form>
    <hr style="border:0;border-top:1px solid var(--ln);margin:20px 0">
    <?php foreach ($testiList as $t): ?>
      <div class="sum">
        <span><b><?= e($t['nama_klien']) ?></b> (<?= e($t['jenis_acara']) ?>)<br><small class="mt"><?= e($t['isi']) ?></small></span>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="hapus_testimoni"><input type="hidden" name="id" value="<?= (int) $t['id_testimoni'] ?>"><button class="lk" style="color:var(--er)">Hapus</button></form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>