<?php
/**
 * Contoh konfigurasi lokal SponSort.
 * Salin berkas ini menjadi includes/config.local.php lalu sesuaikan nilai lokal Anda.
 * Jangan pernah meng-commit includes/config.local.php atau kunci rahasia produksi ke Git.
 */

// Kunci enkripsi server-side (AES-256-GCM) untuk pesan Discussion Room.
// Ganti dengan string acak yang kuat untuk deployment baru.
define('CHAT_ENC_KEY', 'ganti-dengan-kunci-rahasia-acak-minimal-32-karakter');

// Opsional: override kredensial MySQL/MariaDB lokal apabila berbeda dari default XAMPP.
// define('DB_HOST', '127.0.0.1');
// define('DB_PORT', 3306);
// define('DB_USER', 'root');
// define('DB_PASS', '');
// define('DB_NAME', 'sponsort_db');
