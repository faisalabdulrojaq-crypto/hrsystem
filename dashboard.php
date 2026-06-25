<?php
// ============================================================
//  dashboard.php  — Halaman utama setelah login
// ============================================================
require_once __DIR__ . '/cek_login.php';

$db   = koneksi();
$role = $_SESSION['role'];
$nama = $_SESSION['username'];

function db_scalar(PDO $db, string $sql, $default = 0) {
    try {
        $value = $db->query($sql)->fetchColumn();
        return $value === false ? $default : $value;
    } catch (Throwable $e) {
        return $default;
    }
}

function db_rows(PDO $db, string $sql): array {
    try {
        $rows = $db->query($sql)->fetchAll();
        return is_array($rows) ? $rows : [];
    } catch (Throwable $e) {
        return [];
    }
}

// ---------- Ambil statistik untuk kartu ringkasan ----------
// Total karyawan aktif
$total_karyawan = db_scalar($db, "SELECT COUNT(*) FROM employees");

// Hadir hari ini
$hadir_hari_ini = db_scalar(
    $db,
    "SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status_kehadiran = 'Hadir'"
);

// Pengajuan cuti menunggu persetujuan
$cuti_pending = db_scalar(
    $db,
    "SELECT COUNT(*) FROM cuti_izin WHERE status_approval = 'Menunggu'"
);

// Total beban gaji bulan ini
$total_gaji = db_scalar(
    $db,
    "SELECT COALESCE(SUM(gaji_bersih),0) FROM v_gaji_bersih"
);

// 5 karyawan terbaru
$karyawan_baru = db_rows(
    $db,
    "SELECT NIK, nama_lengkap, nama_jabatan, nama_departemen, tgl_gabung
     FROM v_karyawan_lengkap
     ORDER BY tgl_gabung DESC LIMIT 5"
);

// Rekap absensi bulan ini (top 5)
$rekap_absensi = db_rows(
    $db,
    "SELECT nama_lengkap, hadir, alfa, cuti, izin
     FROM v_absensi_bulan_ini
     ORDER BY alfa DESC LIMIT 5"
);

// Cuti menunggu persetujuan
$cuti_list = db_rows(
    $db,
    "SELECT c.id_cuti, e.nama_lengkap, c.jenis_cuti_izin, c.tanggal_mulai,
            c.tanggal_selesai, c.alasan
     FROM cuti_izin c
     JOIN employees e ON c.NIK = e.NIK
     WHERE c.status_approval = 'Menunggu'
     ORDER BY c.tgl_pengajuan ASC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Sistem PT. Tugas KBD</title>
  <style>
    /* ===================== RESET & BASE ===================== */
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    :root {
      --bg:       #0f172a;
      --panel:    #1e293b;
      --border:   #334155;
      --text:     #e2e8f0;
      --muted:    #94a3b8;
      --accent:   #38bdf8;
      --green:    #22c55e;
      --red:      #ef4444;
      --yellow:   #facc15;
      --sidebar-w: 220px;
    }
    body {
      font-family: 'Segoe UI', system-ui, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      display: flex;
    }

    /* ===================== SIDEBAR ========================= */
    .sidebar {
      width: var(--sidebar-w);
      background: var(--panel);
      border-right: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      padding: 1.5rem 0;
      position: fixed;
      top: 0; left: 0; bottom: 0;
      overflow-y: auto;
    }
    .sidebar-logo {
      padding: 0 1.25rem 1.5rem;
      border-bottom: 1px solid var(--border);
      font-size: 1.1rem;
      font-weight: 700;
      color: var(--accent);
    }
    .sidebar-logo span { font-size: .7rem; color: var(--muted); display: block; font-weight: 400; margin-top: .15rem; }
    .nav-group { padding: 1rem 0 .5rem; }
    .nav-label {
      font-size: .65rem;
      text-transform: uppercase;
      letter-spacing: .1em;
      color: var(--muted);
      padding: 0 1.25rem .4rem;
    }
    .nav-item {
      display: flex;
      align-items: center;
      gap: .65rem;
      padding: .55rem 1.25rem;
      color: var(--muted);
      text-decoration: none;
      font-size: .88rem;
      border-left: 3px solid transparent;
      transition: all .15s;
    }
    .nav-item:hover, .nav-item.active {
      color: var(--text);
      background: rgba(56,189,248,.07);
      border-left-color: var(--accent);
    }
    .nav-icon { font-size: 1rem; width: 1.2rem; text-align: center; }
    .sidebar-footer {
      margin-top: auto;
      padding: 1rem 1.25rem;
      border-top: 1px solid var(--border);
    }
    .user-chip {
      display: flex;
      align-items: center;
      gap: .6rem;
      margin-bottom: .75rem;
    }
    .avatar {
      width: 32px; height: 32px;
      background: var(--accent);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-weight: 700; font-size: .8rem; color: var(--bg);
    }
    .user-info small { display: block; color: var(--muted); font-size: .7rem; }
    .btn-logout {
      display: block; width: 100%;
      padding: .45rem;
      background: rgba(239,68,68,.15);
      border: 1px solid rgba(239,68,68,.3);
      border-radius: 6px;
      color: #fca5a5;
      text-align: center;
      text-decoration: none;
      font-size: .82rem;
      transition: background .15s;
    }
    .btn-logout:hover { background: rgba(239,68,68,.25); }

    /* ===================== MAIN ========================== */
    .main {
      margin-left: var(--sidebar-w);
      flex: 1;
      padding: 2rem;
      max-width: calc(100% - var(--sidebar-w));
    }
    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.75rem;
    }
    .page-header h2 { font-size: 1.3rem; }
    .page-header p  { color: var(--muted); font-size: .85rem; margin-top: .2rem; }
    .badge-role {
      padding: .3rem .8rem;
      border-radius: 99px;
      font-size: .75rem;
      font-weight: 600;
      background: rgba(56,189,248,.15);
      color: var(--accent);
      border: 1px solid rgba(56,189,248,.3);
    }

    /* ===================== CARDS ========================= */
    .card-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 1rem;
      margin-bottom: 1.75rem;
    }
    .stat-card {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 1.25rem;
    }
    .stat-card .icon {
      font-size: 1.6rem;
      margin-bottom: .6rem;
    }
    .stat-card .value {
      font-size: 1.75rem;
      font-weight: 700;
      line-height: 1;
    }
    .stat-card .label {
      color: var(--muted);
      font-size: .78rem;
      margin-top: .3rem;
    }
    .stat-card.green  { border-top: 3px solid var(--green); }
    .stat-card.blue   { border-top: 3px solid var(--accent); }
    .stat-card.yellow { border-top: 3px solid var(--yellow); }
    .stat-card.red    { border-top: 3px solid var(--red); }

    /* ===================== TABLES ======================== */
    .section { margin-bottom: 1.75rem; }
    .section-title {
      font-size: 1rem;
      font-weight: 600;
      margin-bottom: .9rem;
      display: flex;
      align-items: center;
      gap: .5rem;
    }
    .panel {
      background: var(--panel);
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow: hidden;
    }
    table { width: 100%; border-collapse: collapse; font-size: .85rem; }
    thead { background: rgba(255,255,255,.03); }
    th {
      text-align: left;
      padding: .65rem 1rem;
      color: var(--muted);
      font-size: .75rem;
      text-transform: uppercase;
      letter-spacing: .06em;
      border-bottom: 1px solid var(--border);
    }
    td {
      padding: .65rem 1rem;
      border-bottom: 1px solid rgba(51,65,85,.5);
      vertical-align: middle;
    }
    tr:last-child td { border-bottom: none; }
    .pill {
      display: inline-block;
      padding: .2rem .6rem;
      border-radius: 99px;
      font-size: .7rem;
      font-weight: 600;
    }
    .pill-green  { background: rgba(34,197,94,.15);  color: #86efac; }
    .pill-yellow { background: rgba(250,204,21,.15); color: #fde047; }
    .pill-red    { background: rgba(239,68,68,.15);  color: #fca5a5; }
    .pill-blue   { background: rgba(56,189,248,.15); color: #7dd3fc; }

    /* Dua kolom tabel */
    .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    @media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } }

    /* Flash message */
    .flash-error {
      background: #450a0a;
      border: 1px solid #dc2626;
      color: #fca5a5;
      padding: .7rem 1rem;
      border-radius: 8px;
      margin-bottom: 1rem;
      font-size: .85rem;
    }
  </style>
</head>
<body>

<!-- ==================== SIDEBAR ========================= -->
<aside class="sidebar">
  <div class="sidebar-logo">
    🏢 Sistem PT. Tugas KBD
    <span>Manajemen Sumber Daya Manusia</span>
  </div>

  <nav>
    <div class="nav-group">
      <div class="nav-label">Menu Utama</div>
      <a href="dashboard.php" class="nav-item active">
        <span class="nav-icon">📊</span> Dashboard
      </a>
    </div>

    <?php if (boleh_akses('bisa_lihat_karyawan')): ?>
    <div class="nav-group">
      <div class="nav-label">SDM</div>
      <a href="modul/karyawan.php"  class="nav-item"><span class="nav-icon">👥</span> Karyawan</a>
      <a href="modul/departemen.php" class="nav-item"><span class="nav-icon">🏬</span> Departemen</a>
      <a href="modul/jabatan.php"   class="nav-item"><span class="nav-icon">🎖️</span> Jabatan</a>
    </div>
    <?php endif; ?>

    <div class="nav-group">
      <div class="nav-label">Kehadiran</div>
      <?php if (role_can_self_service() && boleh_akses('bisa_absen_harian')): ?>
      <a href="modul/apply_absensi.php" class="nav-item">
        <span class="nav-icon">📝</span> Absen Harian
      </a>
      <?php endif; ?>
      <a href="modul/absensi.php"  class="nav-item"><span class="nav-icon">🕐</span> Absensi</a>
      <a href="modul/cuti_izin.php" class="nav-item">
        <span class="nav-icon">🌴</span> Cuti & Izin
        <?php if ($cuti_pending > 0): ?>
          <span class="pill pill-yellow" style="margin-left:auto"><?= $cuti_pending ?></span>
        <?php endif; ?>
      </a>
    </div>

    <?php if (boleh_akses('bisa_lihat_gaji')): ?>
    <div class="nav-group">
      <div class="nav-label">Penggajian</div>
      <a href="modul/gaji.php"    class="nav-item"><span class="nav-icon">💰</span> Gaji Pokok</a>
      <a href="modul/payslip.php" class="nav-item"><span class="nav-icon">🧾</span> Slip Gaji</a>
      <a href="modul/potongan.php" class="nav-item"><span class="nav-icon">✂️</span> Potongan</a>
    </div>
    <?php endif; ?>

    <?php if (boleh_akses('bisa_lihat_laporan')): ?>
    <div class="nav-group">
      <div class="nav-label">Laporan</div>
      <a href="modul/laporan_absensi.php" class="nav-item"><span class="nav-icon">📋</span> Lap. Absensi</a>
      <a href="modul/laporan_gaji.php"    class="nav-item"><span class="nav-icon">📈</span> Lap. Gaji</a>
    </div>
    <?php endif; ?>

    <?php if ($role === 'super_admin'): ?>
    <div class="nav-group">
      <div class="nav-label">Sistem</div>
      <a href="modul/user.php"      class="nav-item"><span class="nav-icon">🔑</span> Pengguna</a>
      <a href="modul/hak_akses.php" class="nav-item"><span class="nav-icon">🛡️</span> Hak Akses</a>
    </div>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
      <div class="user-info">
        <strong><?= htmlspecialchars($nama) ?></strong>
        <small><?= ucfirst(str_replace('_', ' ', $role)) ?></small>
      </div>
    </div>
    <a href="logout.php" class="btn-logout">Keluar</a>
  </div>
</aside>

<!-- ==================== KONTEN UTAMA ==================== -->
<main class="main">

  <!-- Flash error -->
  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="flash-error"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>

  <div class="page-header">
    <div>
      <h2>Selamat datang, <?= htmlspecialchars($nama) ?> 👋</h2>
      <p><?= date('l, d F Y') ?> — Ringkasan Sistem PT. Tugas KBD</p>
    </div>
    <span class="badge-role"><?= ucfirst(str_replace('_', ' ', $role)) ?></span>
  </div>

  <!-- =========== KARTU STATISTIK =========== -->
  <div class="card-grid">
    <div class="stat-card blue">
      <div class="icon">👥</div>
      <div class="value"><?= number_format($total_karyawan) ?></div>
      <div class="label">Total Karyawan</div>
    </div>
    <div class="stat-card green">
      <div class="icon">✅</div>
      <div class="value"><?= number_format($hadir_hari_ini) ?></div>
      <div class="label">Hadir Hari Ini</div>
    </div>
    <div class="stat-card yellow">
      <div class="icon">⏳</div>
      <div class="value"><?= number_format($cuti_pending) ?></div>
      <div class="label">Cuti Menunggu</div>
    </div>
    <?php if (boleh_akses('bisa_lihat_gaji')): ?>
    <div class="stat-card red">
      <div class="icon">💰</div>
      <div class="value" style="font-size:1.2rem">
        Rp <?= number_format($total_gaji, 0, ',', '.') ?>
      </div>
      <div class="label">Total Beban Gaji</div>
    </div>
    <?php endif; ?>
  </div>

  <!-- =========== DUA KOLOM TABEL =========== -->
  <div class="two-col">

    <!-- Karyawan Terbaru -->
    <?php if (boleh_akses('bisa_lihat_karyawan')): ?>
    <div class="section">
      <div class="section-title">🆕 Karyawan Terbaru</div>
      <div class="panel">
        <table>
          <thead>
            <tr>
              <th>Nama</th>
              <th>Jabatan</th>
              <th>Bergabung</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($karyawan_baru as $k): ?>
            <tr>
              <td><?= htmlspecialchars($k['nama_lengkap']) ?></td>
              <td><span class="pill pill-blue"><?= htmlspecialchars($k['nama_jabatan'] ?? '-') ?></span></td>
              <td><?= date('d/m/Y', strtotime($k['tgl_gabung'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($karyawan_baru)): ?>
            <tr><td colspan="3" style="color:var(--muted);text-align:center">Belum ada data</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Rekap Absensi -->
    <div class="section">
      <div class="section-title">📅 Rekap Absensi Bulan Ini</div>
      <div class="panel">
        <table>
          <thead>
            <tr>
              <th>Karyawan</th>
              <th>Hadir</th>
              <th>Alfa</th>
              <th>Cuti/Izin</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rekap_absensi as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['nama_lengkap']) ?></td>
              <td><span class="pill pill-green"><?= $a['hadir'] ?></span></td>
              <td><span class="pill pill-red"><?= $a['alfa'] ?></span></td>
              <td><?= ($a['cuti'] + $a['izin']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rekap_absensi)): ?>
            <tr><td colspan="4" style="color:var(--muted);text-align:center">Belum ada data absensi</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div><!-- /two-col -->

  <!-- Cuti Menunggu Persetujuan -->
  <?php if (boleh_akses('bisa_approve_cuti') && !empty($cuti_list)): ?>
  <div class="section">
    <div class="section-title">🌴 Pengajuan Cuti Menunggu Persetujuan</div>
    <div class="panel">
      <table>
        <thead>
          <tr>
            <th>Karyawan</th>
            <th>Jenis</th>
            <th>Mulai</th>
            <th>Selesai</th>
            <th>Alasan</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cuti_list as $c): ?>
          <tr>
            <td><?= htmlspecialchars($c['nama_lengkap']) ?></td>
            <td><span class="pill pill-yellow"><?= htmlspecialchars($c['jenis_cuti_izin']) ?></span></td>
            <td><?= date('d/m/Y', strtotime($c['tanggal_mulai'])) ?></td>
            <td><?= date('d/m/Y', strtotime($c['tanggal_selesai'])) ?></td>
            <td><?= htmlspecialchars(substr($c['alasan'], 0, 40)) ?><?= strlen($c['alasan']) > 40 ? '…' : '' ?></td>
            <td>
              <a href="modul/approval_cuti.php?id=<?= $c['id_cuti'] ?>&aksi=setuju"
                 style="color:var(--green);font-size:.8rem;text-decoration:none">✔ Setuju</a>
              &nbsp;
              <a href="modul/approval_cuti.php?id=<?= $c['id_cuti'] ?>&aksi=tolak"
                 style="color:var(--red);font-size:.8rem;text-decoration:none">✘ Tolak</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>

</main>
</body>
</html>
