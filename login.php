<?php
// ============================================================
//  auth/login.php
//  Sistem Login Aman — TANPA MD5, menggunakan BCRYPT
//  Cara kerja mudah:
//    - Simpan password  : password_hash('rahasia', PASSWORD_BCRYPT)
//    - Cek password     : password_verify('input_user', $hash_dari_db)
// ============================================================

session_start();
require_once __DIR__ . '/database.php';

// ---------------------------------------------------------------
// Jika sudah login, langsung ke dashboard
// ---------------------------------------------------------------
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// ---------------------------------------------------------------
// Proses ketika form dikirim (method POST)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validasi input tidak kosong
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {

        $db  = koneksi();
        $sql = "SELECT id, username, password, role, aktif, NIK
                FROM user
                WHERE username = :username
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        // -------------------------------------------------------
        // password_verify() membandingkan input dengan hash BCRYPT
        // Sangat mudah: return true/false saja
        // -------------------------------------------------------
        if ($user && $user['aktif'] == 1 && password_verify($password, $user['password'])) {

            // Login berhasil — simpan data ke session
            session_regenerate_id(true);    // cegah session fixation
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['NIK']      = $user['NIK'];

            header('Location: dashboard.php');
            exit;

        } else {
            // Pesan error sengaja dibuat umum (tidak beritahu mana yang salah)
            $error = 'Username atau password salah, atau akun tidak aktif.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Sistem HR</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #0f172a;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 2.5rem;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 20px 40px rgba(0,0,0,.4);
    }
    .logo {
      text-align: center;
      margin-bottom: 2rem;
    }
    .logo h1 { color: #38bdf8; font-size: 1.5rem; }
    .logo p  { color: #64748b; font-size: .85rem; margin-top: .25rem; }
    label {
      display: block;
      color: #94a3b8;
      font-size: .85rem;
      margin-bottom: .4rem;
    }
    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: .7rem 1rem;
      background: #0f172a;
      border: 1px solid #334155;
      border-radius: 8px;
      color: #e2e8f0;
      font-size: .95rem;
      margin-bottom: 1.2rem;
      transition: border-color .2s;
    }
    input:focus { outline: none; border-color: #38bdf8; }
    button {
      width: 100%;
      padding: .8rem;
      background: #0284c7;
      border: none;
      border-radius: 8px;
      color: #fff;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background .2s;
    }
    button:hover { background: #0369a1; }
    .alert {
      background: #450a0a;
      border: 1px solid #dc2626;
      color: #fca5a5;
      padding: .7rem 1rem;
      border-radius: 8px;
      font-size: .85rem;
      margin-bottom: 1.2rem;
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">
      <h1>🏢 Sistem PT. Tugas KBD</h1>
      <p>Masukan ID anda</p>
    </div>

    <?php if ($error): ?>
      <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <label for="username">ID</label>
      <input type="text" id="username" name="username"
             value="<?= htmlspecialchars($username ?? '') ?>"
             placeholder="Masukkan ID Anda" required autocomplete="username">

      <label for="password">Password</label>
      <input type="password" id="password" name="password"
             placeholder="Masukkan password" required autocomplete="current-password">

      <button type="submit">Masuk</button>
    </form>
  </div>
</body>
</html>