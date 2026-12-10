<?php
function status_badge(string $s): string
{
    return '<span class="badge b-' . e($s) . '">' . e($s) . '</span>';
}

function paket_grid(array $rows): string
{
    if (!$rows) {
        return '<div class="empty">Belum ada paket pertunjukan yang tersedia.</div>';
    }
    $h = '<div class="grid">';
    foreach ($rows as $p) {
        $detailUrl = url('detail.php?tipe=paket&kode=' . urlencode($p['kd_paket']));
        $media = !empty($p['gambar'])
            ? '<img src="' . e(url($p['gambar'])) . '" alt="' . e($p['nama_paket']) . '" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:2px" loading="lazy">'
            : '<div class="tile"><b>' . e($p['durasi_jam']) . '</b><span>jam · ' . e($p['jumlah_personel']) . ' personel</span></div>';

        $h .= '<article class="pc">'
            . '<a href="' . e($detailUrl) . '" style="text-decoration:none;color:inherit">'
            . $media
            . '<h3>' . e($p['nama_paket']) . '</h3></a>'
            . '<div class="price">' . rupiah($p['harga']) . '</div>'
            . '<p class="mt">' . e($p['durasi_jam']) . ' jam · ' . e($p['jumlah_personel']) . ' personel + transportasi</p>'
            . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">'
            . '<form method="post" action="' . e(url('keranjang.php')) . '" style="display:inline">'
            . csrf_field()
            . '<input type="hidden" name="aksi" value="tambah">'
            . '<input type="hidden" name="tipe" value="paket">'
            . '<input type="hidden" name="kode" value="' . e($p['kd_paket']) . '">'
            . '<button class="btn sm" type="submit">+ Keranjang</button></form>'
            . '<a class="btn s sm" href="' . e($detailUrl) . '">Detail</a>'
            . '</div></article>';
    }
    return $h . '</div>';
}

function alat_grid(array $rows): string
{
    if (!$rows) {
        return '<div class="empty">Belum ada alat musik yang tersedia.</div>';
    }
    $h = '<div class="grid">';
    foreach ($rows as $a) {
        $stok = (int) $a['jumlah_stok'];
        $detailUrl = url('detail.php?tipe=alat&kode=' . urlencode($a['kd_alat']));
        $media = !empty($a['gambar'])
            ? '<img src="' . e(url($a['gambar'])) . '" alt="' . e($a['nama_alat']) . '" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:2px" loading="lazy">'
            : '<div class="tile"><b>' . e(mb_substr($a['nama_alat'], 0, 1)) . '</b><span>' . e($a['jenis_alat']) . ' · ' . e($a['kondisi']) . '</span></div>';

        $h .= '<article class="pc">'
            . '<a href="' . e($detailUrl) . '" style="text-decoration:none;color:inherit">'
            . $media
            . '<h3>' . e($a['nama_alat']) . '</h3></a>'
            . '<div class="price">' . rupiah($a['harga_sewa']) . ' <small class="mt" style="font-weight:400">/ acara</small></div>'
            . '<p class="mt">Stok tersedia: ' . $stok . ' ' . ($stok ? '' : status_badge('Habis')) . '</p>'
            . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">';
        if ($stok > 0) {
            $h .= '<form method="post" action="' . e(url('keranjang.php')) . '" style="display:inline">'
                . csrf_field()
                . '<input type="hidden" name="aksi" value="tambah">'
                . '<input type="hidden" name="tipe" value="alat">'
                . '<input type="hidden" name="kode" value="' . e($a['kd_alat']) . '">'
                . '<button class="btn sm" type="submit">+ Keranjang</button></form>';
        }
        $h .= '<a class="btn s sm" href="' . e($detailUrl) . '">Detail</a></div></article>';
    }
    return $h . '</div>';
}