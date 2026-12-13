<?php
// Hapus sesi login lalu arahkan kembali ke halaman masuk dengan pesan info.
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

logout_user();
start_secure_session();
redirect_with_flash('login.php', 'info', 'Anda telah keluar dari sesi SponSort.');
