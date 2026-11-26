<?php
/**
 * Login sederhana berbasis session PHP.
 * Dipakai oleh index.php (halaman) dan api.php (data).
 */
$config = require __DIR__ . '/config.php';

session_name('mc_session');
session_start();

function mc_is_logged_in(array $config): bool {
    if (($config['password'] ?? '') === '') return true;      // password dimatikan
    return !empty($_SESSION['mc_ok']);
}

// Proses form login
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
    if (hash_equals((string)$config['password'], (string)$_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['mc_ok'] = true;
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
    $login_error = 'Password salah.';
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}
