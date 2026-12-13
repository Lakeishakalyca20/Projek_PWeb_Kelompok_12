<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NoteShare</title>
    <link rel="stylesheet" href="style.css">
    <script src="riwayat.js" defer></script>
</head>
<body>

<?php if (!isset($tanpa_menu)): ?>
    <?php
    // Jumlah catatan dengan diskusi baru (untuk bulatan biru)
    include_once 'notif.php';
    $jml_notif = (isset($_SESSION['uid']) && isset($db)) ? jumlah_notif($db, $_SESSION['uid']) : 0;
    ?>
    <header class="top">
        <a href="javascript:history.back()" class="back">←</a>
        <a href="beranda.php" class="brand">📒 NoteShare</a>
        <button class="burger" onclick="document.getElementById('menu').classList.toggle('buka')">☰<?php if ($jml_notif > 0): ?><span class="titik-notif" title="Ada notifikasi baru"></span><?php endif; ?></button>
    </header>

    <aside id="menu">
        <a href="beranda.php">🏠 Beranda</a>
        <a href="profil.php">👤 Profil</a>
        <a href="catatan_saya.php">📄 Catatan</a>
        <a href="notifikasi.php" class="menu-notif">🔔 Notifikasi<?php if ($jml_notif > 0): ?><span class="titik-notif" title="Ada notifikasi baru"></span><?php endif; ?></a>
        <a href="upload.php">⬆ Upload</a>
        <a href="logout.php">⎋ Log out</a>
    </aside>
<?php endif; ?>

<main>
