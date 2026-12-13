<?php
/*
 * Fungsi notifikasi diskusi.
 *
 * Aturan:
 * - Notifikasi muncul untuk catatan MILIK kita, atau catatan yang PERNAH KITA KOMENTARI.
 * - Dihitung "baru" kalau ada komentar/balasan dari ORANG LAIN yang masuk
 *   setelah terakhir kali kita membuka catatan itu.
 * - Membuka catatan (catatan.php?id=...) otomatis menandainya sudah dibaca.
 *
 * Semua fungsi dibungkus try/catch supaya website tetap jalan
 * walaupun tabel notif_baca belum dibuat.
 */

// Jumlah catatan yang punya diskusi baru (untuk bulatan biru di menu)
function jumlah_notif($db, $uid)
{
    $uid = (int)$uid;

    try {
        $st = $db->prepare(
            "SELECT COUNT(*) AS n
             FROM catatan c
             LEFT JOIN notif_baca nb ON nb.catatan_id=c.id AND nb.user_id=?
             WHERE (c.user_id=? OR c.id IN (SELECT catatan_id FROM komentar WHERE user_id=?))
               AND (c.status='publish' OR c.user_id=?)
               AND EXISTS (
                   SELECT 1 FROM komentar k
                   WHERE k.catatan_id=c.id AND k.user_id<>?
                     AND k.created_at > COALESCE(nb.dibaca_pada, c.created_at)
               )"
        );

        if (!$st) {
            return 0;
        }

        $st->bind_param("iiiii", $uid, $uid, $uid, $uid, $uid);
        $st->execute();
        $r = $st->get_result()->fetch_assoc();

        return (int)($r['n'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

// Daftar catatan yang punya diskusi, yang ada komentar baru ditaruh paling atas
function ambil_notif($db, $uid)
{
    $uid = (int)$uid;

    try {
        $st = $db->prepare(
            "SELECT c.id, c.judul,
                (SELECT COUNT(*) FROM komentar k
                  WHERE k.catatan_id=c.id AND k.user_id<>?
                    AND k.created_at > COALESCE(nb.dibaca_pada, c.created_at)) AS baru,
                (SELECT CONCAT(u.nama, ': ', LEFT(k.isi, 70))
                   FROM komentar k JOIN users u ON u.id=k.user_id
                  WHERE k.catatan_id=c.id AND k.user_id<>?
                  ORDER BY k.created_at DESC, k.id DESC LIMIT 1) AS cuplikan,
                (SELECT MAX(k.created_at) FROM komentar k WHERE k.catatan_id=c.id) AS terakhir
             FROM catatan c
             LEFT JOIN notif_baca nb ON nb.catatan_id=c.id AND nb.user_id=?
             WHERE (c.user_id=? OR c.id IN (SELECT catatan_id FROM komentar WHERE user_id=?))
               AND (c.status='publish' OR c.user_id=?)
               AND EXISTS (SELECT 1 FROM komentar kk WHERE kk.catatan_id=c.id)
             ORDER BY (baru > 0) DESC, terakhir DESC
             LIMIT 50"
        );

        if (!$st) {
            return [];
        }

        $st->bind_param("iiiiii", $uid, $uid, $uid, $uid, $uid, $uid);
        $st->execute();

        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

// Tandai catatan ini sudah dibaca oleh user (bulatan birunya hilang)
function tandai_dibaca($db, $uid, $catatan_id)
{
    $uid = (int)$uid;
    $catatan_id = (int)$catatan_id;

    try {
        $st = $db->prepare(
            "INSERT INTO notif_baca(user_id, catatan_id, dibaca_pada) VALUES(?, ?, NOW())
             ON DUPLICATE KEY UPDATE dibaca_pada = NOW()"
        );

        if ($st) {
            $st->bind_param("ii", $uid, $catatan_id);
            $st->execute();
        }
    } catch (Throwable $e) {
        // diam saja
    }
}
