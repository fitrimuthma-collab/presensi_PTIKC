<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>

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
            font-size: 13px;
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
            padding: 40px;
        }

        .topbar {
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 26px;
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
            padding: 28px;
            margin-bottom: 30px;
        }

        .welcome h2 {
            font-size: 22px;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #796d7e;
            font-size: 14px;
            line-height: 1.7;
        }

        .section-title {
            font-size: 18px;
            margin-bottom: 18px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .menu-card {
            display: block;
            text-decoration: none;
            background: #e5d5e3;
            color: #5d4964;
            padding: 25px;
            border-radius: 17px;
            min-height: 160px;
            transition: 0.2s;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            background: #d9c5d8;
        }

        .menu-card .icon {
            font-size: 29px;
            margin-bottom: 17px;
        }

        .menu-card h3 {
            font-size: 16px;
            margin-bottom: 8px;
        }

        .menu-card p {
            font-size: 12px;
            color: #85758a;
            line-height: 1.6;
        }

        .footer {
            margin-top: 40px;
            text-align: center;
            color: #a194a0;
            font-size: 12px;
        }

        @media (max-width: 750px) {
            body {
                padding: 15px;
            }

            .sidebar {
                width: 200px;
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

            .menu-grid {
                grid-template-columns: 1fr;
            }

            .topbar h1 {
                font-size: 22px;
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
                <?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?>
            </strong>

            <small>Administrator PTIK C</small>
        </div>

        <nav class="menu">
            <a href="dashboard.php" class="active">⌂ &nbsp; Dashboard</a>
            <a href="mahasiswa.php">♙ &nbsp; Data Mahasiswa</a>
            <a href="dosen.php">♧ &nbsp; Data Dosen</a>
            <a href="mata_kuliah.php">▤ &nbsp; Mata Kuliah</a>
            <a href="jadwal.php">▣ &nbsp; Jadwal Kuliah</a>
        </nav>

        <div class="logout">
            <a href="../auth/logout.php">↪ &nbsp; Keluar</a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Dashboard Admin</h1>
            <p>
                Selamat datang,
                <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></strong>.
                Kelola seluruh data sistem presensi PTIK C.
            </p>
        </header>

        <section class="welcome">
            <h2>Halo, Administrator! ✨</h2>
            <p>
                Selamat datang di halaman pengelolaan sistem presensi.
                Anda dapat mengelola data mahasiswa, dosen,
                mata kuliah, dan jadwal perkuliahan melalui dashboard ini.
            </p>
        </section>

        <h2 class="section-title">Menu Pengelolaan Data</h2>

        <section class="menu-grid">

            <a href="mahasiswa.php" class="menu-card">
                <div class="icon">♙</div>
                <h3>Data Mahasiswa</h3>
                <p>Tambah, lihat, ubah, dan hapus data mahasiswa.</p>
            </a>

            <a href="dosen.php" class="menu-card">
                <div class="icon">♧</div>
                <h3>Data Dosen</h3>
                <p>Kelola informasi dan akun dosen PTIK C.</p>
            </a>

            <a href="mata_kuliah.php" class="menu-card">
                <div class="icon">▤</div>
                <h3>Data Mata Kuliah</h3>
                <p>Kelola kode, nama, dan jumlah SKS mata kuliah.</p>
            </a>

            <a href="jadwal.php" class="menu-card">
                <div class="icon">▣</div>
                <h3>Jadwal Kuliah</h3>
                <p>Atur jadwal, waktu, ruang, dan kelas perkuliahan.</p>
            </a>

        </section>

        <div class="footer">
            Sistem Presensi Online PTIK C &copy; 2026
        </div>

    </main>

</div>

</body>
</html>