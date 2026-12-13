<?php
include 'koneksi.php';
cek_login();
include 'kartu.php';

$uid = $_SESSION['uid'];
$tab = in_array($_GET['tab'] ?? '', ['draft', 'bookmark']) ? $_GET['tab'] : 'upload';
$aksi = $tab == 'bookmark' ? 'hapus_bookmark' : 'hapus_catatan';

// Folder bookmark. null = tampilkan daftar folder, 0 = tanpa folder, >0 = id folder
$folder_dipilih = null;
$nama_folder = '';
$daftar_folder = [];
$jml_tanpa_folder = 0;

if ($tab == 'bookmark') {
    if (isset($_GET['folder'])) {
        $folder_dipilih = (int)$_GET['folder'];

        if ($folder_dipilih > 0) {
            $fs = $db->prepare("SELECT nama FROM folder WHERE id=? AND user_id=?");
            $fs->bind_param("ii", $folder_dipilih, $uid);
            $fs->execute();
            $fr = $fs->get_result()->fetch_assoc();
            if (!$fr) {
                header("Location: catatan_saya.php?tab=bookmark");
                exit;
            }
            $nama_folder = $fr['nama'];
        } else {
            $nama_folder = 'Tanpa folder';
        }
    } else {
        // Daftar folder + jumlah catatan + warna
        $fl = $db->prepare(
            "SELECT f.id, f.nama, f.warna, COUNT(b.catatan_id) jml
             FROM folder f
             LEFT JOIN bookmark b ON b.folder_id=f.id AND b.user_id=f.user_id
             WHERE f.user_id=?
             GROUP BY f.id, f.nama, f.warna
             ORDER BY f.nama"
        );
        $fl->bind_param("i", $uid);
        $fl->execute();
        $daftar_folder = $fl->get_result()->fetch_all(MYSQLI_ASSOC);

        $tf = $db->prepare(
            "SELECT COUNT(*) n FROM bookmark b
             JOIN catatan c ON c.id=b.catatan_id
             WHERE b.user_id=? AND b.folder_id IS NULL AND c.status='publish'"
        );
        $tf->bind_param("i", $uid);
        $tf->execute();
        $jml_tanpa_folder = (int)$tf->get_result()->fetch_assoc()['n'];
    }
}

$w = [
    "upload"   => "c.user_id=? AND c.status='publish'",
    "draft"    => "c.user_id=? AND c.status='draft'",
    "bookmark" => "c.status='publish' AND c.id IN (SELECT catatan_id FROM bookmark WHERE user_id=?)",
];

// Ambil catatan (kecuali di tab Bookmark yang sedang menampilkan daftar folder)
$data = null;
if ($tab == 'bookmark' && $folder_dipilih !== null) {
    if ($folder_dipilih > 0) {
        $where = "c.status='publish' AND c.id IN (SELECT catatan_id FROM bookmark WHERE user_id=? AND folder_id=?)";
        $data = ambil_catatan($db, $where, "c.created_at DESC", 50, "ii", [$uid, $folder_dipilih]);
    } else {
        $where = "c.status='publish' AND c.id IN (SELECT catatan_id FROM bookmark WHERE user_id=? AND folder_id IS NULL)";
        $data = ambil_catatan($db, $where, "c.created_at DESC", 50, "i", [$uid]);
    }
} elseif ($tab != 'bookmark') {
    $data = ambil_catatan($db, $w[$tab], "c.created_at DESC", 50, "i", [$uid]);
}

include 'header.php';
?>

<style>
    .map { display:block; position:relative; height:170px; text-decoration:none; color:#45483f; text-align:center; }
    .map i { position:absolute; display:block; }
    .map .belakang { inset:14px 8px 0; border-radius:6px 18px 18px 18px;
        background:color-mix(in srgb, var(--w) 75%, white); }
    .map .belakang::before { content:""; position:absolute; top:-12px; left:0;
        width:42%; height:14px; border-radius:12px 12px 0 0; background:inherit; }
    .map .kertas { left:24px; right:24px; top:28px; height:90px; border-radius:10px;
        background:#fff; transform:rotate(-3deg); box-shadow:0 2px 8px rgba(0,0,0,.08); }
    .map .depan { position:absolute; left:0; right:0; bottom:0; height:112px;
        display:flex; flex-direction:column; justify-content:center; align-items:center;
        border-radius:18px; border:1px solid rgba(255,255,255,.8);
        background:color-mix(in srgb, color-mix(in srgb, var(--w) 45%, white) 80%, transparent);
        backdrop-filter:blur(5px); box-shadow:0 8px 18px rgba(80,80,60,.12); }
    .map b { font-size:20px; }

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

<?php if ($tab == 'bookmark' && $folder_dipilih === null): ?>

    <!-- Daftar folder (bentuk map) -->
    <div class="grid">
        <?php foreach ($daftar_folder as $f): ?>
            <?php $wr = preg_match('/^#[0-9a-fA-F]{6}$/', $f['warna'] ?? '') ? $f['warna'] : '#f6d77a'; ?>
            <div class="kartu-wrap">
                <a class="map" style="--w:<?= $wr ?>" href="?tab=bookmark&folder=<?= (int)$f['id'] ?>">
                    <i class="belakang"></i>
                    <i class="kertas"></i>
                    <span class="depan">
                        <b><?= e($f['nama']) ?></b>
                        <small><?= (int)$f['jml'] ?> catatan</small>
                    </span>
                </a>

                <div class="menu-titik">
                    <button type="button" class="btn-titik" onclick="toggleMenu(this)">⋮</button>
                    <div class="menu-isi">
                        <form method="post" action="hapus_folder.php"
                              onsubmit="return confirm('Hapus folder ini? Catatannya pindah ke Tanpa folder.')">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <button type="submit">🗑 Hapus folder</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($jml_tanpa_folder > 0): ?>
            <a class="map" style="--w:#cfd3c8" href="?tab=bookmark&folder=0">
                <i class="belakang"></i>
                <i class="kertas"></i>
                <span class="depan">
                    <b>Tanpa folder</b>
                    <small><?= $jml_tanpa_folder ?> catatan</small>
                </span>
            </a>
        <?php endif; ?>
    </div>

    <?php if (!$daftar_folder && $jml_tanpa_folder == 0): ?>
        <p>Belum ada catatan yang disimpan.</p>
    <?php endif; ?>

<?php else: ?>

    <?php if ($tab == 'bookmark'): ?>
        <p>
            <a href="?tab=bookmark">← Semua folder</a>
            &nbsp;·&nbsp; <b><?= e($nama_folder) ?></b>
        </p>
    <?php endif; ?>

    <?php if ($data->num_rows > 0): ?>
        <form method="post" action="hapus.php" id="formPilih" class="toolbar">
            <input type="hidden" name="aksi" value="<?= $aksi ?>">
            <input type="hidden" name="tab" value="<?= $tab ?>">

            <label><input type="checkbox" id="pilihSemua"> Pilih semua</label>

            <button type="submit" id="hapusPilih" disabled
                    onclick="return confirm('Hapus catatan yang dipilih?')">
                Hapus yang dipilih (<span id="jumlah">0</span>)
            </button>

            <?php if ($tab != 'bookmark'): ?>
                <button type="submit" name="semua" value="1" class="bahaya"
                        onclick="return confirm('Hapus SEMUA di tab <?= ucfirst($tab) ?>? Tidak bisa dibatalkan.')">
                    Hapus semua
                </button>
            <?php endif; ?>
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