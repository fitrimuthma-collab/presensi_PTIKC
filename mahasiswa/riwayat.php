<?php
session_start();

require_once "../config/koneksi.php";

// Pastikan hanya mahasiswa yang bisa mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil ID mahasiswa berdasarkan akun yang login
$stmt_mahasiswa = mysqli_prepare(
    $koneksi,
    "SELECT id_mahasiswa, nim, kelas
     FROM mahasiswa
     WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt_mahasiswa, "i", $id_user);
mysqli_stmt_execute($stmt_mahasiswa);

$hasil_mahasiswa = mysqli_stmt_get_result($stmt_mahasiswa);
$data_mahasiswa = mysqli_fetch_assoc($hasil_mahasiswa);

if (!$data_mahasiswa) {
    die("Data mahasiswa tidak ditemukan.");
}

$id_mahasiswa = (int) $data_mahasiswa['id_mahasiswa'];

// Ambil riwayat presensi mahasiswa
$stmt_riwayat = mysqli_prepare(
    $koneksi,
    "SELECT
        presensi.id_presensi,
        presensi.waktu_presensi,
        presensi.status,
        presensi.foto_bukti,
        sesi_presensi.tanggal,
        mata_kuliah.kode_mk,
        mata_kuliah.nama_mk,
        jadwal.hari
     FROM presensi
     INNER JOIN sesi_presensi
        ON presensi.id_sesi = sesi_presensi.id_sesi
     INNER JOIN jadwal
        ON sesi_presensi.id_jadwal = jadwal.id_jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     WHERE presensi.id_mahasiswa = ?
     ORDER BY sesi_presensi.tanggal DESC,
              presensi.waktu_presensi DESC"
);

mysqli_stmt_bind_param($stmt_riwayat, "i", $id_mahasiswa);
mysqli_stmt_execute($stmt_riwayat);

$hasil_riwayat = mysqli_stmt_get_result($stmt_riwayat);
$total_riwayat = mysqli_num_rows($hasil_riwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Presensi</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            min-height: 100vh;
            background: #eeeaf5;
            color: #51475f;
            padding: 35px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        .header {
            background: #dcd2ed;
            padding: 30px 35px;
            border-radius: 22px;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 27px;
            color: #55466e;
            margin-bottom: 8px;
        }

        .header p {
            color: #746886;
            font-size: 14px;
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            text-decoration: none;
            color: #695583;
            font-weight: 600;
            font-size: 14px;
        }

        .back-link:hover {
            color: #49365f;
        }

        .success-alert {
            background: #e5f2e8;
            color: #4d805c;
            padding: 15px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 600;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 24px;
        }

        .profile-card {
            background: #fffdf9;
            padding: 24px;
            border-radius: 18px;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .profile-card span {
            display: block;
            color: #8b7e9b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .profile-card strong {
            color: #5b4b70;
            font-size: 21px;
        }

        .total-card {
            background: #e3d9f0;
        }

        .total-card strong {
            color: #65517e;
        }

        .card {
            background: #fffdf9;
            padding: 28px;
            border-radius: 20px;
            margin-bottom: 24px;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .card h2 {
            color: #5b4b70;
            font-size: 19px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #eee8f5;
            color: #665477;
            padding: 15px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee9f2;
            font-size: 14px;
            vertical-align: middle;
        }

        tr:hover td {
            background: #fcfaff;
        }

        .course-name {
            color: #5b4b70;
            font-weight: 600;
        }

        .course-code {
            color: #897e95;
            font-size: 12px;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #e4f2e8;
            color: #4d805c;
        }

        .photo {
            width: 75px;
            height: 65px;
            object-fit: cover;
            border-radius: 9px;
            border: 2px solid #eee8f5;
            display: block;
        }

        .no-photo {
            color: #a397ad;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 40px 15px;
            color: #95899f;
            font-size: 14px;
        }

        @media (max-width: 650px) {
            body {
                padding: 18px;
            }

            .header {
                padding: 24px;
            }

            .header h1 {
                font-size: 22px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-card {
                padding: 20px;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Riwayat Presensi</h1>
        <p>Lihat catatan kehadiran dan bukti presensi perkuliahan Anda.</p>

        <a href="dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </div>

    <?php if (isset($_GET['presensi']) && $_GET['presensi'] == 'berhasil'): ?>
        <div class="success-alert">
            ✓ Presensi berhasil disimpan!
        </div>
    <?php endif; ?>

    <div class="profile-grid">

        <div class="profile-card">
            <span>Nomor Induk Mahasiswa</span>
            <strong><?= htmlspecialchars($data_mahasiswa['nim']); ?></strong>
        </div>

        <div class="profile-card">
            <span>Kelas</span>
            <strong><?= htmlspecialchars($data_mahasiswa['kelas']); ?></strong>
        </div>

        <div class="profile-card total-card">
            <span>Total Riwayat Presensi</span>
            <strong><?= $total_riwayat; ?> Kehadiran</strong>
        </div>

    </div>

    <div class="card">

        <h2>Daftar Riwayat Kehadiran</h2>

        <?php if ($total_riwayat > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Kode MK</th>
                            <th>Mata Kuliah</th>
                            <th>Hari</th>
                            <th>Waktu Presensi</th>
                            <th>Status</th>
                            <th>Foto Bukti</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php while ($riwayat = mysqli_fetch_assoc($hasil_riwayat)): ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($riwayat['tanggal']); ?>
                                </td>

                                <td class="course-code">
                                    <?= htmlspecialchars($riwayat['kode_mk']); ?>
                                </td>

                                <td class="course-name">
                                    <?= htmlspecialchars($riwayat['nama_mk']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($riwayat['hari']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($riwayat['waktu_presensi']); ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?= htmlspecialchars($riwayat['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($riwayat['foto_bukti'])): ?>

                                        <a
                                            href="../<?= htmlspecialchars($riwayat['foto_bukti']); ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <img
                                                src="../<?= htmlspecialchars($riwayat['foto_bukti']); ?>"
                                                alt="Foto bukti presensi"
                                                class="photo"
                                            >
                                        </a>

                                    <?php else: ?>

                                        <span class="no-photo">
                                            Belum ada foto
                                        </span>

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Belum ada riwayat presensi yang tercatat.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>