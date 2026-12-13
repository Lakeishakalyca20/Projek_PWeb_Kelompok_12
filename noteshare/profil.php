<?php
include 'koneksi.php';
cek_login();
include 'kartu.php';

$id = (int)($_GET['id'] ?? $_SESSION['uid']);

// TAMBAHAN: hapus akun sendiri (selalu akun yang sedang login)
function hapus_jika_ada($db, $tabel, $kondisi)
{
    $cek = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($tabel) . "'");
    if ($cek && $cek->num_rows > 0) {
        $db->query("DELETE FROM `$tabel` WHERE $kondisi");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_akun'])) {
    $x = (int)$_SESSION['uid'];

    try {
        $db->begin_transaction();

        // Catat file fisik milik user untuk dihapus setelah database berhasil
        $st = $db->prepare("SELECT file, thumb FROM catatan WHERE user_id=?");
        $st->bind_param("i", $x);
        $st->execute();
        $files = $st->get_result()->fetch_all(MYSQLI_ASSOC);

        // Foto profil & banner
        $st = $db->prepare("SELECT * FROM users WHERE id=?");
        $st->bind_param("i", $x);
        $st->execute();
        $akun = $st->get_result()->fetch_assoc();

        $milik = "(SELECT id FROM catatan WHERE user_id=$x)";

        // Data yang menempel pada catatan milik user
        hapus_jika_ada($db, 'rating', "catatan_id IN $milik");
        hapus_jika_ada($db, 'komentar', "catatan_id IN $milik");
        hapus_jika_ada($db, 'bookmark', "catatan_id IN $milik");
        hapus_jika_ada($db, 'bookmarks', "catatan_id IN $milik");

        // Aktivitas user di catatan orang lain
        hapus_jika_ada($db, 'rating', "user_id=$x");
        hapus_jika_ada($db, 'bookmark', "user_id=$x");
        hapus_jika_ada($db, 'bookmarks', "user_id=$x");
        // balasan orang lain pada komentar user dihapus dulu, lalu komentar user
        hapus_jika_ada($db, 'komentar', "parent_id IN (SELECT id FROM (SELECT id FROM komentar WHERE user_id=$x) t)");
        hapus_jika_ada($db, 'komentar', "user_id=$x");

        // Catatan lalu akun
        $db->query("DELETE FROM catatan WHERE user_id=$x");
        $db->query("DELETE FROM users WHERE id=$x");

        $db->commit();

        // Hapus file fisik
        foreach ($files as $f) {
            foreach (['file', 'thumb'] as $k) {
                if (!empty($f[$k])) {
                    $p = __DIR__ . '/uploads/' . basename($f[$k]);
                    if (is_file($p)) {
                        unlink($p);
                    }
                }
            }
        }
        foreach (['foto', 'banner'] as $k) {
            if (!empty($akun[$k])) {
                $p = __DIR__ . '/uploads_profil/' . basename($akun[$k]);
                if (is_file($p)) {
                    unlink($p);
                }
            }
        }

        session_destroy();
        header("Location: login.php");
        exit;
    } catch (Throwable $err) {
        $db->rollback();
        $pesan_hapus = "Akun gagal dihapus: " . $err->getMessage();
    }
}

$st = $db->prepare("SELECT * FROM users WHERE id=?");
$st->bind_param("i", $id);
$st->execute();
$u = $st->get_result()->fetch_assoc();

if (!$u) {
    die("Pengguna tidak ditemukan.");
}
$univ = $u['univ'] ?? '';
$ig   = $u['link_ig'] ?? '';
$ln   = $u['link_linkedin'] ?? '';
$lihat_orang_lain = ($id != $_SESSION['uid']);

function url_aman($s) {
    $s = trim($s);
    if ($s === '') return '';
    if (!preg_match('#^https?://#i', $s)) $s = 'https://' . $s;
    return $s;
}

$data = ambil_catatan($db, "c.user_id=? AND c.status='publish'", "c.created_at DESC", 30, "i", [$id]);

include 'header.php';
?>

<style>
/* kartu catatan tidak memanjang ke bawah */
.dua { align-items: start; }
.dua .grid { align-items: start; align-content: start; }
.dua .grid > * { height: auto; min-height: 0; align-self: start; }

/* foto profil & sampul */
.kartu-profil.punya-banner:has(> .avatar)::before { background: var(--banner) center / cover no-repeat; }
.kartu-profil .avatar { overflow: hidden; }
.kartu-profil .avatar img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
</style>

<h2>Catatan yang dipublish <?= e($u['nama']) ?></h2>

<div class="dua">

    <div class="grid">
        <?php while ($r = $data->fetch_assoc()): ?>
            <?php kartu($r, $db); ?>
        <?php endwhile; ?>
    </div>

    <div class="box kartu-profil <?= !empty($u['banner']) ? 'punya-banner' : '' ?>"
         style="text-align:center;<?php if (!empty($u['banner'])): ?> --banner: url('uploads_profil/<?= e($u['banner']) ?>');<?php endif; ?>">
        <div class="avatar">
            👤
            <?php if (!empty($u['foto'])): ?>
                <img src="uploads_profil/<?= e($u['foto']) ?>" alt="Foto profil">
            <?php endif; ?>
        </div>
        <h3><?= e($u['nama']) ?></h3>
                <?php if ($lihat_orang_lain): ?>
            <?php if ($univ !== ''): ?>
                <p><?= e($univ) ?></p>
            <?php endif; ?>

            <?php if (!empty($u['bio'])): ?>
                <p><?= nl2br(e($u['bio'])) ?></p>
            <?php endif; ?>

            <?php if ($ig !== ''): ?>
                <p><a href="<?= e(url_aman($ig)) ?>" target="_blank" rel="noopener">Instagram</a></p>
            <?php endif; ?>

            <?php if ($ln !== ''): ?>
                <p><a href="<?= e(url_aman($ln)) ?>" target="_blank" rel="noopener">LinkedIn</a></p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($id == $_SESSION['uid']): ?>
            <a class="btn" href="profil_edit.php">Ubah</a>


            <!-- TAMBAHAN: tombol Hapus Akun -->
            <?php if (!empty($pesan_hapus)): ?>
                <p style="color:#b00020"><?= e($pesan_hapus) ?></p>
            <?php endif; ?>

            <form method="post" style="margin-top:12px"
                  onsubmit="return confirm('Akun dan SEMUA catatanmu akan dihapus permanen. Lanjutkan?')">
                <button name="hapus_akun" value="1"
                        style="background:#b00020; color:#fff">
                    Hapus Akun
                </button>
            </form>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
