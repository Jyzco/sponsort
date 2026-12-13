<?php
// Salin file ini menjadi includes/config.local.php lalu isi kunci acak (mis. bin2hex(random_bytes(32))).
// Mengubah CHAT_ENC_KEY membuat pesan contoh di database/sponsort_export.sql tidak bisa didekripsi.
define('CHAT_ENC_KEY', 'ganti-dengan-kunci-acak-yang-panjang');

// Opsional: isi jika pengaturan MySQL/MariaDB lokal berbeda dari default XAMPP.
// define('DB_HOST', '127.0.0.1');
// define('DB_PORT', 3306);
// define('DB_USER', 'root');
// define('DB_PASS', '');
// define('DB_NAME', 'sponsort_db');
