<?php
include 'koneksi.php';
cek_login();

$uid = $_SESSION['uid'];
$ok = '';
$gagal = [];
$folder = 'uploads_profil';

// simpan satu gambar, hasilnya nama file baru (atau null kalau tidak ada / gagal)
function simpan_gambar($kunci, $folder, &$gagal) {
    if (empty($_FILES[$kunci]) || $_FILES[$kunci]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$kunci];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
        $gagal[] = ucfirst($kunci) . " gagal: ukuran maksimal 2 MB.";
        return null;
    }
    // cek isi filenya benar-benar gambar, bukan cuma namanya
    $info = @getimagesize($f['tmp_name']);
    $jenis = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($jenis[$info['mime']])) {
        $gagal[] = ucfirst($kunci) . " gagal: pakai JPG, PNG, atau WEBP.";
        return null;
    }
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $jenis[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], "$folder/$nama")) {
        $gagal[] = ucfirst($kunci) . " gagal disimpan ke folder.";
        return null;
    }
    return $nama;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ig = $_POST['link_ig'];
    $li = $_POST['link_linkedin'];

    // Link hanya diterima kalau diawali http:// atau https://
    if ($ig !== '' && !preg_match('#^https?://#i', $ig)) {
        $ig = '';
    }

    if ($li !== '' && !preg_match('#^https?://#i', $li)) {
        $li = '';
    }

    $st = $db->prepare(
        "UPDATE users
         SET nama=?, univ=?, nim=?, link_ig=?, link_linkedin=?, bio=?
         WHERE id=?"
    );
    $st->bind_param(
        "ssssssi",
        $_POST['nama'],
        $_POST['univ'],
        $_POST['nim'],
        $ig,
        $li,
        $_POST['bio'],
        $uid
    );
    $st->execute();

    // simpan foto & banner kalau dipilih
    foreach (['foto', 'banner'] as $kolom) {   // nama kolom tetap, bukan dari user
        $baru = simpan_gambar($kolom, $folder, $gagal);
        if ($baru === null) {
            continue;
        }
        $q = $db->prepare("SELECT $kolom FROM users WHERE id=?");
        $q->bind_param("i", $uid);
        $q->execute();
        $lama = $q->get_result()->fetch_assoc()[$kolom];

        $q = $db->prepare("UPDATE users SET $kolom=? WHERE id=?");
        $q->bind_param("si", $baru, $uid);
        $q->execute();

        if ($lama && is_file("$folder/" . basename($lama))) {
            unlink("$folder/" . basename($lama));   // hapus gambar lama
        }
    }

    $_SESSION['nama'] = $_POST['nama'];
    $ok = "Profil diperbarui (link harus diawali http/https).";
}

$st = $db->prepare("SELECT * FROM users WHERE id=?");
$st->bind_param("i", $uid);
$st->execute();
$u = $st->get_result()->fetch_assoc();

include 'header.php';
?>

<h2>Profil Saya</h2>

<?php if ($ok): ?>
    <div class="alert ok"><?= e($ok) ?></div>
<?php endif; ?>

<?php foreach ($gagal as $g): ?>
    <div class="alert"><?= e($g) ?></div>
<?php endforeach; ?>

<style>
.kartu-profil.punya-banner:has(> .avatar)::before { background: var(--banner) center / cover no-repeat; }
.kartu-profil .avatar { overflow: hidden; }
.kartu-profil .avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
.pilih { position: relative; margin: 10px 4px 0; text-align: center; }
.pilih input { position: absolute; opacity: 0; width: 1px; height: 1px; padding: 0; }
.pilih:focus-within { outline: 3px solid var(--blue-d); }
</style>

<!-- kartu atas: sampul + foto profil -->
<div class="box kartu-profil <?= !empty($u['banner']) ? 'punya-banner' : '' ?>" id="kartuProfil"
     <?php if (!empty($u['banner'])): ?>style="--banner: url('<?= $folder . '/' . e($u['banner']) ?>')"<?php endif; ?>>
    <div class="avatar">
        👤
        <img id="lihatFoto" alt="Foto profil"
             <?php if (!empty($u['foto'])): ?>src="<?= $folder . '/' . e($u['foto']) ?>"<?php else: ?>hidden<?php endif; ?>>
    </div>
    <h3><?= e($u['nama']) ?></h3>
    <div class="meta"><?= e($u['univ']) ?></div>

    <label class="btn alt pilih">Ganti foto
        <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp" form="formProfil">
    </label>
    <label class="btn alt pilih">Ganti sampul
        <input type="file" name="banner" id="banner" accept="image/jpeg,image/png,image/webp" form="formProfil">
    </label>
    <div class="meta">JPG, PNG, atau WEBP, maksimal 2 MB. Klik Simpan setelah memilih.</div>
</div>

<form method="post" class="box" id="formProfil" enctype="multipart/form-data">
    <label>Nama</label>
    <input name="nama" value="<?= e($u['nama']) ?>" required>

    <label>Universitas</label>
    <input name="univ" value="<?= e($u['univ']) ?>">

    <label>NIM</label>
    <input name="nim" value="<?= e($u['nim']) ?>">

    <label>Email</label>
    <input value="<?= e($u['email']) ?>" disabled>

    <label>Link Instagram</label>
    <input name="link_ig" value="<?= e($u['link_ig']) ?>" placeholder="https://instagram.com/...">

    <label>Link LinkedIn</label>
    <input name="link_linkedin" value="<?= e($u['link_linkedin']) ?>" placeholder="https://linkedin.com/in/...">

    <label>Bio</label>
    <textarea name="bio" rows="3"><?= e($u['bio']) ?></textarea>

    <button>Simpan</button>
</form>

<script>
// pratinjau sebelum disimpan
document.getElementById('foto').addEventListener('change', function () {
    if (!this.files[0]) return;
    var img = document.getElementById('lihatFoto');
    img.src = URL.createObjectURL(this.files[0]);
    img.hidden = false;
});
document.getElementById('banner').addEventListener('change', function () {
    if (!this.files[0]) return;
    var kartu = document.getElementById('kartuProfil');
    kartu.style.setProperty('--banner', 'url("' + URL.createObjectURL(this.files[0]) + '")');
    kartu.classList.add('punya-banner');
});
</script>

<?php include 'footer.php'; ?>
