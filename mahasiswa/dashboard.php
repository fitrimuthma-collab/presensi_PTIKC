<?php
session_start();

require_once "../config/koneksi.php";

// Pastikan pengguna sudah login sebagai mahasiswa
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil data mahasiswa berdasarkan akun yang login
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        users.nama,
        users.username,
        mahasiswa.nim,
        mahasiswa.kelas,
        mahasiswa.angkatan
     FROM users
     INNER JOIN mahasiswa
        ON users.id_user = mahasiswa.id_user
     WHERE users.id_user = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data_mahasiswa = mysqli_fetch_assoc($hasil);

if (!$data_mahasiswa) {
    die("Data mahasiswa tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #cbb9c9;
            color: #514454;
            min-height: 100vh;
            padding: 30px;
        }

        .dashboard {
            display: flex;
            max-width: 1250px;
            min-height: 680px;
            margin: auto;
            background: #f8f0e8;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(75, 48, 75, 0.12);
        }

        /* SIDEBAR */
        .sidebar {
            width: 230px;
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

       .profile .avatar {
         width: 48px;
         height: 48px;
    border-radius: 50%;
    background: #e8dce7;
    overflow: hidden;
    margin-bottom: 10px;
}

        .profile .avatar img {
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
            padding: 38px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #59445f;
        }

        .topbar p {
            color: #928394;
            font-size: 13px;
            margin-top: 7px;
        }

        .welcome {
            background: #e8dce7;
            border-radius: 18px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 21px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #796d7e;
            font-size: 14px;
        }

        .section-title {
            font-size: 17px;
            margin-bottom: 15px;
        }

        .identity-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 28px;
        }

        .identity-card {
            background: #f0e4e9;
            padding: 20px;
            border-radius: 16px;
        }

        .identity-card span {
            display: block;
            font-size: 12px;
            color: #8b7a8c;
            margin-bottom: 9px;
        }

        .identity-card strong {
            font-size: 15px;
            overflow-wrap: anywhere;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .menu-card {
            display: block;
            text-decoration: none;
            background: #e5d5e3;
            padding: 23px 18px;
            border-radius: 17px;
            color: #5d4964;
            transition: 0.2s;
            min-height: 135px;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            background: #d9c5d8;
        }

        .menu-card .icon {
            font-size: 25px;
            margin-bottom: 15px;
        }

        .menu-card h3 {
            font-size: 15px;
            margin-bottom: 7px;
        }

        .menu-card p {
            color: #85758a;
            font-size: 12px;
            line-height: 1.5;
        }

        .footer {
            margin-top: 35px;
            color: #a194a0;
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 850px) {
            body {
                padding: 15px;
            }

            .sidebar {
                width: 190px;
            }

            .main-content {
                padding: 25px;
            }

            .identity-grid,
            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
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

            .identity-grid,
            .menu-grid {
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
                <?= htmlspecialchars($data_mahasiswa['nama']); ?>
            </strong>

            <small>Mahasiswa PTIK C</small>
        </div>

        <nav class="menu">
            <a href="dashboard.php" class="active">⌂ &nbsp; Dashboard</a>
            <a href="jadwal.php">▣ &nbsp; Jadwal Kuliah</a>
            <a href="presensi.php">✓ &nbsp; Presensi</a>
            <a href="riwayat.php">▤ &nbsp; Riwayat Presensi</a>
        </nav>

        <div class="logout">
            <a href="../auth/logout.php">↪ &nbsp; Keluar</a>
        </div>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>HELLO, <?= htmlspecialchars($data_mahasiswa['nama']); ?>!</h1>
                <p>Selamat datang di sistem presensi online PTIK C.</p>
            </div>
        </div>

        <section class="welcome">
            <h2>Selamat Datang! ✨</h2>
            <p>
                Pantau jadwal kuliah dan kehadiranmu melalui satu tempat.
                Semangat menjalani perkuliahan!
            </p>
        </section>

        <h3 class="section-title">Identitas Mahasiswa</h3>

        <section class="identity-grid">

            <div class="identity-card">
                <span>Nama Lengkap</span>
                <strong>
                    <?= htmlspecialchars($data_mahasiswa['nama']); ?>
                </strong>
            </div>

            <div class="identity-card">
                <span>NIM</span>
                <strong>
                    <?= htmlspecialchars($data_mahasiswa['nim']); ?>
                </strong>
            </div>

            <div class="identity-card">
                <span>Kelas</span>
                <strong>
                    <?= htmlspecialchars($data_mahasiswa['kelas']); ?>
                </strong>
            </div>

            <div class="identity-card">
                <span>Angkatan</span>
                <strong>
                    <?= htmlspecialchars($data_mahasiswa['angkatan']); ?>
                </strong>
            </div>

            <div class="identity-card">
                <span>Username</span>
                <strong>
                    <?= htmlspecialchars($data_mahasiswa['username']); ?>
                </strong>
            </div>

        </section>

        <h3 class="section-title">Menu Mahasiswa</h3>

        <section class="menu-grid">

            <a href="jadwal.php" class="menu-card">
                <div class="icon">▣</div>
                <h3>Jadwal Kuliah</h3>
                <p>Lihat jadwal perkuliahan dan mata kuliah.</p>
            </a>

            <a href="presensi.php" class="menu-card">
                <div class="icon">✓</div>
                <h3>Presensi</h3>
                <p>Lakukan presensi saat sesi perkuliahan dibuka.</p>
            </a>

            <a href="riwayat.php" class="menu-card">
                <div class="icon">▤</div>
                <h3>Riwayat Presensi</h3>
                <p>Lihat catatan kehadiran perkuliahanmu.</p>
            </a>

        </section>

        <div class="footer">
            Sistem Presensi Online PTIK C &copy; 2026
        </div>

    </main>

</div>

</body>
</html>