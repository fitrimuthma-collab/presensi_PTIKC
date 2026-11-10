<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya dosen yang bisa mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil ID dosen dari akun yang login
$stmt_dosen = mysqli_prepare(
    $koneksi,
    "SELECT id_dosen FROM dosen WHERE id_user = ?"
);
mysqli_stmt_bind_param($stmt_dosen, "i", $id_user);
mysqli_stmt_execute($stmt_dosen);
$hasil_dosen = mysqli_stmt_get_result($stmt_dosen);

if (mysqli_num_rows($hasil_dosen) == 0) {
    die("Data dosen tidak ditemukan.");
}

$data_dosen = mysqli_fetch_assoc($hasil_dosen);
$id_dosen = (int) $data_dosen['id_dosen'];

// Ambil ID jadwal dari URL
if (!isset($_GET['id_jadwal']) || !ctype_digit((string) $_GET['id_jadwal'])) {
    die("ID jadwal tidak valid.");
}

$id_jadwal = (int) $_GET['id_jadwal'];

// Pastikan jadwal tersebut milik dosen yang login
$stmt_jadwal = mysqli_prepare(
    $koneksi,
    "SELECT
        jadwal.id_jadwal,
        mata_kuliah.nama_mk,
        jadwal.hari,
        jadwal.jam_mulai,
        jadwal.jam_selesai,
        jadwal.ruang,
        jadwal.kelas
     FROM jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     WHERE jadwal.id_jadwal = ?
       AND jadwal.id_dosen = ?"
);

mysqli_stmt_bind_param($stmt_jadwal, "ii", $id_jadwal, $id_dosen);
mysqli_stmt_execute($stmt_jadwal);
$hasil_jadwal = mysqli_stmt_get_result($stmt_jadwal);

if (mysqli_num_rows($hasil_jadwal) == 0) {
    die("Jadwal tidak ditemukan atau bukan milik Anda.");
}

$data_jadwal = mysqli_fetch_assoc($hasil_jadwal);

$pesan = "";

// Proses membuka sesi
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Cek apakah sudah ada sesi yang dibuka untuk jadwal ini
    $cek_sesi = mysqli_prepare(
        $koneksi,
        "SELECT id_sesi
         FROM sesi_presensi
         WHERE id_jadwal = ?
           AND tanggal = CURDATE()
           AND status = 'dibuka'"
    );

    mysqli_stmt_bind_param($cek_sesi, "i", $id_jadwal);
    mysqli_stmt_execute($cek_sesi);
    $hasil_sesi = mysqli_stmt_get_result($cek_sesi);

    if (mysqli_num_rows($hasil_sesi) > 0) {
        $pesan = "Sesi presensi untuk jadwal ini sudah dibuka hari ini.";
    } else {
        // Simpan sesi baru
        $buka = mysqli_prepare(
            $koneksi,
            "INSERT INTO sesi_presensi
             (id_jadwal, tanggal, jam_buka, status)
             VALUES (?, CURDATE(), CURTIME(), 'dibuka')"
        );

        mysqli_stmt_bind_param($buka, "i", $id_jadwal);

        if (mysqli_stmt_execute($buka)) {
            header("Location: sesi_buka.php?id_jadwal=" . $id_jadwal);
            exit;
        } else {
            $pesan = "Gagal membuka sesi: " . mysqli_stmt_error($buka);
        }
    }
}

// Ambil riwayat sesi jadwal ini
$riwayat = mysqli_prepare(
    $koneksi,
    "SELECT id_sesi, tanggal, jam_buka, jam_tutup, status
     FROM sesi_presensi
     WHERE id_jadwal = ?
     ORDER BY tanggal DESC, id_sesi DESC"
);

mysqli_stmt_bind_param($riwayat, "i", $id_jadwal);
mysqli_stmt_execute($riwayat);
$query_riwayat = mysqli_stmt_get_result($riwayat);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Sesi Presensi</title>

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
            max-width: 1150px;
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

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .info-item {
            background: #f5f1fa;
            padding: 18px;
            border-radius: 13px;
        }

        .info-item span {
            display: block;
            color: #8b7e9b;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .info-item strong {
            color: #5b4b70;
            font-size: 15px;
        }

        .open-card {
            background: #fffdf9;
            padding: 28px;
            border-radius: 20px;
            margin-bottom: 24px;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .open-card h2 {
            color: #5b4b70;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .open-card p {
            color: #897e95;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 11px;
            margin-bottom: 18px;
            font-size: 14px;
            background: #fbe8e8;
            color: #a34848;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-open {
            background: #9b86b9;
            color: white;
        }

        .btn-open:hover {
            background: #80699f;
            transform: translateY(-2px);
        }

        .btn-close {
            background: #fbe8e8;
            color: #a34848;
            padding: 9px 14px;
        }

        .btn-close:hover {
            background: #f4d5d5;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-open {
            background: #e4f2e8;
            color: #4d805c;
        }

        .status-closed {
            background: #eee8f5;
            color: #76658a;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th {
            background: #eee8f5;
            color: #665477;
            padding: 15px;
            text-align: left;
            font-size: 13px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee9f2;
            font-size: 14px;
        }

        tr:hover td {
            background: #fcfaff;
        }

        .empty {
            text-align: center;
            padding: 30px;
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

            .card,
            .open-card {
                padding: 20px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Kelola Sesi Presensi</h1>
        <p>Buka, pantau, dan kelola sesi presensi perkuliahan.</p>

        <a href="dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="card">
        <h2>Informasi Jadwal</h2>

        <div class="info-grid">

            <div class="info-item">
                <span>Mata Kuliah</span>
                <strong><?= htmlspecialchars($data_jadwal['nama_mk']); ?></strong>
            </div>

            <div class="info-item">
                <span>Hari</span>
                <strong><?= htmlspecialchars($data_jadwal['hari']); ?></strong>
            </div>

            <div class="info-item">
                <span>Waktu Perkuliahan</span>
                <strong>
                    <?= htmlspecialchars($data_jadwal['jam_mulai']); ?>
                    -
                    <?= htmlspecialchars($data_jadwal['jam_selesai']); ?>
                </strong>
            </div>

            <div class="info-item">
                <span>Ruang</span>
                <strong><?= htmlspecialchars($data_jadwal['ruang']); ?></strong>
            </div>

            <div class="info-item">
                <span>Kelas</span>
                <strong><?= htmlspecialchars($data_jadwal['kelas']); ?></strong>
            </div>

        </div>
    </div>

    <div class="open-card">
        <h2>Buka Sesi Presensi</h2>
        <p>
            Tekan tombol di bawah untuk membuka sesi presensi
            bagi mahasiswa pada jadwal ini.
        </p>

        <?php if ($pesan != ""): ?>
            <div class="alert">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <button type="submit" class="btn btn-open">
                + Buka Sesi Presensi
            </button>
        </form>
    </div>

    <div class="card">
        <h2>Riwayat Sesi Presensi</h2>

        <?php if (mysqli_num_rows($query_riwayat) > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Jam Buka</th>
                            <th>Jam Tutup</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php while ($sesi = mysqli_fetch_assoc($query_riwayat)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($sesi['tanggal']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sesi['jam_buka']); ?>
                                </td>

                                <td>
                                    <?= $sesi['jam_tutup']
                                        ? htmlspecialchars($sesi['jam_tutup'])
                                        : '-'; ?>
                                </td>

                                <td>
                                    <?php if ($sesi['status'] == 'dibuka'): ?>
                                        <span class="status status-open">
                                            Dibuka
                                        </span>
                                    <?php else: ?>
                                        <span class="status status-closed">
                                            Ditutup
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($sesi['status'] == 'dibuka'): ?>

                                        <form
                                            action="sesi_tutup.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menutup sesi presensi ini?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="id_sesi"
                                                value="<?= $sesi['id_sesi']; ?>"
                                            >

                                            <button type="submit" class="btn btn-close">
                                                Tutup Sesi
                                            </button>
                                        </form>

                                    <?php else: ?>
                                        <span style="color:#95899f;">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Belum ada sesi presensi untuk jadwal ini.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>