<?php
include 'koneksi.php';
cek_login();

$err = '';
$ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul']);
    $mk = trim($_POST['mata_kuliah']);
    $status = ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'publish';

    // File catatan (wajib)
    $f = $_FILES['file'] ?? null;
    $ext = $f ? strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) : '';

    // Thumbnail (opsional)
    $t = $_FILES['thumb'] ?? null;
    $ada_thumb = $t && $t['error'] !== UPLOAD_ERR_NO_FILE;
    $ext_t = $ada_thumb ? strtolower(pathinfo($t['name'], PATHINFO_EXTENSION)) : '';

    if ($judul === '' || $mk === '' || !$f || $f['error'] !== 0) {
        $err = "Judul, mata kuliah, dan file wajib diisi.";
    } elseif (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'ppt', 'pptx'])) {
        $err = "Format file tidak diizinkan.";
    } elseif ($f['size'] > 10 * 1024 * 1024) {
        $err = "Ukuran file maksimal 10 MB.";
    } elseif ($ada_thumb && $t['error'] !== 0) {
        $err = "Thumbnail gagal diunggah, coba pilih gambar lain.";
    } elseif ($ada_thumb && !in_array($ext_t, ['jpg', 'jpeg', 'png', 'webp'])) {
        $err = "Thumbnail harus berformat jpg, png, atau webp.";
    } elseif ($ada_thumb && $t['size'] > 2 * 1024 * 1024) {
        $err = "Ukuran thumbnail maksimal 2 MB.";
    } elseif ($ada_thumb && !@getimagesize($t['tmp_name'])) {
        $err = "File thumbnail bukan gambar yang valid.";
    } else {
        // Buat folder uploads otomatis kalau belum ada
        if (!is_dir(__DIR__ . '/uploads')) {
            mkdir(__DIR__ . '/uploads', 0777, true);
        }

        // Simpan file catatan
        $nf = uniqid('n_') . ".$ext";
        move_uploaded_file($f['tmp_name'], "uploads/$nf");

        // Simpan thumbnail (kalau ada)
        $nt = null;
        if ($ada_thumb) {
            $nt = uniqid('t_') . ".$ext_t";
            move_uploaded_file($t['tmp_name'], "uploads/$nt");
        }

        $st = $db->prepare(
            "INSERT INTO catatan(user_id,judul,mata_kuliah,angkatan,tag,deskripsi,file,thumb,status)
             VALUES(?,?,?,?,?,?,?,?,?)"
        );
        $st->bind_param(
            "issssssss",
            $_SESSION['uid'],
            $judul,
            $mk,
            $_POST['angkatan'],
            $_POST['tag'],
            $_POST['deskripsi'],
            $nf,
            $nt,
            $status
        );
        $st->execute();

        $ok = $status == 'draft' ? "Disimpan sebagai draft." : "Catatan berhasil dipublikasikan.";
    }
}

include 'header.php';
?>

<h2>Upload Catatan</h2>

<?php if ($err): ?>
    <div class="alert"><?= e($err) ?></div>
<?php endif; ?>

<?php if ($ok): ?>
    <div class="alert ok"><?= e($ok) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="box">
    <label>Judul</label>
    <input name="judul" required>

    <label>Mata kuliah</label>
    <input name="mata_kuliah" required>

    <label>Angkatan</label>
    <input name="angkatan" placeholder="contoh: 2025">

    <label>Tag (pisahkan koma)</label>
    <input name="tag" placeholder="php, web, sql">

    <label>Deskripsi</label>
    <textarea name="deskripsi" rows="4"></textarea>

    <label>File (pdf, gambar, doc, ppt; maks 10 MB)</label>
    <input type="file" name="file" required>

    <label>Thumbnail (opsional; jpg, png, webp; maks 2 MB)</label>
    <input type="file" name="thumb" accept="image/jpeg,image/png,image/webp">

    <button name="status" value="publish">Publish</button>
    <button name="status" value="draft" class="btn alt">Simpan Draft</button>
</form>

<?php include 'footer.php'; ?>
