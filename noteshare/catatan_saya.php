<?php
include 'koneksi.php';
cek_login();
include 'kartu.php';

$uid = $_SESSION['uid'];
$tab = in_array($_GET['tab'] ?? '', ['draft', 'bookmark']) ? $_GET['tab'] : 'upload';

$w = [
    "upload"   => "c.user_id=? AND c.status='publish'",
    "draft"    => "c.user_id=? AND c.status='draft'",
    "bookmark" => "c.status='publish' AND c.id IN (SELECT catatan_id FROM bookmark WHERE user_id=?)",
];

$data = ambil_catatan($db, $w[$tab], "c.created_at DESC", 50, "i", [$uid]);
$aksi = $tab == 'bookmark' ? 'hapus_bookmark' : 'hapus_catatan';

include 'header.php';
?>

<style>
.toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:14px; }
.toolbar label { display:flex; gap:8px; align-items:center; margin:0 auto 0 0; cursor:pointer; }
.toolbar button { margin:0; }
.toolbar button:disabled { opacity:.45; cursor:not-allowed; }
.toolbar .bahaya, .toolbar .bahaya:hover { background:#b00020; }
.toolbar input, input.pilih-kartu { width:20px; height:20px; padding:0; margin:0; accent-color:#4f7a1b; box-shadow:none; cursor:pointer; }
input.pilih-kartu { position:absolute; top:18px; left:18px; z-index:5; }
.kartu-wrap:has(.pilih-kartu:checked) .kartu { border-color:#4f7a1b; outline:3px solid #a0be30; }
</style>

<h2>Catatan</h2>

<div class="tabs">
    <?php foreach (['upload', 'draft', 'bookmark'] as $t): ?>
        <a href="?tab=<?= $t ?>" class="<?= $t == $tab ? 'on' : '' ?>"><?= ucfirst($t) ?></a>
    <?php endforeach; ?>
</div>

<div class="box">
    <?php if ($data->num_rows > 0): ?>
    <form method="post" action="hapus.php" id="formPilih" class="toolbar">
        <input type="hidden" name="aksi" value="<?= $aksi ?>">
        <input type="hidden" name="tab" value="<?= $tab ?>">

        <label><input type="checkbox" id="pilihSemua"> Pilih semua</label>

        <button type="submit" id="hapusPilih" disabled
                onclick="return confirm('Hapus catatan yang dipilih?')">
            Hapus yang dipilih (<span id="jumlah">0</span>)
        </button>

        <button type="submit" name="semua" value="1" class="bahaya"
                onclick="return confirm('Hapus SEMUA di tab <?= ucfirst($tab) ?>? Tidak bisa dibatalkan.')">
            Hapus semua
        </button>
    </form>
    <?php endif; ?>

    <div class="grid">
    <?php while ($r = $data->fetch_assoc()): ?>
        <div class="kartu-wrap">
            <?php kartu($r, $db); ?>

            <input type="checkbox" class="pilih-kartu" name="ids[]" form="formPilih"
                   value="<?= (int)$r['id'] ?>" aria-label="Pilih catatan">

            <div class="menu-titik">
                <button type="button" class="btn-titik" onclick="toggleMenu(this)">⋮</button>
                <div class="menu-isi">

                    <?php if ($tab == 'draft'): ?>
                        <form method="post" action="publish.php"
                              onsubmit="return confirm('Publikasikan catatan ini?')">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="aksi-publish">Publish</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="hapus.php"
                          onsubmit="return confirm('Yakin ingin menghapus?')">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="aksi" value="<?= $aksi ?>">
                        <input type="hidden" name="tab" value="<?= $tab ?>">
                        <button type="submit">
                            <?= $tab == 'bookmark' ? 'Hapus dari bookmark' : '🗑 Hapus' ?>
                        </button>
                    </form>

                </div>
            </div>
        </div>
    <?php endwhile; ?>
    </div>

    <?php if ($data->num_rows == 0): ?>
        <p>Belum ada catatan di sini.</p>
    <?php endif; ?>
</div>
<script>
    function toggleMenu(btn) {
        document.querySelectorAll('.menu-isi.show').forEach(m => {
            if (m !== btn.nextElementSibling) m.classList.remove('show');
        });
        btn.nextElementSibling.classList.toggle('show');
    }
    document.addEventListener('click', e => {
        if (!e.target.closest('.menu-titik')) {
            document.querySelectorAll('.menu-isi.show').forEach(m => m.classList.remove('show'));
        }
    });

    // pilih banyak
    const semua = document.getElementById('pilihSemua');
    const kotak = document.querySelectorAll('.pilih-kartu');

    function hitung() {
        const n = document.querySelectorAll('.pilih-kartu:checked').length;
        document.getElementById('jumlah').textContent = n;
        document.getElementById('hapusPilih').disabled = n === 0;
        semua.checked = n === kotak.length;
    }
    if (semua) {
        semua.addEventListener('change', () => {
            kotak.forEach(k => k.checked = semua.checked);
            hitung();
        });
        kotak.forEach(k => k.addEventListener('change', hitung));
        hitung();
    }
</script>
<?php include 'footer.php'; ?>
