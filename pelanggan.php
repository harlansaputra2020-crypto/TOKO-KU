
<?php
// ======================================================
// TOKOKITA - PENGALIH HALAMAN PELANGGAN
// ======================================================

require_once __DIR__ . '/config/auth.php';

wajibLogin();

$role = roleLogin();

if ($role === 'admin' || $role === 'kasir') {
    header('Location: /tokoku/index.php?page=pelanggan');
    exit;
}

if ($role === 'pelanggan') {
    header('Location: /tokoku/index.php');
    exit;
}

http_response_code(403);
exit('Role akun tidak dikenali.');
