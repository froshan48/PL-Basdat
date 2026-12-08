<?php
class Auth
{
    public static function login(string $username, string $password): bool
    {
        $u = Database::one(
            'SELECT u.*, p.nama_petugas FROM pengguna u LEFT JOIN petugas p ON p.id_petugas = u.id_petugas
             WHERE u.username = ? AND u.status_aktif = 1',
            [$username]
        );
        // verifikasi tetap dijalankan agar waktu respons seragam
        $hash = $u['password'] ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidi';
        if (!password_verify($password, $hash) || !$u) return false;

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$u['id_pengguna'],
            'username' => $u['username'],
            'role' => $u['role'],
            'id_petugas' => $u['id_petugas'],
            'nama' => $u['nama_petugas'] ?: ucfirst($u['username']),
        ];
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return isset($_SESSION['user']); }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function require(): void
    {
        if (!self::check()) redirect('admin/login.php');
    }

    public static function requireAdmin(): void
    {
        self::require();
        if (!self::isAdmin()) {
            flash('err', 'Menu ini hanya dapat diakses oleh admin.');
            redirect('admin/index.php');
        }
    }
}
