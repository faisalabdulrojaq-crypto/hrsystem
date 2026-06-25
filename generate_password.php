<?php
// ============================================================
//  tools/generate_password.php
//  GUNAKAN HANYA SEKALI saat setup awal, lalu HAPUS file ini!
//  Buka di browser: http://localhost/hr/tools/generate_password.php
// ============================================================

// Daftar akun yang ingin dibuat
$akun = [
    ['username' => 'admin', 'password' => 'Admin@2024'],
    ['username' => 'budi',  'password' => 'Budi@2024'],
    ['username' => 'siti',  'password' => 'Siti@2024'],
    ['username' => 'agus',  'password' => 'Agus@2024'],
];

echo "<pre style='font-family:monospace;font-size:14px;background:#1e293b;color:#e2e8f0;padding:1.5rem;border-radius:8px'>";
echo "== Generator Hash Password BCRYPT ==\n";
echo "Salin query INSERT berikut ke MySQL:\n\n";

foreach ($akun as $a) {
    // PASSWORD_BCRYPT: algoritma yang kuat, tidak bisa di-reverse
    $hash = password_hash($a['password'], PASSWORD_BCRYPT);
    echo "-- Username: {$a['username']} | Password asli: {$a['password']}\n";
    echo "UPDATE user SET password = '$hash' WHERE username = '{$a['username']}';\n\n";
}

echo "\n== Cara verifikasi di PHP ==\n";
echo 'if (password_verify($input_dari_form, $hash_dari_database)) {' . "\n";
echo '    // Login berhasil' . "\n";
echo '}' . "\n";
echo "</pre>";

// ============================================================
// PENJELASAN SEDERHANA:
// 
// MD5  ❌  : "hello" → selalu 5d41402abc4b2a76b9719d911017c592
//             Bisa di-crack dengan tabel rainbow, tidak aman!
// 
// BCRYPT ✅ : "hello" → $2y$10$... (hash berbeda tiap kali!)
//             Sangat lambat untuk di-crack, aman untuk password.
//
// Cara simpan: password_hash('password_asli', PASSWORD_BCRYPT)
// Cara cek:    password_verify('input_user',   $hash_dari_db)
// ============================================================
