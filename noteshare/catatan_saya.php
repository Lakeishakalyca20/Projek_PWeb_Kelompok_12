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

include 'header.php';
?>

<h2>Catatan</h2>

<div class="tabs">
    <?php foreach (['upload', 'draft', 'bookmark'] as $t): ?>
        <a href="?tab=<?= $t ?>" class="<?= $t == $tab ? 'on' : '' ?>"><?= ucfirst($t) ?></a>
    <?php endforeach; ?>
</div>

<div class="box">
    <div class="grid">
    <?php while ($r = $data->fetch_assoc()): ?>
        <div class="kartu-wrap">
            <?php kartu($r, $db); ?>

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
                        <input type="hidden" name="aksi"
                               value="<?= $tab == 'bookmark' ? 'hapus_bookmark' : 'hapus_catatan' ?>">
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
</script>
<?php include 'footer.php'; ?>
