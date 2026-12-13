-- Jalankan SEKALI di phpMyAdmin (database noteshare > tab SQL > Go)
CREATE TABLE IF NOT EXISTS notif_baca (
  user_id INT NOT NULL,
  catatan_id INT NOT NULL,
  dibaca_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, catatan_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (catatan_id) REFERENCES catatan(id) ON DELETE CASCADE
);

-- Anggap diskusi yang sudah ada sebelum fitur ini = sudah dibaca,
-- supaya bulatan biru tidak muncul untuk komentar lama.
INSERT IGNORE INTO notif_baca (user_id, catatan_id, dibaca_pada)
SELECT DISTINCT user_id, catatan_id, NOW() FROM komentar;

INSERT IGNORE INTO notif_baca (user_id, catatan_id, dibaca_pada)
SELECT user_id, id, NOW() FROM catatan;
