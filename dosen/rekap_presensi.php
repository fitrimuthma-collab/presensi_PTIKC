<?php
session_start();
require_once "../config/koneksi.php";

// Hanya dosen yang boleh mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil filter tanggal
$tanggal_awal = $_GET['tanggal_awal'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';

$error = "";

// Validasi format tanggal
if (
    ($tanggal_awal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_awal)) ||
    ($tanggal_akhir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_akhir))
) {
    $error = "Format tanggal tidak valid.";
} elseif (
    $tanggal_awal !== '' &&
    $tanggal_akhir !== '' &&
    $tanggal_awal > $tanggal_akhir
) {
    $error = "Tanggal awal tidak boleh melebihi tanggal akhir.";
}

// Ambil daftar sesi presensi milik dosen
$sql = "SELECT
            s.id_sesi,
            s.tanggal,
            s.status,
            mk.nama_mk,
            j.kelas
        FROM sesi_presensi s
        JOIN jadwal j ON s.id_jadwal = j.id_jadwal
        JOIN dosen d ON j.id_dosen = d.id_dosen
        JOIN mata_kuliah mk ON j.id_mk = mk.id_mk
        WHERE d.id_user = ?";

if ($tanggal_awal !== '') {
    $sql .= " AND s.tanggal >= ?";
}

if ($tanggal_akhir !== '') {
    $sql .= " AND s.tanggal <= ?";
}

$sql .= " ORDER BY s.tanggal DESC, s.id_sesi DESC";

$query = mysqli_prepare($koneksi, $sql);

if (!$query) {
    die("Gagal menyiapkan query.");
}

if ($tanggal_awal !== '' && $tanggal_akhir !== '') {
    mysqli_stmt_bind_param($query, "iss", $id_user, $tanggal_awal, $tanggal_akhir);
} elseif ($tanggal_awal !== '') {
    mysqli_stmt_bind_param($query, "is", $id_user, $tanggal_awal);
} elseif ($tanggal_akhir !== '') {
    mysqli_stmt_bind_param($query, "is", $id_user, $tanggal_akhir);
} else {
    mysqli_stmt_bind_param($query, "i", $id_user);
}

mysqli_stmt_execute($query);
$sesi = mysqli_stmt_get_result($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Presensi Mahasiswa</title>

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

        .filter-form {
            display: flex;
            align-items: end;
            gap: 18px;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #756985;
        }

        input[type="date"] {
            padding: 12px 14px;
            border: 1px solid #ded5e9;
            border-radius: 10px;
            background: #faf8fd;
            color: #51475f;
            outline: none;
            min-width: 190px;
        }

        input[type="date"]:focus {
            border-color: #a995c5;
            box-shadow: 0 0 0 3px rgba(169, 149, 197, 0.15);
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

        .btn-primary {
            background: #9b86b9;
            color: white;
        }

        .btn-primary:hover {
            background: #80699f;
        }

        .btn-reset {
            background: #eee8f5;
            color: #695583;
        }

        .btn-reset:hover {
            background: #e1d7ee;
        }

        .btn-detail {
            background: #e9e1f2;
            color: #66527f;
            padding: 9px 14px;
        }

        .btn-detail:hover {
            background: #dcd0eb;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 11px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #fbe8e8;
            color: #a34848;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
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

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            background: #e4f2e8;
            color: #4d805c;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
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

            .filter-form {
                align-items: stretch;
                flex-direction: column;
            }

            .form-group,
            input[type="date"] {
                width: 100%;
            }

            .filter-form .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Rekap Presensi Mahasiswa</h1>
        <p>Kelola dan pantau riwayat sesi presensi dari mata kuliah yang Anda ampu.</p>

        <a href="dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="card">
        <h2>Filter Periode Presensi</h2>

        <form method="GET" class="filter-form">

            <div class="form-group">
                <label for="tanggal_awal">Tanggal Awal</label>
                <input
                    type="date"
                    id="tanggal_awal"
                    name="tanggal_awal"
                    value="<?= htmlspecialchars($tanggal_awal); ?>"
                >
            </div>

            <div class="form-group">
                <label for="tanggal_akhir">Tanggal Akhir</label>
                <input
                    type="date"
                    id="tanggal_akhir"
                    name="tanggal_akhir"
                    value="<?= htmlspecialchars($tanggal_akhir); ?>"
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Cari Data
            </button>

            <a href="rekap_presensi.php" class="btn btn-reset">
                Reset
            </a>

        </form>
    </div>

    <div class="card">
        <h2>Daftar Sesi Presensi</h2>

        <?php if ($error !== ''): ?>

            <div class="alert alert-error">
                <?= htmlspecialchars($error); ?>
            </div>

        <?php elseif (mysqli_num_rows($sesi) > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Mata Kuliah</th>
                            <th>Kelas</th>
                            <th>Tanggal</th>
                            <th>Status Sesi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($sesi)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($data['nama_mk']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['kelas']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['tanggal']); ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?= htmlspecialchars($data['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="rekap_detail.php?id_sesi=<?= $data['id_sesi']; ?>"
                                        class="btn btn-detail"
                                    >
                                        Lihat Mahasiswa
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                Belum ada sesi presensi pada periode tersebut.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>