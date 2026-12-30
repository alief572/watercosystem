-- Umur password: kapan password user terakhir diganti (issue 1, password wajib ganti 3 bulan).
-- Semua user lama terisi waktu perintah ini dijalankan, jadi hitungan 3 bulan mulai dari hari itu.
-- WAJIB dijalankan sebelum kode barunya dipasang; tanpa kolom ini semua user tertahan di halaman ganti password.
ALTER TABLE users
  ADD COLUMN password_changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER password;
