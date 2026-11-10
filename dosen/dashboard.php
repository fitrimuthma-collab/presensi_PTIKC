<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya dosen yang bisa masuk
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Cari ID dosen berdasarkan akun yang sedang login
$stmt_dosen = mysqli_prepare(
    $koneksi,
    "SELECT id_dosen FROM dosen WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt_dosen, "i", $id_user);
mysqli_stmt_execute($stmt_dosen);
$hasil_dosen = mysqli_stmt_get_result($stmt_dosen);

if (mysqli_num_rows($hasil_dosen) == 0) {
    die("Data dosen tidak ditemukan. Hubungi admin.");
}

$data_dosen = mysqli_fetch_assoc($hasil_dosen);
$id_dosen = $data_dosen['id_dosen'];

// Ambil jadwal milik dosen yang sedang login
$stmt_jadwal = mysqli_prepare(
    $koneksi,
    "SELECT
        jadwal.id_jadwal,
        mata_kuliah.kode_mk,
        mata_kuliah.nama_mk,
        jadwal.hari,
        jadwal.jam_mulai,
        jadwal.jam_selesai,
        jadwal.ruang,
        jadwal.kelas
     FROM jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     WHERE jadwal.id_dosen = ?
     ORDER BY
        FIELD(jadwal.hari,
            'Senin', 'Selasa', 'Rabu',
            'Kamis', 'Jumat', 'Sabtu', 'Minggu'
        ),
        jadwal.jam_mulai ASC"
);

mysqli_stmt_bind_param($stmt_jadwal, "i", $id_dosen);
mysqli_stmt_execute($stmt_jadwal);
$query_jadwal = mysqli_stmt_get_result($stmt_jadwal);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #cbb9c9;
            color: #59485e;
            min-height: 100vh;
            padding: 30px;
        }

        .dashboard {
            display: flex;
            max-width: 1350px;
            min-height: 680px;
            margin: auto;
            background: #f8f0e8;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(75, 48, 75, 0.12);
        }

        /* SIDEBAR */
        .sidebar {
            width: 235px;
            flex-shrink: 0;
            background: #e9dddc;
            padding: 30px 22px;
            display: flex;
            flex-direction: column;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: #604c64;
            margin-bottom: 35px;
        }

        .profile {
            margin-bottom: 35px;
        }

       .avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #e8dce7;
    overflow: hidden;
    margin-bottom: 10px;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

        .profile strong {
            display: block;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .profile small {
            color: #887b89;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .menu a {
            text-decoration: none;
            color: #65566a;
            padding: 13px 12px;
            border-radius: 12px;
            font-size: 14px;
            transition: 0.2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #f8f0e8;
            color: #674b70;
        }

        .logout {
            margin-top: auto;
            padding-top: 30px;
        }

        .logout a {
            text-decoration: none;
            color: #8b5d70;
            font-size: 14px;
            padding: 12px;
            display: block;
        }

        /* KONTEN UTAMA */
        .main-content {
            flex: 1;
            min-width: 0;
            padding: 38px;
        }

        .topbar {
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #59445f;
        }

        .topbar p {
            color: #928394;
            font-size: 13px;
            margin-top: 8px;
        }

        .welcome {
            background: #e8dce7;
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 28px;
        }

        .welcome h2 {
            font-size: 21px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #796d7e;
            font-size: 14px;
            line-height: 1.6;
        }

        .quick-menu {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .quick-card {
            display: block;
            text-decoration: none;
            background: #e5d5e3;
            color: #5d4964;
            padding: 22px;
            border-radius: 16px;
            transition: 0.2s;
        }

        .quick-card:hover {
            transform: translateY(-4px);
            background: #d9c5d8;
        }

        .quick-card .icon {
            font-size: 26px;
            margin-bottom: 12px;
        }

        .quick-card h3 {
            font-size: 15px;
            margin-bottom: 7px;
        }

        .quick-card p {
            color: #85758a;
            font-size: 12px;
            line-height: 1.5;
        }

        .section-title {
            font-size: 18px;
            margin-bottom: 16px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: #fffaf5;
            border-radius: 16px;
            padding: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 850px;
        }

        th {
            background: #e9dddc;
            color: #65536b;
            padding: 14px 12px;
            text-align: left;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee4eb;
            color: #6e6172;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .action-button {
            display: inline-block;
            text-decoration: none;
            background: #806786;
            color: white;
            padding: 9px 13px;
            border-radius: 9px;
            font-size: 12px;
            white-space: nowrap;
            transition: 0.2s;
        }

        .action-button:hover {
            background: #694f70;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #968899;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #a194a0;
            font-size: 12px;
        }

        @media (max-width: 850px) {
            body {
                padding: 15px;
            }

            .sidebar {
                width: 195px;
            }

            .main-content {
                padding: 25px;
            }
        }

        @media (max-width: 600px) {
            .dashboard {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px;
            }

            .brand {
                margin-bottom: 15px;
            }

            .profile {
                margin-bottom: 15px;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
            }

            .logout {
                margin-top: 10px;
                padding-top: 5px;
            }

            .main-content {
                padding: 20px;
            }

            .quick-menu {
                grid-template-columns: 1fr;
            }

            .topbar h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<div class="dashboard">

    <aside class="sidebar">

        <div class="brand">Presensi.</div>

        <div class="profile">
           <div class="avatar">
    <img src="../assets/img/avatar-default.png" alt="Profil">
</div>

            <strong>
                <?= htmlspecialchars($_SESSION['nama']); ?>
            </strong>

            <small>Dosen PTIK C</small>
        </div>

        <nav class="menu">
            <a href="dashboard.php" class="active">⌂ &nbsp; Dashboard</a>
            <a href="rekap_presensi.php">▤ &nbsp; Rekap Presensi</a>
        </nav>

        <div class="logout">
            <a href="../auth/logout.php">↪ &nbsp; Keluar</a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Dashboard Dosen</h1>
            <p>
                Selamat datang,
                <strong><?= htmlspecialchars($_SESSION['nama']); ?></strong>.
                Kelola jadwal dan presensi perkuliahan Anda.
            </p>
        </header>

        <section class="welcome">
            <h2>Halo, Bapak/Ibu Dosen! ✨</h2>
            <p>
                Pantau jadwal mengajar, buka sesi presensi,
                dan periksa kehadiran mahasiswa melalui halaman ini.
            </p>
        </section>

        <section class="quick-menu">

            <a href="#jadwal" class="quick-card">
                <div class="icon">▣</div>
                <h3>Jadwal Mengajar</h3>
                <p>Lihat daftar jadwal mata kuliah yang Anda ampu.</p>
            </a>

            <a href="rekap_presensi.php" class="quick-card">
                <div class="icon">▤</div>
                <h3>Rekap Presensi</h3>
                <p>Lihat dan unduh rekap kehadiran mahasiswa.</p>
            </a>

        </section>

        <h2 class="section-title" id="jadwal">
            Jadwal Mengajar Saya
        </h2>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Ruang</th>
                        <th>Kelas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php $no = 1; ?>

                    <?php while ($data = mysqli_fetch_assoc($query_jadwal)): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($data['kode_mk']); ?></td>
                        <td><?= htmlspecialchars($data['nama_mk']); ?></td>
                        <td><?= htmlspecialchars($data['hari']); ?></td>
                        <td><?= htmlspecialchars($data['jam_mulai']); ?></td>
                        <td><?= htmlspecialchars($data['jam_selesai']); ?></td>
                        <td><?= htmlspecialchars($data['ruang']); ?></td>
                        <td><?= htmlspecialchars($data['kelas']); ?></td>
                        <td>
                            <a
                                class="action-button"
                                href="sesi_buka.php?id_jadwal=<?= $data['id_jadwal']; ?>"
                            >
                                Kelola Presensi
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($query_jadwal) == 0): ?>
                    <tr>
                        <td colspan="9" class="empty-message">
                            Belum ada jadwal mengajar.
                        </td>
                    </tr>
                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="footer">
            Sistem Presensi Online PTIK C &copy; 2026
        </div>

    </main>

</div>

</body>
</html>