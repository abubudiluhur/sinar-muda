<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$semua = require __DIR__ . '/../includes/master_config.php';
$t = get_str('t');
if (!isset($semua[$t])) {
    redirect('admin/index.php');
}
$cfg = $semua[$t];
$pk  = $cfg['pk'];
$pdo = db();

$aksi = get_str('a');
$id   = get_str('id');
$edit = $aksi === 'ubah' && $id !== '';
$form = $aksi === 'baru' || $edit;

$row = [];
if ($edit) {
    $st = $pdo->prepare('SELECT * FROM ' . $t . ' WHERE ' . $pk . ' = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('error', 'Data tidak ditemukan.');
        redirect('admin/master.php?t=' . $t);
    }
}

$err  = [];
$vals = [];
foreach ($cfg['fields'] as $k => $f) {
    $vals[$k] = $f['type'] === 'password' ? '' : ($row[$k] ?? ($f['options'][0] ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('admin/master.php?t=' . $t);
    }

    if (post('act') === 'hapus') {
        $hid = post('id');
        if ($t === 'admin' && $hid === user()['id']) {
            flash('error', 'Akun yang sedang dipakai masuk tidak dapat dihapus.');
            redirect('admin/master.php?t=' . $t);
        }
        $blok = [];
        foreach ($cfg['deps'] as $dep) {
            $dt = $dep[0];
            $dk = $dep[1];
            $label = $dep[2];
            $blokir = $dep[3] ?? false;
            if (!$blokir) continue;
            $c = $pdo->prepare('SELECT COUNT(*) FROM ' . $dt . ' WHERE ' . $dk . ' = ?');
            $c->execute([$hid]);
            $n = (int) $c->fetchColumn();
            if ($n > 0) $blok[] = $n . ' ' . $label;
        }
        if ($blok) {
            flash('error', 'Tidak dapat dihapus karena masih digunakan pada ' . implode(', ', $blok) . '.');
        } else {
            if (isset($cfg['fields']['gambar'])) {
                $gSt = $pdo->prepare('SELECT gambar FROM ' . $t . ' WHERE ' . $pk . ' = ?');
                $gSt->execute([$hid]);
                $gPath = $gSt->fetchColumn();
                if ($gPath && is_file(__DIR__ . '/../' . $gPath)) {
                    @unlink(__DIR__ . '/../' . $gPath);
                }
            }
            $pdo->prepare('DELETE FROM ' . $t . ' WHERE ' . $pk . ' = ?')->execute([$hid]);
            flash('ok', $cfg['judul'] . ' dihapus.');
        }
        redirect('admin/master.php?t=' . $t);
    }

    foreach ($cfg['fields'] as $k => $f) {
        $type = $f['type'];
        if ($type === 'image') {
            $file = $_FILES[$k] ?? null;
            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($extMap[$mime])) {
                    $err[$k] = 'Format gambar harus JPG, PNG, atau WEBP.';
                } elseif ($file['size'] > 3 * 1024 * 1024) {
                    $err[$k] = 'Ukuran gambar maksimal 3 MB.';
                } else {
                    $dir = __DIR__ . '/../' . $f['dir'];
                    if (!is_dir($dir)) mkdir($dir, 0775, true);
                    $namaFile = $t . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extMap[$mime];
                    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $namaFile)) {
                        if (!empty($row[$k]) && is_file(__DIR__ . '/../' . $row[$k])) {
                            @unlink(__DIR__ . '/../' . $row[$k]);
                        }
                        $vals[$k] = $f['dir'] . '/' . $namaFile;
                    } else {
                        $err[$k] = 'Gagal menyimpan file gambar di server.';
                    }
                }
            } elseif ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                $err[$k] = 'Unggahan gambar gagal.';
            } else {
                $vals[$k] = $edit ? ($row[$k] ?? null) : null;
            }
            continue;
        }

        $v = post($k);
        $vals[$k] = $v;

        if ($type === 'password') {
            if (!$edit && $v === '') $err[$k] = 'Password wajib diisi.';
            elseif ($v !== '' && strlen($v) < 6) $err[$k] = 'Password minimal 6 karakter.';
            continue;
        }
        if (!empty($f['req']) && $v === '') {
            $err[$k] = $f['label'] . ' wajib diisi.';
            continue;
        }
        if ($v === '') continue;

        if (isset($f['max']) && mb_strlen($v) > $f['max']) $err[$k] = 'Maksimal ' . $f['max'] . ' karakter.';
        elseif (!empty($f['digits']) && !preg_match('/^\d+$/', $v)) $err[$k] = 'Hanya boleh berisi angka.';
        elseif (isset($f['pattern']) && !preg_match($f['pattern'], $v)) $err[$k] = $f['hint'] ?? 'Format tidak sesuai.';
        elseif ($type === 'int') {
            if (filter_var($v, FILTER_VALIDATE_INT) === false || (int) $v < ($f['min'] ?? 0)) $err[$k] = 'Harus bilangan bulat ' . ($f['min'] ?? 0) . ' atau lebih.';
        } elseif ($type === 'money') {
            if (!is_numeric($v) || (float) $v < ($f['min'] ?? 0) || (float) $v > 9999999999.99) $err[$k] = 'Harus angka 0 atau lebih.';
        } elseif ($type === 'select' && !in_array($v, $f['options'], true)) {
            $err[$k] = 'Pilih salah satu opsi.';
        }

        if (!isset($err[$k]) && !empty($f['unique'])) {
            $sqlUniq = 'SELECT COUNT(*) FROM ' . $t . ' WHERE ' . $k . ' = ?' . ($edit ? ' AND ' . $pk . ' <> ?' : '');
            $st = $pdo->prepare($sqlUniq);
            $st->execute($edit ? [$v, $id] : [$v]);
            if ((int) $st->fetchColumn() > 0) $err[$k] = $f['label'] . ' sudah digunakan.';
        }
    }

    if (!$err) {
        $data = [];
        foreach ($cfg['fields'] as $k => $f) {
            if ($f['type'] === 'password') {
                if ($vals[$k] !== '') $data[$k] = password_hash($vals[$k], PASSWORD_DEFAULT);
            } elseif ($f['type'] === 'image') {
                $data[$k] = $vals[$k];
            } elseif ($vals[$k] === '') {
                $data[$k] = null;
            } elseif ($f['type'] === 'int') {
                $data[$k] = (int) $vals[$k];
            } elseif ($f['type'] === 'money') {
                $data[$k] = round((float) $vals[$k], 2);
            } else {
                $data[$k] = $vals[$k];
            }
        }
        try {
            if ($edit) {
                $sets = implode(', ', array_map(fn($c) => $c . ' = ?', array_keys($data)));
                $pdo->prepare('UPDATE ' . $t . ' SET ' . $sets . ' WHERE ' . $pk . ' = ?')->execute([...array_values($data), $id]);
                if ($t === 'admin' && $id === user()['id'] && isset($data['nama'])) {
                    $_SESSION['user']['nama'] = $data['nama'];
                }
                flash('ok', $cfg['judul'] . ' diperbarui.');
            } else {
                $data[$pk] = next_id($t, $pk, $cfg['prefix'], $cfg['pad']);
                $cols = implode(', ', array_keys($data));
                $qs   = implode(', ', array_fill(0, count($data), '?'));
                $pdo->prepare('INSERT INTO ' . $t . ' (' . $cols . ') VALUES (' . $qs . ')')->execute(array_values($data));
                flash('ok', $cfg['judul'] . ' ditambahkan.');
            }
            redirect('admin/master.php?t=' . $t);
        } catch (PDOException $e) {
            $err['_'] = 'Data gagal disimpan.';
        }
    }
}

$q = get_str('q');
$sort = get_str('sort');
$dir = get_str('dir') === 'desc' ? 'desc' : 'asc';
$hal = halaman();
$per = 15;
$colKeys = array_column($cfg['cols'], 0);
if (!in_array($sort, $colKeys, true)) $sort = $pk;

$where = '';
$par = [];
if ($q !== '') {
    $where = 'WHERE (' . implode(' OR ', array_map(fn($c) => $c . ' LIKE ?', $cfg['search'])) . ')';
    $par = array_fill(0, count($cfg['search']), '%' . $q . '%');
}
$st = $pdo->prepare('SELECT COUNT(*) FROM ' . $t . ' ' . $where);
$st->execute($par);
$total = (int) $st->fetchColumn();

$off = (int) (($hal - 1) * $per);
$per = (int) $per;
$sqlList = 'SELECT * FROM ' . $t . ' ' . $where . ' ORDER BY ' . $sort . ' ' . $dir . ' LIMIT ' . $per . ' OFFSET ' . $off;
$st = $pdo->prepare($sqlList);
$st->execute($par);
$rows = $st->fetchAll();

$depInfo = [];
foreach ($rows as $r) {
    $rid = $r[$pk];
    $parts = [];
    foreach ($cfg['deps'] as $dep) {
        $dt = $dep[0];
        $dk = $dep[1];
        $label = $dep[2];
        $c = $pdo->prepare('SELECT COUNT(*) FROM ' . $dt . ' WHERE ' . $dk . ' = ?');
        $c->execute([$rid]);
        $n = (int) $c->fetchColumn();
        if ($n > 0) $parts[] = $n . ' ' . $label;
    }
    $depInfo[$rid] = $parts;
}

$judul = $cfg['judul'];
$aktif = 'admin';
$sub_aktif = $t;
require __DIR__ . '/../includes/header.php';
?>
<div class="head">
  <h1><?= e($cfg['judul']) ?></h1>
  <?php if (!$form): ?>
    <a class="btn sm" href="?t=<?= e($t) ?>&amp;a=baru">Tambah <?= e(strtolower($cfg['judul'])) ?></a>
  <?php endif; ?>
</div>

<?php if ($form): ?>
  <div class="card" style="max-width:600px;margin-top:16px">
    <h2><?= $edit ? 'Ubah ' . e($row[$pk]) : 'Tambah ' . e(strtolower($cfg['judul'])) ?></h2>
    <?php if (isset($err['_'])): ?><div class="err"><?= e($err['_']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" novalidate><?= csrf_field() ?>
      <?php foreach ($cfg['fields'] as $k => $f): ?>
        <label for="f_<?= e($k) ?>"><?= e($f['label']) ?><?= ($f['type'] === 'password' && $edit) ? ' <span class="mt">(kosongkan jika tidak diubah)</span>' : '' ?></label>
        <?php if ($f['type'] === 'textarea'): ?>
          <textarea id="f_<?= e($k) ?>" name="<?= e($k) ?>" rows="3"><?= e($vals[$k]) ?></textarea>
        <?php elseif ($f['type'] === 'select'): ?>
          <select id="f_<?= e($k) ?>" name="<?= e($k) ?>">
            <?php foreach ($f['options'] as $opt): ?>
              <option <?= $vals[$k] === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
            <?php endforeach; ?>
          </select>
        <?php elseif ($f['type'] === 'image'): ?>
          <?php if ($edit && !empty($row[$k])): ?>
            <div style="margin:6px 0"><img src="<?= e(url($row[$k])) ?>" alt="Pratinjau" style="max-height:140px;border:1px solid var(--ln);border-radius:3px"></div>
          <?php endif; ?>
          <input id="f_<?= e($k) ?>" name="<?= e($k) ?>" type="file" accept="image/jpeg,image/png,image/webp">
        <?php else: ?>
          <input id="f_<?= e($k) ?>" name="<?= e($k) ?>"
            type="<?= $f['type'] === 'money' || $f['type'] === 'int' ? 'number' : e($f['type']) ?>"
            <?= $f['type'] === 'money' ? 'step="0.01" min="0"' : ($f['type'] === 'int' ? 'step="1" min="0"' : '') ?>
            <?= isset($f['max']) ? 'maxlength="' . (int) $f['max'] . '"' : '' ?>
            <?= $f['type'] === 'tel' ? 'inputmode="numeric"' : '' ?>
            value="<?= e($vals[$k]) ?>">
        <?php endif; ?>
        <?= fe($err, $k) ?>
      <?php endforeach; ?>
      <div class="actions">
        <button class="btn">Simpan</button>
        <a class="btn s" href="?t=<?= e($t) ?>">Batal</a>
      </div>
    </form>
  </div>
<?php else: ?>
  <form method="get" class="tools" style="margin-top:16px">
    <input type="hidden" name="t" value="<?= e($t) ?>">
    <input name="q" placeholder="Cari..." value="<?= e($q) ?>" aria-label="Cari">
    <button class="btn s" style="flex:0">Cari</button>
  </form>
  <p class="mt" style="font-size:13px">Menampilkan <?= count($rows) ?> dari <?= $total ?> data.</p>
  <?php if (!$rows): ?>
    <div class="empty">Belum ada data.</div>
  <?php else: ?>
    <div class="tbl"><table>
      <tr>
        <?php if (isset($cfg['fields']['gambar'])): ?><th>Foto</th><?php endif; ?>
        <?php foreach ($cfg['cols'] as $colHead): ?>
          <th><?= sort_link($colHead[1], $colHead[0], $sort, $dir) ?></th>
        <?php endforeach; ?>
        <th></th>
      </tr>
      <?php foreach ($rows as $r): $rid = $r[$pk]; ?>
        <tr>
          <?php if (isset($cfg['fields']['gambar'])): ?>
            <td>
              <?php if (!empty($r['gambar'])): ?>
                <img src="<?= e(url($r['gambar'])) ?>" alt="" style="width:48px;height:36px;object-fit:cover;border-radius:2px">
              <?php else: ?>
                <span class="mt">-</span>
              <?php endif; ?>
            </td>
          <?php endif; ?>
          <?php foreach ($cfg['cols'] as $col):
            $ck = $col[0]; $fmt = $col[2] ?? ''; $v = $r[$ck]; ?>
            <td><?php
              if ($fmt === 'rupiah') echo e(rupiah($v));
              elseif ($fmt === 'badge') echo status_badge((string) $v);
              else echo e($v ?? '-');
            ?></td>
          <?php endforeach; ?>
          <td class="act">
            <a class="lnk" href="?t=<?= e($t) ?>&amp;a=ubah&amp;id=<?= e(urlencode($rid)) ?>">Ubah</a>
            <?php
              $blok = false;
              foreach ($cfg['deps'] as $depChk) {
                if (!empty($depChk[3]) && !empty($depInfo[$rid])) { $blok = true; break; }
              }
            ?>
            <?php if (!$blok && !($t === 'admin' && $rid === user()['id'])):
              $pesan = 'Hapus ' . $rid . ' (' . ($r[$cfg['cols'][1][0]] ?? '') . ')?';
              if (!empty($depInfo[$rid])) $pesan .= ' Data ini masih terkait dengan ' . implode(', ', $depInfo[$rid]) . '.';
            ?>
              <form method="post" onsubmit="return confirm(<?= e(json_encode($pesan)) ?>)"><?= csrf_field() ?>
                <input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= e($rid) ?>">
                <button class="lk" style="color:var(--er)">Hapus</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table></div>
    <?= pagination($total, $per, $hal) ?>
  <?php endif; ?>
  <?php if (!empty($cfg['hint_hapus'])): ?><p class="mt" style="font-size:13px"><?= e($cfg['hint_hapus']) ?></p><?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>