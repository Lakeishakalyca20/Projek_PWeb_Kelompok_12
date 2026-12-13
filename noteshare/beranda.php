<?php
include 'koneksi.php';
cek_login();
include 'kartu.php';

$top = ambil_catatan($db, "c.status='publish'", "rata DESC, jml DESC, c.created_at DESC", 6);

// TAMBAHAN: ambil 10 catatan dengan rating tertinggi
$peringkat = ambil_catatan($db, "c.status='publish'", "rata DESC, jml DESC, c.created_at DESC", 10);

include 'header.php';
?>

<!-- TAMBAHAN: tampilan kolom kiri -->
<style>
.beranda { display:flex; flex-wrap:wrap; gap:20px; align-items:flex-start; }
.rank { flex:1 1 250px; max-width:300px; background:#fff; border:2px solid #b0d5e8; border-radius:16px; padding:16px; box-sizing:border-box; }
.rank h3 { margin:8px 0; }
.rank a { display:flex; gap:10px; align-items:center; padding:10px; border-bottom:1px solid #dbe9f1; text-decoration:none; color:#2f3b2f; }
.rank a.juara { background:#f6ecc8; border-radius:12px; margin-bottom:8px; border:0; }
.rank .judul { flex:1; }
.rank small { display:block; }
body { overflow-x:hidden; }
.beranda { width:100vw; margin-left:calc(50% - 50vw); padding-left:24px; box-sizing:border-box; gap:24px; }
.rank { flex:0 0 290px; }
.isi { flex:1 1 500px; min-width:0; }
.isi > h2 { text-align:center; }
.samping { flex:0 0 230px; align-self:stretch; min-height:75vh; background:#b0d5e8; padding:20px; box-sizing:border-box; }
.samping a { display:block; padding:18px 0; font-size:18px; border-bottom:1px solid #e4f1f8; text-decoration:none; color:#2f3b2f; }
@media (max-width:900px) { .samping { display:none; } .beranda { padding:0 16px; } }
</style>

<div class="beranda">
<aside class="rank">
    <h3>Top 3 Rating</h3>
    <?php $no = 1; while ($x = $peringkat->fetch_assoc()): ?>
        <?php if ($no == 4): ?><h3>Peringkat 4–10</h3><?php endif; ?>
        <a href="catatan.php?id=<?= (int)$x['id'] ?>" class="<?= $no <= 3 ? 'juara' : '' ?>">
            <b><?= $no ?></b>
            <span class="judul">
                <?= e($x['judul']) ?>
                <small>Angkatan <?= e($x['angkatan'] ?? '-') ?></small>
            </span>
            <span>★ <?= number_format((float)$x['rata'], 1) ?></span>
        </a>
    <?php $no++; endwhile; ?>
    <?php if ($no <= 4): ?>
        <h3>Peringkat 4–10</h3>
        <small>Belum ada catatan lain.</small>
    <?php endif; ?>
</aside>
<div class="isi">
<!-- AKHIR TAMBAHAN -->

<h2>Halo <?= e($_SESSION['nama']) ?>! Yuk upload cttn mu!</h2>

<form action="cari.php" class="cari">
    <input name="q" placeholder="Search...">
    <button>Cari</button>
</form>

<h3>Ruang populer (rating tertinggi)</h3>

<div class="grid">
    <?php while ($r = $top->fetch_assoc()): ?>
        <?php kartu($r, $db); ?>
    <?php endwhile; ?>
</div>

<?php if ($top->num_rows == 0): ?>
    <p>Belum ada catatan. <a href="upload.php">Upload yang pertama!</a></p>
<?php endif; ?>

<!-- TAMBAHAN: sidebar kanan dan penutup -->
</div>
<nav class="samping">
    <a href="beranda.php">🏠 Beranda</a>   <!-- baris 77 baru -->
    <a href="profil.php">👤 Profil</a>
    <a href="catatan_saya.php">📄 Catatan</a>
    <a href="upload.php">⬆ Upload</a>
    <a href="logout.php">⎋ Log out</a>
</nav>
</div>

<?php include 'footer.php'; ?>