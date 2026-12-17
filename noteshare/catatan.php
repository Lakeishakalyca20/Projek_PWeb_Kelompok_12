<?php
include 'koneksi.php';
cek_login();
include_once 'notif.php';

$id = (int)($_GET['id'] ?? 0);
$uid = $_SESSION['uid'];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ===== TAMBAHAN: Publish draft =====
    if (($_POST['aksi'] ?? '') === 'publish') {
        $st = $db->prepare("UPDATE catatan SET status='publish' WHERE id=? AND user_id=? AND status='draft'");
        $st->bind_param("ii", $id, $uid);
        $st->execute();
        header("Location: catatan.php?id=$id&ok=publish");
        exit;
    }

    // ===== TAMBAHAN: Simpan perubahan draft =====
    if (($_POST['aksi'] ?? '') === 'simpan') {
        $cek = $db->prepare("SELECT file, thumb FROM catatan WHERE id=? AND user_id=? AND status='draft'");
        $cek->bind_param("ii", $id, $uid);
        $cek->execute();
        $lama = $cek->get_result()->fetch_assoc();

        $judul = trim($_POST['judul'] ?? '');
        $mk = trim($_POST['mata_kuliah'] ?? '');
        $angkatan = trim($_POST['angkatan'] ?? '');
        $tag = trim($_POST['tag'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        $f = $_FILES['file'] ?? null;
        $ada_file = $f && $f['error'] !== UPLOAD_ERR_NO_FILE;
        $ext = $ada_file ? strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) : '';

        $t = $_FILES['thumb'] ?? null;
        $ada_thumb = $t && $t['error'] !== UPLOAD_ERR_NO_FILE;
        $ext_t = $ada_thumb ? strtolower(pathinfo($t['name'], PATHINFO_EXTENSION)) : '';

        if (!$lama) {
            $err = "Draft tidak ditemukan atau sudah dipublikasikan.";
        } elseif ($judul === '' || $mk === '') {
            $err = "Judul dan mata kuliah wajib diisi.";
        } elseif ($ada_file && $f['error'] !== 0) {
            $err = "File gagal diunggah, coba lagi.";
        } elseif ($ada_file && !in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'ppt', 'pptx'])) {
            $err = "Format file tidak diizinkan.";
        } elseif ($ada_file && $f['size'] > 10 * 1024 * 1024) {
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
            if (!is_dir(__DIR__ . '/uploads')) {
                mkdir(__DIR__ . '/uploads', 0777, true);
            }

            $nf = $lama['file'];
            if ($ada_file) {
                $nf = uniqid('n_') . ".$ext";
                move_uploaded_file($f['tmp_name'], "uploads/$nf");
                if ($lama['file']) @unlink('uploads/' . basename($lama['file']));
            }

            $nt = $lama['thumb'];
            if ($ada_thumb) {
                $nt = uniqid('t_') . ".$ext_t";
                move_uploaded_file($t['tmp_name'], "uploads/$nt");
                if ($lama['thumb']) @unlink('uploads/' . basename($lama['thumb']));
            }

            $st = $db->prepare(
                "UPDATE catatan SET judul=?, mata_kuliah=?, angkatan=?, tag=?, deskripsi=?, file=?, thumb=?
                 WHERE id=? AND user_id=? AND status='draft'"
            );
            $st->bind_param("sssssssii", $judul, $mk, $angkatan, $tag, $deskripsi, $nf, $nt, $id, $uid);
            $st->execute();

            header("Location: catatan.php?id=$id&ok=simpan");
            exit;
        }
        // kalau error: lanjut tampilkan halaman dengan pesan error
    } else {
        // Simpan rating
        if (isset($_POST['nilai'])) {
            $n = max(1, min(5, (int)$_POST['nilai']));

            $st = $db->prepare(
                "INSERT INTO rating(catatan_id,user_id,nilai) VALUES(?,?,?)
                 ON DUPLICATE KEY UPDATE nilai=?"
            );
            $st->bind_param("iiii", $id, $uid, $n, $n);
            $st->execute();
        }

        // Simpan komentar / balasan
        if (isset($_POST['isi']) && trim($_POST['isi']) !== '') {
            $p = (int)($_POST['parent'] ?? 0) ?: null;
            $isi = trim($_POST['isi']);

            $st = $db->prepare("INSERT INTO komentar(catatan_id,user_id,parent_id,isi) VALUES(?,?,?,?)");
            $st->bind_param("iiis", $id, $uid, $p, $isi);
            $st->execute();
        }

        header("Location: catatan.php?id=$id");
        exit;
    }
}

$c = ambil_catatan($db, "c.id=?", "c.id", 1, "i", [$id])->fetch_assoc();

if (!$c || ($c['status'] == 'draft' && $c['user_id'] != $uid)) {
    http_response_code(404);
    die("Catatan tidak ditemukan.");
}

// TAMBAHAN: mode edit = draft milik sendiri
$mode_edit = ($c['status'] == 'draft' && $c['user_id'] == $uid);
// Kalau simpan gagal, isi form tetap yang barusan diketik
$v = function ($k) use ($c, $err) {
    return ($err && isset($_POST[$k])) ? $_POST[$k] : ($c[$k] ?? '');
};

// Tandai diskusi catatan ini sudah dibaca (bulatan biru di notifikasi hilang)
tandai_dibaca($db, $uid, $id);

$ext = strtolower(pathinfo($c['file'], PATHINFO_EXTENSION));

// Nama file saat diunduh = judul catatan (karakter terlarang dibuang)
$nama_unduh = trim(preg_replace('/[\\\\\/:*?"<>|]+/', '', $c['judul']));
if ($nama_unduh === '') {
    $nama_unduh = 'catatan';
}
$nama_unduh .= '.' . $ext;

$ks = $db->prepare(
    "SELECT k.*, u.nama
     FROM komentar k JOIN users u ON u.id=k.user_id
     WHERE catatan_id=? ORDER BY k.created_at"
);
$ks->bind_param("i", $id);
$ks->execute();
$semua = $ks->get_result()->fetch_all(MYSQLI_ASSOC);

include 'header.php';
?>

<h2><?= e($c['judul']) ?></h2>

<?php if ($err): ?>
    <div class="alert"><?= e($err) ?></div>
<?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'simpan'): ?>
    <div class="alert ok">Perubahan berhasil disimpan.</div>
<?php elseif (($_GET['ok'] ?? '') === 'publish'): ?>
    <div class="alert ok">Catatan berhasil dipublikasikan.</div>
<?php endif; ?>

<p class="meta">
    oleh <a href="profil.php?id=<?= $c['user_id'] ?>"><?= e($c['nama']) ?></a>
    · <?= e($c['mata_kuliah']) ?>
    · Angkatan <?= e($c['angkatan']) ?>
    · ★ <?= number_format($c['rata'], 1) ?> (<?= $c['jml'] ?> penilaian)
    · Tag: <?= e($c['tag']) ?>
</p>

<div class="detail">

    <!-- Pratinjau catatan -->
    <div class="box">
        <?php if ($ext == 'pdf'): ?>
            <iframe class="prev" src="uploads/<?= e($c['file']) ?>"></iframe>
        <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png'])): ?>
            <div class="prev" style="height:auto">
                <img src="uploads/<?= e($c['file']) ?>" alt="">
            </div>
        <?php else: ?>
            <p>Pratinjau tidak tersedia untuk file .<?= e($ext) ?>.</p>
        <?php endif; ?>

        <p><?= nl2br(e($c['deskripsi'])) ?></p>

        <?php if ($mode_edit): ?>
            <!-- TAMBAHAN: draft milik sendiri, hanya tombol Publish -->
            <form method="post" onsubmit="return confirm('Publikasikan catatan ini?')">
                <input type="hidden" name="aksi" value="publish">
                <button type="submit">Publish</button>
            </form>
        <?php else: ?>
            <a class="btn" href="uploads/<?= e($c['file']) ?>" download="<?= e($nama_unduh) ?>">Unduh</a>
            <a class="btn alt" href="bookmark.php?id=<?= $id ?>&kembali=<?= urlencode("catatan.php?id=$id") ?>">♥ Simpan</a>

            <form method="post" style="margin-top:14px">
                Beri rating:
                <select name="nilai" style="width:auto">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>"><?= $i ?> ★</option>
                    <?php endfor; ?>
                </select>
                <button>Kirim</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($mode_edit): ?>
    <!-- TAMBAHAN: form edit (menggantikan forum diskusi untuk draft) -->
    <div class="box">
        <h3>Edit Catatan</h3>

        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="simpan">

            <label>Judul</label>
            <input name="judul" value="<?= e($v('judul')) ?>" required>

            <label>Mata kuliah</label>
            <input name="mata_kuliah" value="<?= e($v('mata_kuliah')) ?>" required>

            <label>Angkatan</label>
            <input name="angkatan" value="<?= e($v('angkatan')) ?>" placeholder="contoh: 2025">

            <label>Tag (pisahkan koma)</label>
            <input name="tag" value="<?= e($v('tag')) ?>" placeholder="php, web, sql">

            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="4"><?= e($v('deskripsi')) ?></textarea>

            <label>Ganti file (opsional; pdf, gambar, doc, ppt; maks 10 MB)</label>
            <input type="file" name="file">

            <label>Ganti thumbnail (opsional; jpg, png, webp; maks 2 MB)</label>
            <input type="file" name="thumb" accept="image/jpeg,image/png,image/webp">

            <button type="submit">Simpan Perubahan</button>
        </form>
    </div>
    <?php else: ?>
    <!-- Forum diskusi -->
    <div class="box">
        <h3>Forum Diskusi</h3>

        <form method="post">
            <textarea name="isi" rows="2" placeholder="Tulis pertanyaan..." required></textarea>
            <button>Kirim</button>
        </form>

        <?php foreach ($semua as $k): ?>
            <?php if (!$k['parent_id']): ?>
                <div class="komen">
                    <b><?= e($k['nama']) ?></b><br>
                    <?= nl2br(e($k['isi'])) ?>

                    <?php foreach ($semua as $b): ?>
                        <?php if ($b['parent_id'] == $k['id']): ?>
                            <div class="komen balas">
                                <b><?= e($b['nama']) ?></b><br>
                                <?= nl2br(e($b['isi'])) ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <details>
                        <summary>Balas</summary>
                        <form method="post">
                            <input type="hidden" name="parent" value="<?= $k['id'] ?>">
                            <textarea name="isi" rows="2" required></textarea>
                            <button>Kirim</button>
                        </form>
                    </details>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
