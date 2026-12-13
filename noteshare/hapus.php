<?php
include 'koneksi.php';
cek_login();

$uid  = $_SESSION['uid'];
$id   = (int)($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$tab  = in_array($_POST['tab'] ?? '', ['draft', 'bookmark']) ? $_POST['tab'] : 'upload';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {

    if ($aksi === 'hapus_catatan') {
        // Pastikan catatan ini milik user yang login
        $stmt = $db->prepare("SELECT file, thumb FROM catatan WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
        $d = $stmt->get_result()->fetch_assoc();

        if ($d) {
            // Hapus file fisik catatan
            $path = __DIR__ . '/uploads/' . basename($d['file']);
            if (is_file($path)) {
                unlink($path);
            }

            // Hapus file thumbnail (kalau ada)
            if (!empty($d['thumb'])) {
                $path_t = __DIR__ . '/uploads/' . basename($d['thumb']);
                if (is_file($path_t)) {
                    unlink($path_t);
                }
            }

            // Hapus data yang terkait (tambahkan tabel lain jika ada, misal komentar/rating)
            $stmt = $db->prepare("DELETE FROM bookmark WHERE catatan_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            // Hapus catatan
            $stmt = $db->prepare("DELETE FROM catatan WHERE id=? AND user_id=?");
            $stmt->bind_param("ii", $id, $uid);
            $stmt->execute();
        }
    }

    if ($aksi === 'hapus_bookmark') {
        // Hanya melepas bookmark, catatan aslinya tetap ada
        $stmt = $db->prepare("DELETE FROM bookmark WHERE catatan_id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
    }
}

header("Location: catatan_saya.php?tab=" . $tab);
exit;
