<?php
include 'koneksi.php';
cek_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = (int)($_POST['id'] ?? 0);
    $u   = (int)$_SESSION['uid'];

    // Pindahkan isinya ke "Tanpa folder"
    $st = $db->prepare("UPDATE bookmark SET folder_id=NULL WHERE folder_id=? AND user_id=?");
    $st->bind_param("ii", $fid, $u);
    $st->execute();

    // Hapus folder milik sendiri
    $st = $db->prepare("DELETE FROM folder WHERE id=? AND user_id=?");
    $st->bind_param("ii", $fid, $u);
    $st->execute();
}

header("Location: catatan_saya.php?tab=bookmark");
exit;