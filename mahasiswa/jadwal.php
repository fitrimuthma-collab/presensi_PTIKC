<?php
session_start();

require_once "../config/koneksi.php";

// Pastikan hanya mahasiswa yang bisa mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil kelas mahasiswa yang sedang login
$stmt_mahasiswa = mysqli_prepare(
    $koneksi,
    "SELECT kelas FROM mahasiswa WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt_mahasiswa, "i", $id_user);
mysqli_stmt_execute($stmt_mahasiswa);

$hasil_mahasiswa = mysqli_stmt_get_result($stmt_mahasiswa);
$data_mahasiswa = mysqli_fetch_assoc($hasil_mahasiswa);

if (!$data_mahasiswa) {
    die("Data mahasiswa tidak ditemukan.");
}

$kelas = trim($data_mahasiswa['kelas']);

// Ambil jadwal berdasarkan kelas mahasiswa
$stmt_jadwal = mysqli_prepare(
    $koneksi,
    "SELECT
        jadwal.id_jadwal,
        mata_kuliah.kode_mk,
        mata_kuliah.nama_mk,
        mata_kuliah.sks,
        users.nama AS nama_dosen,
        jadwal.hari,
        jadwal.jam_mulai,
        jadwal.jam_selesai,
        jadwal.ruang,
        jadwal.kelas
     FROM jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     INNER JOIN dosen
        ON jadwal.id_dosen = dosen.id_dosen
     INNER JOIN users
        ON dosen.id_user = users.id_user
     WHERE LOWER(jadwal.kelas) LIKE CONCAT('%', LOWER(?), '%')
     ORDER BY
        FIELD(
            jadwal.hari,
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
            'Minggu'
        ),
        jadwal.jam_mulai ASC"
);

mysqli_stmt_bind_param($stmt_jadwal, "s", $kelas);
mysqli_stmt_execute($stmt_jadwal);

$hasil_jadwal = mysqli_stmt_get_result($stmt_jadwal);
$total_jadwal = mysqli_num_rows($hasil_jadwal);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Kuliah Mahasiswa</title>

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

        .class-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .class-info span {
            display: block;
            color: #8b7e9b;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .class-info strong {
            display: block;
            font-size: 23px;
            color: #5b4b70;
        }

        .total-badge {
            background: #eee8f5;
            color: #695583;
            padding: 12px 17px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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
        }

        tr:hover td {
            background: #fcfaff;
        }

        .course-name {
            color: #5b4b70;
            font-weight: 600;
        }

        .code {
            color: #897e95;
            font-size: 13px;
        }

        .time {
            white-space: nowrap;
            color: #695583;
            font-weight: 600;
        }

        .sks {
            display: inline-block;
            background: #f5f1fa;
            color: #695583;
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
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

            .card {
                padding: 20px;
            }

            .class-info {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Jadwal Kuliah</h1>
        <p>Lihat informasi jadwal perkuliahan sesuai kelas Anda.</p>

        <a href="dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="card">
        <div class="class-info">

            <div>
                <span>Kelas Anda</span>
                <strong><?= htmlspecialchars($kelas); ?></strong>
            </div>

            <div class="total-badge">
                <?= $total_jadwal; ?> Jadwal Perkuliahan
            </div>

        </div>
    </div>

    <div class="card">

        <h2>Daftar Jadwal Kuliah</h2>

        <?php if ($total_jadwal > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode MK</th>
                            <th>Mata Kuliah</th>
                            <th>SKS</th>
                            <th>Dosen</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Ruang</th>
                            <th>Kelas</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php while ($jadwal = mysqli_fetch_assoc($hasil_jadwal)): ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="code">
                                    <?= htmlspecialchars($jadwal['kode_mk']); ?>
                                </td>

                                <td class="course-name">
                                    <?= htmlspecialchars($jadwal['nama_mk']); ?>
                                </td>

                                <td>
                                    <span class="sks">
                                        <?= htmlspecialchars($jadwal['sks']); ?> SKS
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jadwal['nama_dosen']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jadwal['hari']); ?>
                                </td>

                                <td class="time">
                                    <?= htmlspecialchars($jadwal['jam_mulai']); ?>
                                    -
                                    <?= htmlspecialchars($jadwal['jam_selesai']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jadwal['ruang']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jadwal['kelas']); ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Belum ada jadwal kuliah yang tersedia untuk kelas Anda.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>