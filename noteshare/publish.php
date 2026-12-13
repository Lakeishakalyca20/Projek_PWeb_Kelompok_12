<?php
include 'koneksi.php';
cek_login();

$uid = $_SESSION['uid'];
$id  = (int)($_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $stmt = $db->prepare("UPDATE catatan SET status='publish' WHERE id=? AND user_id=? AND status='draft'");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
}

header("Location: catatan_saya.php?tab=upload");
exit;