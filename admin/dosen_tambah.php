<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$error = "";

$nama = "";
$username = "";
$nidn = "";
$program_studi = "";

if (isset($_POST['simpan'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $nidn = trim($_POST['nidn']);
    $program_studi = trim($_POST['program_studi']);

    if ($nama == "" || $username == "" || $password == "" ||
        $nidn == "" || $program_studi == "") {

        $error = "Semua data wajib diisi.";

    } else {
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM users WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $error = "Username sudah digunakan.";
        } else {
            $cek_nidn = mysqli_prepare(
                $koneksi,
                "SELECT id_dosen FROM dosen WHERE nidn = ?"
            );

            mysqli_stmt_bind_param($cek_nidn, "s", $nidn);
            mysqli_stmt_execute($cek_nidn);
            $hasil_nidn = mysqli_stmt_get_result($cek_nidn);

            if (mysqli_num_rows($hasil_nidn) > 0) {
                $error = "NIDN sudah terdaftar.";
            } else {
                mysqli_begin_transaction($koneksi);

                try {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $role = "dosen";

                    $stmt_user = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO users (nama, username, password, role)
                         VALUES (?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt_user,
                        "ssss",
                        $nama,
                        $username,
                        $hash,
                        $role
                    );

                    mysqli_stmt_execute($stmt_user);

                    $id_user = mysqli_insert_id($koneksi);

                    $stmt_dosen = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO dosen (id_user, nidn, program_studi)
                         VALUES (?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $stmt_dosen,
                        "iss",
                        $id_user,
                        $nidn,
                        $program_studi
                    );

                    mysqli_stmt_execute($stmt_dosen);

                    mysqli_commit($koneksi);

                    header("Location: dosen.php");
                    exit;

                } catch (Throwable $e) {
                    mysqli_rollback($koneksi);
                    $error = "Gagal menyimpan data dosen.";
                }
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
    <title>Tambah Dosen</title>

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
            <h1>Tambah Dosen</h1>
            <p>Tambahkan akun dan informasi dosen ke dalam sistem presensi.</p>
        </div>

        <a href="dosen.php" class="back-button">
            ← Kembali ke Data Dosen
        </a>

        <?php if ($error != ""): ?>
            <div class="error">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama lengkap dosen"
                    value="<?= htmlspecialchars($nama); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
                    value="<?= htmlspecialchars($username); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
                <p class="form-note">
                    Password akan disimpan dalam bentuk hash.
                </p>
            </div>

            <div class="form-group">
                <label>NIDN</label>
                <input
                    type="text"
                    name="nidn"
                    placeholder="Masukkan NIDN dosen"
                    value="<?= htmlspecialchars($nidn); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Program Studi</label>
                <input
                    type="text"
                    name="program_studi"
                    placeholder="Masukkan program studi"
                    value="<?= htmlspecialchars($program_studi); ?>"
                    required
                >
            </div>

            <div class="button-group">
                <button type="submit" name="simpan" class="save-button">
                    Simpan Dosen
                </button>

                <a href="dosen.php" class="cancel-button">
                    Batal
                </a>
            </div>

        </form>

    </div>

</body>
</html>