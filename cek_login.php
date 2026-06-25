<?php
// ============================================================
//  auth/cek_login.php
//  Include file ini di AWAL setiap halaman yang butuh login:
//    require_once __DIR__ . '/auth/cek_login.php';
// ============================================================

session_start();
require_once __DIR__ . '/database.php';

function app_url(string $path): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (substr($scriptDir, -6) === '/modul') {
        $scriptDir = substr($scriptDir, 0, -6);
    }

    $scriptDir = rtrim($scriptDir, '/');
    return $scriptDir . '/' . ltrim($path, '/');
}

// Kalau belum login, tendang ke halaman login
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . app_url('login.php'));
    exit;
}

/**
 * Cek apakah role aktif punya izin untuk kolom tertentu di tabel hak_akses
 * Contoh pemakaian: boleh_akses('bisa_edit_gaji')
 */
function boleh_akses(string $kolom): bool {
    $role = $_SESSION['role'] ?? 'karyawan';
    if ($role === 'super_admin') {
        return true;
    }
    $db   = koneksi();
    // Kolom sudah divalidasi manual — jangan taruh input user langsung di sini
    $kolom_izin = [
        'bisa_lihat_karyawan', 'bisa_edit_karyawan',
        'bisa_lihat_gaji',     'bisa_edit_gaji',
        'bisa_approve_cuti',   'bisa_lihat_laporan',
        'bisa_tambah_karyawan','bisa_hapus_karyawan',
        'bisa_ajukan_cuti',    'bisa_absen_harian',
    ];
    if (!in_array($kolom, $kolom_izin)) return false;

    $stmt = $db->prepare("SELECT `$kolom` FROM hak_akses WHERE role = :role LIMIT 1");
    $stmt->execute([':role' => $role]);
    $row = $stmt->fetch();
    return $row ? (bool)$row[$kolom] : false;
}

function role_is(string $targetRole): bool {
    return ($_SESSION['role'] ?? '') === $targetRole;
}

function role_is_admin_like(): bool {
    $role = $_SESSION['role'] ?? '';
    return in_array($role, ['super_admin', 'HR_manager'], true);
}

function role_can_self_service(): bool {
    return ($_SESSION['role'] ?? '') !== 'super_admin';
}

/**
 * Helper: redirect dengan pesan error jika tidak punya izin
 */
function wajib_akses(string $kolom): void {
    if (!boleh_akses($kolom)) {
        $_SESSION['flash_error'] = 'Anda tidak punya izin untuk halaman ini.';
        header('Location: ' . app_url('dashboard.php'));
        exit;
    }
}
