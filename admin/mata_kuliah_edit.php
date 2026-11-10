<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] < 1) {
    die("ID mata kuliah tidak valid.");
}

$id_mk = (int) $_GET['id'];
$error = "";

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM mata_kuliah WHERE id_mk = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_mk);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data mata kuliah tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_mk = trim($_POST['kode_mk'] ?? '');
    $nama_mk = trim($_POST['nama_mk'] ?? '');
    $sks = trim($_POST['sks'] ?? '');

    $data['kode_mk'] = $kode_mk;
    $data['nama_mk'] = $nama_mk;
    $data['sks'] = $sks;

    if ($kode_mk === '' || $nama_mk === '' || $sks === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (!ctype_digit($sks) || (int)$sks < 1 || (int)$sks > 6) {
        $error = "SKS harus berupa angka antara 1 sampai 6.";
    } else {
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_mk FROM mata_kuliah
             WHERE kode_mk = ? AND id_mk != ?"
        );

        mysqli_stmt_bind_param($cek, "si", $kode_mk, $id_mk);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);
        $kode_ada = mysqli_num_rows($hasil) > 0;
        mysqli_stmt_close($cek);

        if ($kode_ada) {
            $error = "Kode mata kuliah sudah digunakan.";
        } else {
            $update = mysqli_prepare(
                $koneksi,
                "UPDATE mata_kuliah
                 SET kode_mk = ?, nama_mk = ?, sks = ?
                 WHERE id_mk = ?"
            );

            $jumlah_sks = (int)$sks;

            mysqli_stmt_bind_param(
                $update,
                "ssii",
                $kode_mk,
                $nama_mk,
                $jumlah_sks,
                $id_mk
            );

            if (mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);
                header("Location: mata_kuliah.php");
                exit;
            } else {
                $error = "Gagal memperbarui mata kuliah.";
            }

            mysqli_stmt_close($update);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mata Kuliah</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #cbb9c9;
            min-height: 100vh;
            padding: 40px 20px;
            color: #514653;
        }

        .container {
            max-width: 750px;
            margin: auto;
            background: #fffaf5;
            padding: 35px;
            border-radius: 22px;
            box-shadow: 0 8px 25px rgba(75, 55, 75, 0.10);
        }

        .header {
            margin-bottom: 28px;
        }

        .header h1 {
            font-size: 27px;
            color: #66516b;
            margin-bottom: 8px;
        }

        .header p {
            color: #998b9a;
            font-size: 14px;
        }

        .back-button {
            display: inline-block;
            text-decoration: none;
            color: #735d78;
            background: #eee4ed;
            padding: 10px 17px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 25px;
            transition: 0.2s;
        }

        .back-button:hover {
            background: #e2d2e2;
        }

        .error {
            background: #fce8e8;
            color: #a94442;
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #655568;
        }

        input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dfd3df;
            border-radius: 10px;
            background: #fffdfb;
            font-size: 14px;
            color: #514653;
            outline: none;
            transition: 0.2s;
        }

        input:focus {
            border-color: #a88eaa;
            box-shadow: 0 0 0 3px rgba(168, 142, 170, 0.15);
        }

        .form-note {
            font-size: 12px;
            color: #a092a0;
            margin-top: 6px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .save-button {
            border: none;
            background: #9d829f;
            color: white;
            padding: 13px 22px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .save-button:hover {
            background: #846b87;
        }

        .cancel-button {
            text-decoration: none;
            background: #eee7ed;
            color: #735d78;
            padding: 13px 22px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .cancel-button:hover {
            background: #e2d6e1;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .container {
                padding: 24px 18px;
            }

            .header h1 {
                font-size: 23px;
            }

            .button-group {
                flex-direction: column;
            }

            .save-button,
            .cancel-button {
                text-align: center;
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <h1>Edit Mata Kuliah</h1>
            <p>Perbarui informasi mata kuliah yang terdaftar.</p>
        </div>

        <a href="mata_kuliah.php" class="back-button">
            ← Kembali ke Data Mata Kuliah
        </a>

        <?php if ($error != ""): ?>
            <div class="error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="mata_kuliah_edit.php?id=<?= $id_mk; ?>">

            <div class="form-group">
                <label>Kode Mata Kuliah</label>
                <input
                    type="text"
                    name="kode_mk"
                    placeholder="Masukkan kode mata kuliah"
                    value="<?= htmlspecialchars($data['kode_mk']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nama Mata Kuliah</label>
                <input
                    type="text"
                    name="nama_mk"
                    placeholder="Masukkan nama mata kuliah"
                    value="<?= htmlspecialchars($data['nama_mk']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Jumlah SKS</label>
                <input
                    type="number"
                    name="sks"
                    min="1"
                    max="6"
                    placeholder="Masukkan jumlah SKS"
                    value="<?= htmlspecialchars((string)$data['sks']); ?>"
                    required
                >
                <p class="form-note">
                    Jumlah SKS harus antara 1 sampai 6.
                </p>
            </div>

            <div class="button-group">
                <button type="submit" class="save-button">
                    Simpan Perubahan
                </button>

                <a href="mata_kuliah.php" class="cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</body>
</html>