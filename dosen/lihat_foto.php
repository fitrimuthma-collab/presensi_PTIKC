<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$id_sesi = filter_input(INPUT_GET, 'id_sesi', FILTER_VALIDATE_INT);
$file = $_GET['file'] ?? '';

if (!$id_sesi || !preg_match('/^[a-zA-Z0-9_-]+\.jpg$/', $file)) {
    die("Permintaan tidak valid.");
}

// Pastikan sesi milik dosen yang login dan foto terdaftar pada sesi tersebut
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT p.foto_bukti
     FROM presensi p
     JOIN sesi_presensi s ON p.id_sesi = s.id_sesi
     JOIN jadwal j ON s.id_jadwal = j.id_jadwal
     JOIN dosen d ON j.id_dosen = d.id_dosen
     WHERE s.id_sesi = ? AND d.id_user = ?
     AND p.foto_bukti = ?
     LIMIT 1"
);

$nama_file_db = "uploads/bukti_presensi/" . $file;

mysqli_stmt_bind_param(
    $stmt,
    "iis",
    $id_sesi,
    $id_user,
    $nama_file_db
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) !== 1) {
    http_response_code(404);
    die("Foto tidak ditemukan atau akses ditolak.");
}

$path = "../uploads/bukti_presensi/" . $file;

if (!is_file($path)) {
    http_response_code(404);
    die("File foto tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Foto Presensi</title>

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
            padding: 35px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            width: 100%;
            max-width: 850px;
            background: #fffdf9;
            padding: 30px;
            border-radius: 22px;
            box-shadow: 0 8px 25px rgba(91, 73, 117, 0.08);
            text-align: center;
        }

        .header {
            background: #dcd2ed;
            padding: 23px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 23px;
            color: #55466e;
            margin-bottom: 7px;
        }

        .header p {
            font-size: 13px;
            color: #746886;
        }

        .photo-wrapper {
            background: #f5f1fa;
            padding: 15px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .photo-wrapper img {
            display: block;
            max-width: 100%;
            max-height: 70vh;
            width: auto;
            height: auto;
            margin: auto;
            border-radius: 12px;
            object-fit: contain;
        }

        .btn {
            display: inline-block;
            padding: 12px 23px;
            border-radius: 10px;
            background: #9b86b9;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn:hover {
            background: #80699f;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {
            body {
                padding: 18px 12px;
            }

            .container {
                padding: 18px;
            }

            .header h1 {
                font-size: 20px;
            }

            .photo-wrapper {
                padding: 8px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Bukti Foto Presensi</h1>
        <p>Dokumentasi foto kehadiran mahasiswa.</p>
    </div>

    <div class="photo-wrapper">
        <img
            src="../uploads/bukti_presensi/<?= htmlspecialchars($file); ?>"
            alt="Bukti Foto Presensi"
        >
    </div>

    <a
        href="rekap_detail.php?id_sesi=<?= $id_sesi; ?>"
        class="btn"
    >
        ← Kembali ke Detail Rekap
    </a>

</div>

</body>
</html>