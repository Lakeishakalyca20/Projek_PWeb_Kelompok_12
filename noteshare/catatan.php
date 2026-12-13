<?php
include 'koneksi.php';
cek_login();

$id = (int)($_GET['id'] ?? 0);
$uid = $_SESSION['uid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Publish catatan (hanya pemilik)
    if (isset($_POST['publish'])) {
        $st = $db->prepare("UPDATE catatan SET status='publish' WHERE id=? AND user_id=?");
        $st->bind_param("ii", $id, $uid);
        $st->execute();
        header("Location: catatan.php?id=$id");
        exit;
    }

    // Simpan perbaikan (hanya pemilik, hanya selama masih draft)
    if (isset($_POST['simpan_edit'])) {
        $judul = trim($_POST['judul'] ?? '');
        $mk    = trim($_POST['mata_kuliah'] ?? '');
        $angk  = trim($_POST['angkatan'] ?? '');
        $tag   = trim($_POST['tag'] ?? '');
        $desk  = trim($_POST['deskripsi'] ?? '');

        if ($judul !== '') {
            $st = $db->prepare(
                "UPDATE catatan SET judul=?, mata_kuliah=?, angkatan=?, tag=?, deskripsi=?
                 WHERE id=? AND user_id=? AND status='draft'"
            );
            $st->bind_param("sssssii", $judul, $mk, $angk, $tag, $desk, $id, $uid);
            $st->execute();

            // TAMBAHAN: ganti thumbnail (opsional)
            if (!empty($_FILES['thumb']['name']) && $_FILES['thumb']['error'] === UPLOAD_ERR_OK) {
                $t = $_FILES['thumb'];
                $ext_t = strtolower(pathinfo($t['name'], PATHINFO_EXTENSION));

                if (
                    in_array($ext_t, ['jpg', 'jpeg', 'png', 'webp'])
                    && $t['size'] <= 2 * 1024 * 1024
                    && @getimagesize($t['tmp_name'])
                ) {
                    $nama_t = 'thumb_' . bin2hex(random_bytes(8)) . '.' . $ext_t;

                    if (move_uploaded_file($t['tmp_name'], __DIR__ . '/uploads/' . $nama_t)) {
                        // Ambil thumbnail lama (untuk dihapus)
                        $lama = $db->prepare("SELECT thumb FROM catatan WHERE id=? AND user_id=? AND status='draft'");
                        $lama->bind_param("ii", $id, $uid);
                        $lama->execute();
                        $row = $lama->get_result()->fetch_assoc();

                        $st = $db->prepare("UPDATE catatan SET thumb=? WHERE id=? AND user_id=? AND status='draft'");
                        $st->bind_param("sii", $nama_t, $id, $uid);
                        $st->execute();

                        if (!empty($row['thumb'])) {
                            $path_lama = __DIR__ . '/uploads/' . basename($row['thumb']);
                            if (is_file($path_lama)) {
                                unlink($path_lama);
                            }
                        }
                    }
                }
            }
        }
        header("Location: catatan.php?id=$id");
        exit;
    }

    // Rating & komentar hanya untuk catatan yang sudah publish
    $cek = $db->prepare("SELECT status FROM catatan WHERE id=?");
    $cek->bind_param("i", $id);
    $cek->execute();
    $stt = $cek->get_result()->fetch_assoc();
    if (($stt['status'] ?? '') === 'draft') {
        die("Catatan masih draft.");
    }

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

$c = ambil_catatan($db, "c.id=?", "c.id", 1, "i", [$id])->fetch_assoc();

if (!$c || ($c['status'] == 'draft' && $c['user_id'] != $uid)) {
    http_response_code(404);
    die("Catatan tidak ditemukan.");
}

$ext = strtolower(pathinfo($c['file'], PATHINFO_EXTENSION));

// Penanda catatan masih draft
$draft = ($c['status'] == 'draft');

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

        <?php if ($draft): ?>
            <?php if ($c['user_id'] == $uid): ?>
                <form method="post" style="display:inline">
                    <button class="btn" name="publish" value="1">Publish</button>
                </form>
            <?php endif; ?>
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

    <?php if ($draft): ?>
    <!-- Form perbaikan selama masih draft -->
    <div class="box">
        <h3>Perbaiki Catatan</h3>
        <p class="meta">Masih draft, periksa dan perbaiki dulu sebelum Publish.</p>

        <form method="post" enctype="multipart/form-data">
            <label>Judul</label>
            <input name="judul" value="<?= e($c['judul']) ?>" required>

            <label>Mata kuliah</label>
            <input name="mata_kuliah" value="<?= e($c['mata_kuliah']) ?>">

            <label>Angkatan</label>
            <input name="angkatan" value="<?= e($c['angkatan']) ?>">

            <label>Tag (pisahkan koma)</label>
            <input name="tag" value="<?= e($c['tag']) ?>">

            <label>Deskripsi</label>
            <textarea name="deskripsi" rows="4"><?= e($c['deskripsi']) ?></textarea>

            <!-- TAMBAHAN: thumbnail -->
            <label>Thumbnail (opsional; jpg, png, webp; maks 2 MB)</label>
            <?php if (!empty($c['thumb'])): ?>
                <img src="uploads/<?= e($c['thumb']) ?>" alt="" style="max-width:160px; border-radius:12px; display:block; margin:6px 0">
            <?php endif; ?>
            <input type="file" name="thumb" accept=".jpg,.jpeg,.png,.webp">

            <button name="simpan_edit" value="1">Simpan Perbaikan</button>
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