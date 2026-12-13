<?php
include 'koneksi.php';
cek_login();

$uid  = $_SESSION['uid'];
$aksi = $_POST['aksi'] ?? '';
$tab  = in_array($_POST['tab'] ?? '', ['draft', 'bookmark']) ? $_POST['tab'] : 'upload';

// hapus satu catatan milik user yang login, beserta filenya
function hapus_catatan($db, $id, $uid) {
    $stmt = $db->prepare("SELECT file, thumb FROM catatan WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $d = $stmt->get_result()->fetch_assoc();
    if (!$d) {
        return;   // bukan milik user ini
    }

    // Hapus data yang terkait (tambahkan tabel lain jika ada, misal komentar/rating)
    $stmt = $db->prepare("DELETE FROM bookmark WHERE catatan_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt = $db->prepare("DELETE FROM catatan WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();

    foreach ([$d['file'], $d['thumb']] as $nama) {
        if (!empty($nama)) {
            $path = __DIR__ . '/uploads/' . basename($nama);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!empty($_POST['semua'])) {
        // ambil semua id di tab yang sedang dibuka
        if ($tab === 'bookmark') {
            $stmt = $db->prepare("SELECT catatan_id AS id FROM bookmark WHERE user_id=?");
            $stmt->bind_param("i", $uid);
        } else {
            $status = $tab === 'draft' ? 'draft' : 'publish';
            $stmt = $db->prepare("SELECT id FROM catatan WHERE user_id=? AND status=?");
            $stmt->bind_param("is", $uid, $status);
        }
        $stmt->execute();
        $ids = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
    } else {
        // banyak (ids[]) atau satu (id) dari menu titik tiga
        $ids = isset($_POST['ids']) ? (array)$_POST['ids'] : [$_POST['id'] ?? 0];
    }

    foreach ($ids as $id) {
        $id = (int)$id;
        if ($id <= 0) {
            continue;
        }

        if ($aksi === 'hapus_catatan') {
            hapus_catatan($db, $id, $uid);
        }

        if ($aksi === 'hapus_bookmark') {
            // Hanya melepas bookmark, catatan aslinya tetap ada
            $stmt = $db->prepare("DELETE FROM bookmark WHERE catatan_id=? AND user_id=?");
            $stmt->bind_param("ii", $id, $uid);
            $stmt->execute();
        }
    }
}

header("Location: catatan_saya.php?tab=" . $tab);
exit;
