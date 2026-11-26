<?php
// ======================================================
// TOKOKITA - AUTHENTICATION SYSTEM
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sudahLogin(): bool
{
    return isset($_SESSION['admin_id'], $_SESSION['admin_role'])
        && (int) $_SESSION['admin_id'] > 0;
}

function roleLogin(): string
{
    return strtolower(trim((string)($_SESSION['admin_role'] ?? '')));
}

function idLogin(): int
{
    return (int)($_SESSION['admin_id'] ?? 0);
}

function namaLogin(): string
{
    return (string)($_SESSION['admin_nama'] ?? 'Pengguna');
}

// Setelah login: kirim ke index.php (router), yang memilih halaman awal sesuai role.
function arahkanSesuaiRole(): void
{
    wajibLogin();

    if (in_array(roleLogin(), ['admin', 'kasir', 'pelanggan'], true)) {
        header('Location: /tokoku/index.php');
        exit;
    }

    http_response_code(403);
    exit('Role akun tidak dikenali.');
}

function wajibLogin(): void
{
    if (!sudahLogin()) {
        header('Location: /tokoku/login.php');
        exit;
    }
}

function wajibRole(array $roles): void
{
    wajibLogin();

    $roles = array_map(
        static fn($role) => strtolower(trim((string)$role)),
        $roles
    );

    if (!in_array(roleLogin(), $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak. Anda tidak memiliki izin membuka halaman ini.');
    }
}

function hapusSessionLogin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}