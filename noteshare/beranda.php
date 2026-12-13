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
body { overflow-x:hidden; }

/* jarak kanan diperbesar supaya tombol Cari tidak mepet */
.beranda { display:flex; flex-wrap:wrap; gap:28px; align-items:flex-start; width:100vw; margin-left:calc(50% - 50vw); padding:0 64px 0 28px; box-sizing:border-box; }
.isi { flex:1 1 500px; min-width:0; }
.isi > h2 { text-align:center; }

/* ===== Panel rating ===== */
body .beranda aside.rank {
    flex:0 0 300px;
    max-width:300px;
    box-sizing:border-box;
    padding:12px;
    border:2px solid #fff;
    border-radius:30px;
    background:linear-gradient(170deg, rgba(227,244,189,.92) 0%, rgba(251,248,210,.9) 50%, rgba(191,227,238,.92) 100%);
    box-shadow:0 18px 36px rgba(36,83,41,.2), inset 0 2px 4px #fff;
}

/* judul "Top 3 Rating" jadi banner */
body .beranda aside.rank h3:first-child {
    margin:0 0 14px;
    padding:26px 16px 18px;
    text-align:center;
    color:#245329;
    border-radius:22px;
    background:
        radial-gradient(circle at 15% 20%, #bfe3ee 0%, transparent 55%),
        radial-gradient(circle at 85% 15%, #f2ec7e 0%, transparent 55%),
        linear-gradient(135deg, #cfe98a, #a0be30);
    box-shadow:0 8px 16px rgba(102,149,36,.28), inset 0 2px 4px rgba(255,255,255,.7);
}

body .beranda aside.rank h3 { margin:16px 6px 10px; font-size:17px; }

/* tiap peringkat jadi kartu kaca */
body .beranda aside.rank a {
    display:flex;
    gap:12px;
    align-items:center;
    margin-bottom:10px;
    padding:10px 14px 10px 10px;
    border:1px solid #fff;
    border-radius:20px;
    background:rgba(255,255,255,.7);
    color:#1f3a22;
    text-decoration:none;
    box-shadow:0 6px 14px rgba(36,83,41,.13), inset 0 -3px 8px rgba(140,203,224,.25), inset 0 2px 2px #fff;
    transition:transform .2s;
}
body .beranda aside.rank a:hover { transform:translateY(-3px); }

body .beranda aside.rank a.juara {
    background:linear-gradient(120deg, rgba(255,255,255,.9) 0%, rgba(242,236,126,.6) 100%);
}

/* bulatan nomor */
body .beranda aside.rank a b {
    flex:0 0 36px;
    height:36px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:50%;
    background:#bfe3ee;
    color:#245329;
    box-shadow:0 3px 7px rgba(36,83,41,.2), inset 0 2px 3px rgba(255,255,255,.8);
}
body .beranda aside.rank a.juara b { background:linear-gradient(135deg, #dff3a0, #a0be30); }

body .beranda aside.rank .judul { flex:1; min-width:0; font-weight:bold; overflow-wrap:anywhere; }
body .beranda aside.rank small { display:block; font-weight:normal; color:#4d6a4f; }

/* nilai bintang jadi label kecil */
body .beranda aside.rank a > span:last-child {
    padding:4px 10px;
    border-radius:20px;
    background:#e3f4bd;
    font-size:13px;
    white-space:nowrap;
}

body .beranda aside.rank > small { padding:0 6px 6px; }

.samping { flex:0 0 230px; align-self:stretch; min-height:75vh; background:#b0d5e8; padding:20px; box-sizing:border-box; }
.samping a { display:block; padding:18px 0; font-size:18px; border-bottom:1px solid #e4f1f8; text-decoration:none; color:#2f3b2f; }

@media (max-width:900px) {
    .samping { display:none; }
    .beranda { padding:0 16px; }
    body .beranda aside.rank { flex:1 1 100%; max-width:none; }
}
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

</div><!-- tutup .isi -->
</div><!-- tutup .beranda -->

<?php include 'footer.php'; ?>
