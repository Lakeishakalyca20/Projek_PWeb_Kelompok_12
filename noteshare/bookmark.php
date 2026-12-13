<?php
include 'koneksi.php';
cek_login();

$id = (int)($_GET['id'] ?? 0);
$u  = (int)$_SESSION['uid'];
$k  = basename($_GET['kembali'] ?? '');
$tujuan = $k ?: 'index.php';

// Catatan harus ada, dan harus publish atau milik sendiri
$cek = $db->prepare("SELECT id FROM catatan WHERE id=? AND (status='publish' OR user_id=?)");
$cek->bind_param("ii", $id, $u);
$cek->execute();
if (!$cek->get_result()->fetch_assoc()) {
    http_response_code(404);
    die("Catatan tidak ditemukan.");
}

// Kalau sudah tersimpan: lepas bookmark
$st = $db->prepare("DELETE FROM bookmark WHERE user_id=? AND catatan_id=?");
$st->bind_param("ii", $u, $id);
$st->execute();
if ($st->affected_rows > 0) {
    header("Location: " . $tujuan);
    exit;
}

// Simpan ke folder (setelah memilih)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $folder_id = null;
    $baru = trim($_POST['folder_baru'] ?? '');

    if ($baru !== '') {
        // Buat folder baru dengan warna pilihan
        $baru = mb_substr($baru, 0, 100);
        $warna = $_POST['warna'] ?? '#f6d77a';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $warna)) {
            $warna = '#f6d77a';
        }
        $st = $db->prepare("INSERT INTO folder(user_id, nama, warna) VALUES(?,?,?)");
        $st->bind_param("iss", $u, $baru, $warna);
        $st->execute();
        $folder_id = $db->insert_id;
    } elseif (!empty($_POST['folder_id'])) {
        // Folder yang sudah ada, pastikan milik sendiri
        $fid = (int)$_POST['folder_id'];
        $st = $db->prepare("SELECT id FROM folder WHERE id=? AND user_id=?");
        $st->bind_param("ii", $fid, $u);
        $st->execute();
        if ($st->get_result()->fetch_assoc()) {
            $folder_id = $fid;
        }
    }

    $st = $db->prepare("INSERT IGNORE INTO bookmark(user_id, catatan_id, folder_id) VALUES(?,?,?)");
    $st->bind_param("iii", $u, $id, $folder_id);
    $st->execute();

    header("Location: " . $tujuan);
    exit;
}

// Tampilkan pilihan folder
$fl = $db->prepare("SELECT id, nama, warna FROM folder WHERE user_id=? ORDER BY nama");
$fl->bind_param("i", $u);
$fl->execute();
$folders = $fl->get_result()->fetch_all(MYSQLI_ASSOC);

// Pilihan warna soft
$pilihan_warna = ['#f4a6c0', '#f7c59f', '#f6d77a', '#a8d8b9', '#9fd3d6', '#a9c4f0', '#c5b3ee', '#b8c4a0'];

include 'header.php';
?>

<h2>Simpan ke folder</h2>

<style>
    .pilih-warna:checked + span { border-color:#2f3b2f !important; box-shadow:0 0 0 2px #fff inset; }
</style>

<div class="box">
    <form method="post" action="bookmark.php?id=<?= $id ?>&kembali=<?= urlencode($k) ?>">

        <?php if ($folders): ?>
            <p><b>Pilih folder</b></p>
            <label>
                <input type="radio" name="folder_id" value="" checked style="width:auto">
                Tanpa folder
            </label><br>
            <?php foreach ($folders as $f): ?>
                <label>
                    <input type="radio" name="folder_id" value="<?= (int)$f['id'] ?>" style="width:auto">
                    <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:<?= e($f['warna']) ?>"></span>
                    <?= e($f['nama']) ?>
                </label><br>
            <?php endforeach; ?>
            <p style="margin-top:14px"><b>Atau buat folder baru</b></p>
        <?php else: ?>
            <p>Kamu belum punya folder. Buat folder baru, atau simpan tanpa folder.</p>
        <?php endif; ?>

        <input name="folder_baru" placeholder="Nama folder baru (opsional)" maxlength="100">

        <p style="margin-top:10px"><b>Warna folder baru</b></p>
        <?php foreach ($pilihan_warna as $i => $wr): ?>
            <label style="display:inline-block; margin:4px; cursor:pointer">
                <input type="radio" name="warna" value="<?= $wr ?>" <?= $i == 0 ? 'checked' : '' ?>
                       style="display:none" class="pilih-warna">
                <span style="display:inline-block; width:34px; height:34px; border-radius:50%; background:<?= $wr ?>; border:3px solid transparent"></span>
            </label>
        <?php endforeach; ?>

        <p style="margin-top:14px">
            <button class="btn">Simpan</button>
            <a class="btn alt" href="<?= e($tujuan) ?>">Batal</a>
        </p>
    </form>
</div>

<?php include 'footer.php'; ?>