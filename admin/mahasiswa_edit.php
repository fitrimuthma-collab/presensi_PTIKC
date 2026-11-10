<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$id_mahasiswa = $_GET['id'] ?? '';

if (!ctype_digit((string)$id_mahasiswa) || (int)$id_mahasiswa < 1) {
    die("ID mahasiswa tidak valid.");
}

$id_mahasiswa = (int)$id_mahasiswa;

$query = mysqli_prepare(
    $koneksi,
    "SELECT mahasiswa.id_mahasiswa,
            mahasiswa.id_user,
            users.nama,
            users.username,
            mahasiswa.nim,
            mahasiswa.kelas,
            mahasiswa.angkatan
     FROM mahasiswa
     INNER JOIN users ON mahasiswa.id_user = users.id_user
     WHERE mahasiswa.id_mahasiswa = ?"
);

mysqli_stmt_bind_param($query, "i", $id_mahasiswa);
mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);
$data = mysqli_fetch_assoc($hasil);

if (!$data) {
    die("Data mahasiswa tidak ditemukan.");
}

$error = "";

if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $nim = trim($_POST['nim']);
    $kelas = trim($_POST['kelas']);
    $angkatan = (int)$_POST['angkatan'];

    if ($nama == "" || $username == "" || $nim == "" ||
        $kelas == "" || $angkatan < 2000) {
        $error = "Semua data wajib diisi.";
    } else {
        // Periksa username agar tidak dipakai akun lain
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM users
             WHERE username = ? AND id_user != ?"
        );

        mysqli_stmt_bind_param(
            $cek, "si", $username, $data['id_user']
        );
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        // Periksa NIM agar tidak dipakai mahasiswa lain
        $cek_nim = mysqli_prepare(
            $koneksi,
            "SELECT id_mahasiswa FROM mahasiswa
             WHERE nim = ? AND id_mahasiswa != ?"
        );

        mysqli_stmt_bind_param(
            $cek_nim, "si", $nim, $id_mahasiswa
        );
        mysqli_stmt_execute($cek_nim);

        $hasil_nim = mysqli_stmt_get_result($cek_nim);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = "Username sudah digunakan.";
        } elseif (mysqli_num_rows($hasil_nim) > 0) {
            $error = "NIM sudah digunakan.";
        } else {
            mysqli_begin_transaction($koneksi);

            try {
                $update_user = mysqli_prepare(
                    $koneksi,
                    "UPDATE users
                     SET nama = ?, username = ?
                     WHERE id_user = ?"
                );

                mysqli_stmt_bind_param(
                    $update_user, "ssi",
                    $nama, $username, $data['id_user']
                );
                mysqli_stmt_execute($update_user);

                $update_mhs = mysqli_prepare(
                    $koneksi,
                    "UPDATE mahasiswa
                     SET nim = ?, kelas = ?, angkatan = ?
                     WHERE id_mahasiswa = ?"
                );

                mysqli_stmt_bind_param(
                    $update_mhs, "ssii",
                    $nim, $kelas, $angkatan, $id_mahasiswa
                );
                mysqli_stmt_execute($update_mhs);

                mysqli_commit($koneksi);

                header("Location: mahasiswa.php");
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($koneksi);
                $error = "Gagal memperbarui data mahasiswa.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mahasiswa</title>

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

        .container {
            max-width: 750px;
            margin: 30px auto;
            background: #f8f0e8;
            padding: 35px;
            border-radius: 22px;
            box-shadow: 0 12px 35px rgba(75, 48, 75, 0.12);
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 25px;
            color: #59445f;
            margin-bottom: 9px;
        }

        .header p {
            font-size: 13px;
            color: #928394;
            line-height: 1.6;
        }

        .btn-kembali {
            display: inline-block;
            text-decoration: none;
            background: #e9dddc;
            color: #65536b;
            padding: 11px 15px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .btn-kembali:hover {
            background: #ddcecf;
        }

        .form-card {
            background: #fffaf5;
            padding: 25px;
            border-radius: 16px;
        }

        .form-title {
            font-size: 17px;
            margin-bottom: 22px;
            color: #604c64;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
            color: #6d5b71;
        }

        .form-group input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dfd1df;
            border-radius: 10px;
            background: #fffaf5;
            outline: none;
            font-size: 14px;
            color: #59485e;
        }

        .form-group input:focus {
            border-color: #a78bad;
            box-shadow: 0 0 0 3px rgba(167, 139, 173, 0.15);
        }

        .error-message {
            background: #f5dfe4;
            color: #a34f67;
            padding: 13px 15px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn-simpan {
            border: none;
            background: #806786;
            color: white;
            padding: 13px 22px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-simpan:hover {
            background: #694f70;
        }

        .btn-batal {
            text-decoration: none;
            background: #e9dddc;
            color: #65536b;
            padding: 13px 22px;
            border-radius: 10px;
            font-size: 13px;
        }

        .footer {
            text-align: center;
            margin-top: 25px;
            color: #a194a0;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .container {
                margin: 15px auto;
                padding: 22px 16px;
            }

            .form-card {
                padding: 18px;
            }

            .header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="header">
        <h1>Edit Data Mahasiswa</h1>
        <p>Perbarui informasi mahasiswa yang telah terdaftar dalam sistem presensi PTIK C.</p>
    </header>

    <a href="mahasiswa.php" class="btn-kembali">
        ← Kembali ke Data Mahasiswa
    </a>

    <div class="form-card">

        <h2 class="form-title">Formulir Edit Identitas Mahasiswa</h2>

        <?php if ($error != ""): ?>
            <div class="error-message">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    value="<?= htmlspecialchars($_POST['nama'] ?? $data['nama']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    value="<?= htmlspecialchars($_POST['username'] ?? $data['username']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>NIM</label>
                <input
                    type="text"
                    name="nim"
                    value="<?= htmlspecialchars($_POST['nim'] ?? $data['nim']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kelas</label>
                <input
                    type="text"
                    name="kelas"
                    value="<?= htmlspecialchars($_POST['kelas'] ?? $data['kelas']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Angkatan</label>
                <input
                    type="number"
                    name="angkatan"
                    value="<?= htmlspecialchars($_POST['angkatan'] ?? $data['angkatan']); ?>"
                    min="2000"
                    max="2100"
                    required
                >
            </div>

            <div class="form-actions">
                <button type="submit" name="simpan" class="btn-simpan">
                    SIMPAN PERUBAHAN
                </button>

                <a href="mahasiswa.php" class="btn-batal">
                    BATAL
                </a>
            </div>

        </form>

    </div>

    <div class="footer">
        Sistem Presensi Online PTIK C &copy; 2026
    </div>

</div>

</body>
</html>