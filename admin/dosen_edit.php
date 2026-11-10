<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$error = "";

if (!isset($_GET['id']) || !ctype_digit($_GET['id']) || (int)$_GET['id'] < 1) {
    die("ID dosen tidak valid.");
}

$id_dosen = (int) $_GET['id'];

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT dosen.id_dosen, dosen.id_user, users.nama,
            users.username, dosen.nidn, dosen.program_studi
     FROM dosen
     INNER JOIN users ON dosen.id_user = users.id_user
     WHERE dosen.id_dosen = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_dosen);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data dosen tidak ditemukan.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $nidn = trim($_POST['nidn'] ?? '');
    $program_studi = trim($_POST['program_studi'] ?? '');

    $data['nama'] = $nama;
    $data['username'] = $username;
    $data['nidn'] = $nidn;
    $data['program_studi'] = $program_studi;

    if ($nama === '' || $username === '' || $nidn === '' || $program_studi === '') {
        $error = "Semua kolom wajib diisi.";
    } else {
        $cek_username = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM users
             WHERE username = ? AND id_user != ?"
        );

        mysqli_stmt_bind_param($cek_username, "si", $username, $data['id_user']);
        mysqli_stmt_execute($cek_username);
        $hasil_username = mysqli_stmt_get_result($cek_username);
        $username_ada = mysqli_num_rows($hasil_username) > 0;
        mysqli_stmt_close($cek_username);

        $cek_nidn = mysqli_prepare(
            $koneksi,
            "SELECT id_dosen FROM dosen
             WHERE nidn = ? AND id_dosen != ?"
        );

        mysqli_stmt_bind_param($cek_nidn, "si", $nidn, $id_dosen);
        mysqli_stmt_execute($cek_nidn);
        $hasil_nidn = mysqli_stmt_get_result($cek_nidn);
        $nidn_ada = mysqli_num_rows($hasil_nidn) > 0;
        mysqli_stmt_close($cek_nidn);

        if ($username_ada) {
            $error = "Username sudah digunakan.";
        } elseif ($nidn_ada) {
            $error = "NIDN sudah terdaftar.";
        } else {
            try {
                mysqli_begin_transaction($koneksi);

                $update_user = mysqli_prepare(
                    $koneksi,
                    "UPDATE users SET nama = ?, username = ?
                     WHERE id_user = ?"
                );

                mysqli_stmt_bind_param(
                    $update_user,
                    "ssi",
                    $nama,
                    $username,
                    $data['id_user']
                );

                if (!mysqli_stmt_execute($update_user)) {
                    throw new Exception("Gagal memperbarui data pengguna.");
                }
                mysqli_stmt_close($update_user);

                $update_dosen = mysqli_prepare(
                    $koneksi,
                    "UPDATE dosen SET nidn = ?, program_studi = ?
                     WHERE id_dosen = ?"
                );

                mysqli_stmt_bind_param(
                    $update_dosen,
                    "ssi",
                    $nidn,
                    $program_studi,
                    $id_dosen
                );

                if (!mysqli_stmt_execute($update_dosen)) {
                    throw new Exception("Gagal memperbarui data dosen.");
                }
                mysqli_stmt_close($update_dosen);

                mysqli_commit($koneksi);

                header("Location: dosen.php");
                exit;

            } catch (Throwable $e) {
                mysqli_rollback($koneksi);
                $error = "Data dosen gagal diperbarui. Silakan periksa kembali.";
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
    <title>Edit Data Dosen</title>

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
            <h1>Edit Data Dosen</h1>
            <p>Perbarui informasi akun dan identitas dosen.</p>
        </div>

        <a href="dosen.php" class="back-button">
            ← Kembali ke Data Dosen
        </a>

        <?php if ($error != ""): ?>
            <div class="error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="dosen_edit.php?id=<?= $id_dosen; ?>">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama lengkap dosen"
                    value="<?= htmlspecialchars($data['nama']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
                    value="<?= htmlspecialchars($data['username']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>NIDN</label>
                <input
                    type="text"
                    name="nidn"
                    placeholder="Masukkan NIDN dosen"
                    value="<?= htmlspecialchars($data['nidn']); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Program Studi</label>
                <input
                    type="text"
                    name="program_studi"
                    placeholder="Masukkan program studi"
                    value="<?= htmlspecialchars($data['program_studi']); ?>"
                    required
                >
            </div>

            <div class="button-group">
                <button type="submit" class="save-button">
                    Simpan Perubahan
                </button>

                <a href="dosen.php" class="cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</body>
</html>