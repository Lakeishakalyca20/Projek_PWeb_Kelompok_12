<?php
include 'koneksi.php';
cek_login();
include_once 'notif.php';

$uid = (int)$_SESSION['uid'];
$daftar = ambil_notif($db, $uid);

include 'header.php';
?>

<h2>🔔 Notifikasi</h2>
<p class="meta">Diskusi di catatanmu dan di catatan yang pernah kamu komentari.</p>

<div class="box notif-daftar">
    <?php if (!$daftar): ?>
        <p>Belum ada diskusi. Coba komentari sebuah catatan atau tunggu ada yang mengomentari catatanmu.</p>
    <?php endif; ?>

    <?php foreach ($daftar as $n): ?>
        <?php $baru = (int)$n['baru']; ?>
        <a class="notif-item <?= $baru > 0 ? 'baru' : '' ?>" href="catatan.php?id=<?= (int)$n['id'] ?>">
            <span class="notif-isi">
                <b><?= e($n['judul']) ?></b>
                <?php if (!empty($n['cuplikan'])): ?>
                    <small><?= e($n['cuplikan']) ?></small>
                <?php endif; ?>
                <small class="notif-waktu">
                    Aktivitas terakhir <?= e(date('d/m/Y H:i', strtotime($n['terakhir']))) ?>
                </small>
            </span>

            <?php if ($baru > 0): ?>
                <span class="notif-jml"><?= $baru ?> baru</span>
                <span class="titik-notif" title="Ada diskusi baru"></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
