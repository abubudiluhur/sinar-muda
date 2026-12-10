<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$pdo = db();
$aksi = get_str('a');
$id = (int) get_str('id');

$edit = null;
if ($aksi === 'ubah' && $id > 0) {
    $st = $pdo->prepare('SELECT * FROM artikel WHERE id_artikel = ?');
    $st->execute([$id]);
    $edit = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    if (post('act') === 'hapus') {
        $hid = (int) post('id');
        $gSt = $pdo->prepare('SELECT gambar FROM artikel WHERE id_artikel = ?');
        $gSt->execute([$hid]);
        $gPath = $gSt->fetchColumn();
        if ($gPath && is_file(__DIR__ . '/../' . $gPath)) {
            @unlink(__DIR__ . '/../' . $gPath);
        }
        $pdo->prepare('DELETE FROM artikel WHERE id_artikel = ?')->execute([$hid]);
        flash('ok', 'Artikel dihapus.');
        redirect('admin/artikel.php');
    }

    $judulArt = post('judul');
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', post('slug') ?: $judulArt), '-'));
    $meta = post('meta_description');
    $kat = post('kategori') ?: 'Budaya Betawi';
    $ringkas = post('ringkasan');
    $konten = trim((string) ($_POST['konten'] ?? ''));
    $status = post('status') === 'Draf' ? 'Draf' : 'Terbit';
    $gambarPath = $edit['gambar'] ?? null;

    $file = $_FILES['gambar'] ?? null;
    if ($file && $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 3 * 1024 * 1024) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (isset($extMap[$mime])) {
            $dir = __DIR__ . '/../assets/img/artikel';
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $namaFile = 'art_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
            if (move_uploaded_file($file['tmp_name'], $dir . '/' . $namaFile)) {
                if ($gambarPath && is_file(__DIR__ . '/../' . $gambarPath)) {
                    @unlink(__DIR__ . '/../' . $gambarPath);
                }
                $gambarPath = 'assets/img/artikel/' . $namaFile;
            }
        }
    }

    if ($judulArt !== '' && $konten !== '') {
        if ($id > 0) {
            $pdo->prepare('UPDATE artikel SET judul=?, slug=?, meta_description=?, kategori=?, gambar=?, ringkasan=?, konten=?, status=? WHERE id_artikel=?')
                ->execute([$judulArt, $slug, $meta, $kat, $gambarPath, $ringkas, $konten, $status, $id]);
            flash('ok', 'Artikel diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO artikel (judul, slug, meta_description, kategori, gambar, ringkasan, konten, status) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$judulArt, $slug, $meta, $kat, $gambarPath, $ringkas, $konten, $status]);
            flash('ok', 'Artikel SEO baru diterbitkan.');
        }
        redirect('admin/artikel.php');
    }
}

$list = $pdo->query('SELECT * FROM artikel ORDER BY created_at DESC')->fetchAll();
$judul = 'Kelola Artikel SEO';
$aktif = 'admin';
$sub_aktif = 'artikel';
require __DIR__ . '/../includes/header.php';
?>
<div class="head">
  <h1>Blog & Konten SEO</h1>
  <a class="btn sm" href="?a=baru">+ Tulis Artikel</a>
</div>

<?php if ($aksi === 'baru' || $edit): ?>
<div class="card" style="max-width:760px;margin:16px 0">
  <h2><?= $edit ? 'Ubah Artikel' : 'Artikel Baru' ?></h2>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
    <label>Judul SEO (H1)</label>
    <input name="judul" required value="<?= e($edit['judul'] ?? '') ?>">
    <div class="row">
      <div><label>Slug URL</label><input name="slug" placeholder="otomatis-dari-judul" value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div><label>Kategori</label><input name="kategori" value="<?= e($edit['kategori'] ?? 'Budaya Betawi') ?>"></div>
    </div>
    <label>Gambar Sampul Artikel (JPG/PNG/WEBP, maks 3 MB)</label>
    <?php if (!empty($edit['gambar'])): ?>
      <div style="margin:6px 0"><img src="<?= e(url($edit['gambar'])) ?>" alt="Sampul" style="max-height:140px;border-radius:3px"></div>
    <?php endif; ?>
    <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
    <label>Meta Description (maks 160 karakter)</label>
    <input name="meta_description" maxlength="165" value="<?= e($edit['meta_description'] ?? '') ?>">
    <label>Ringkasan Singkat</label>
    <textarea name="ringkasan" rows="2"><?= e($edit['ringkasan'] ?? '') ?></textarea>
    <label>Konten Artikel (mendukung tag HTML h2, h3, p, strong, ul, li)</label>
    <textarea name="konten" rows="10" required><?= e($edit['konten'] ?? '') ?></textarea>
    <label>Status Publikasi</label>
    <select name="status">
      <option value="Terbit" <?= ($edit['status'] ?? '') === 'Terbit' ? 'selected' : '' ?>>Terbit</option>
      <option value="Draf" <?= ($edit['status'] ?? '') === 'Draf' ? 'selected' : '' ?>>Draf</option>
    </select>
    <div class="actions"><button class="btn">Simpan Artikel</button><a class="btn s" href="<?= e(url('admin/artikel.php')) ?>">Batal</a></div>
  </form>
</div>
<?php endif; ?>

<div class="tbl" style="margin-top:16px">
  <table>
    <tr><th>Judul Artikel</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th></th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
      <td><?= e($r['judul']) ?></td>
      <td><?= e($r['kategori']) ?></td>
      <td><?= status_badge($r['status'] === 'Terbit' ? 'Aktif' : 'Menunggu') ?></td>
      <td><?= e(date('Y-m-d', strtotime($r['created_at']))) ?></td>
      <td class="act">
        <a class="lnk" href="?a=ubah&id=<?= (int) $r['id_artikel'] ?>">Ubah</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Hapus artikel ini?')"><?= csrf_field() ?>
          <input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id_artikel'] ?>">
          <button class="lk" style="color:var(--er)">Hapus</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>