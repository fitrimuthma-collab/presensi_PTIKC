<?php
session_start();
require_once "../config/koneksi.php";

// Hanya dosen yang boleh mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Validasi ID sesi
if (
    !isset($_GET['id_sesi']) ||
    !ctype_digit((string) $_GET['id_sesi']) ||
    (int) $_GET['id_sesi'] <= 0
) {
    die("ID sesi tidak valid.");
}

$id_sesi = (int) $_GET['id_sesi'];

// Pastikan sesi merupakan milik dosen yang sedang login
$query_sesi = mysqli_prepare(
    $koneksi,
    "SELECT s.id_sesi, s.tanggal, s.status,
            mk.nama_mk, j.kelas
     FROM sesi_presensi s
     JOIN jadwal j ON s.id_jadwal = j.id_jadwal
     JOIN dosen d ON j.id_dosen = d.id_dosen
     JOIN mata_kuliah mk ON j.id_mk = mk.id_mk
     WHERE s.id_sesi = ? AND d.id_user = ?"
);

mysqli_stmt_bind_param($query_sesi, "ii", $id_sesi, $id_user);
mysqli_stmt_execute($query_sesi);
$hasil_sesi = mysqli_stmt_get_result($query_sesi);

if (mysqli_num_rows($hasil_sesi) !== 1) {
    die("Sesi tidak ditemukan atau bukan milik Anda.");
}

$data_sesi = mysqli_fetch_assoc($hasil_sesi);

// Ambil semua mahasiswa dalam kelas jadwal
$query_mhs = mysqli_prepare(
    $koneksi,
    "SELECT
        m.id_mahasiswa,
        m.nim,
        u.nama,
        p.waktu_presensi,
        p.status AS status_presensi,
        p.foto_bukti
     FROM mahasiswa m
     JOIN users u ON m.id_user = u.id_user
     LEFT JOIN presensi p
        ON p.id_mahasiswa = m.id_mahasiswa
        AND p.id_sesi = ?
     WHERE LOCATE(
        LOWER(TRIM(m.kelas)),
        LOWER(TRIM(?))
     ) > 0
     ORDER BY u.nama ASC"
);

mysqli_stmt_bind_param(
    $query_mhs,
    "is",
    $id_sesi,
    $data_sesi['kelas']
);

mysqli_stmt_execute($query_mhs);
$mahasiswa = mysqli_stmt_get_result($query_mhs);

$total = mysqli_num_rows($mahasiswa);
$hadir = 0;
$daftar = [];

while ($data = mysqli_fetch_assoc($mahasiswa)) {
    if ($data['status_presensi'] == 'hadir') {
        $hadir++;
    }

    $daftar[] = $data;
}

$belum = $total - $hadir;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Rekap Presensi</title>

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

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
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

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .summary-item {
            padding: 22px;
            border-radius: 15px;
            background: #f5f1fa;
        }

        .summary-item span {
            display: block;
            font-size: 13px;
            color: #80738f;
            margin-bottom: 10px;
        }

        .summary-item strong {
            font-size: 29px;
            color: #5b4b70;
        }

        .summary-item.hadir {
            background: #e8f3e9;
        }

        .summary-item.hadir strong {
            color: #4d805c;
        }

        .summary-item.belum {
            background: #fbecec;
        }

        .summary-item.belum strong {
            color: #b45f65;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .table-heading h2 {
            margin-bottom: 0;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-excel {
            background: #e5f1e7;
            color: #4d805c;
        }

        .btn-excel:hover {
            background: #d5e9d9;
        }

        .btn-photo {
            background: #e9e1f2;
            color: #66527f;
            padding: 8px 13px;
        }

        .btn-photo:hover {
            background: #dcd0eb;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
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

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-hadir {
            background: #e4f2e8;
            color: #4d805c;
        }

        .status-belum {
            background: #fbe8e8;
            color: #a34848;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #95899f;
            font-size: 14px;
        }

        @media (max-width: 700px) {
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

            .info-grid,
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .table-heading {
                align-items: stretch;
                flex-direction: column;
            }

            .table-heading .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Detail Rekap Presensi</h1>
        <p>Informasi kehadiran mahasiswa berdasarkan sesi perkuliahan.</p>

        <a href="rekap_presensi.php" class="back-link">
            ← Kembali ke Rekap Presensi
        </a>
    </div>

    <div class="card">
        <h2>Informasi Sesi</h2>

        <div class="info-grid">

            <div class="info-item">
                <span>Mata Kuliah</span>
                <strong><?= htmlspecialchars($data_sesi['nama_mk']); ?></strong>
            </div>

            <div class="info-item">
                <span>Kelas</span>
                <strong><?= htmlspecialchars($data_sesi['kelas']); ?></strong>
            </div>

            <div class="info-item">
                <span>Tanggal</span>
                <strong><?= htmlspecialchars($data_sesi['tanggal']); ?></strong>
            </div>

            <div class="info-item">
                <span>Status Sesi</span>
                <strong><?= htmlspecialchars($data_sesi['status']); ?></strong>
            </div>

        </div>
    </div>

    <div class="card">
        <h2>Ringkasan Kehadiran</h2>

        <div class="summary-grid">

            <div class="summary-item">
                <span>Total Mahasiswa</span>
                <strong><?= $total; ?></strong>
            </div>

            <div class="summary-item hadir">
                <span>Sudah Hadir</span>
                <strong><?= $hadir; ?></strong>
            </div>

            <div class="summary-item belum">
                <span>Belum Hadir</span>
                <strong><?= $belum; ?></strong>
            </div>

        </div>
    </div>

    <div class="card">

        <div class="table-heading">
            <h2>Daftar Kehadiran Mahasiswa</h2>

            <a
                href="rekap_excel.php?id_sesi=<?= $id_sesi; ?>"
                class="btn btn-excel"
            >
                Download Excel
            </a>
        </div>

        <?php if ($total > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Waktu Presensi</th>
                            <th>Status</th>
                            <th>Bukti Foto</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php foreach ($daftar as $data): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($data['nim']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama']); ?>
                                </td>

                                <td>
                                    <?= $data['waktu_presensi']
                                        ? htmlspecialchars($data['waktu_presensi'])
                                        : '-'; ?>
                                </td>

                                <td>
                                    <?php if ($data['status_presensi'] == 'hadir'): ?>
                                        <span class="status status-hadir">
                                            Hadir
                                        </span>
                                    <?php else: ?>
                                        <span class="status status-belum">
                                            Belum Hadir
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if (!empty($data['foto_bukti'])): ?>
                                        <a
                                            href="lihat_foto.php?file=<?= urlencode(basename($data['foto_bukti'])); ?>&id_sesi=<?= $id_sesi; ?>"
                                            class="btn btn-photo"
                                        >
                                            Lihat Foto
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Belum ada mahasiswa yang terdaftar pada kelas ini.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>