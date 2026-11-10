<?php
session_start();
require_once "../config/koneksi.php";

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string(
        $koneksi,
        $_POST['username']
    );

    $password = $_POST['password'];
    $role_pilihan = $_POST['role'];

    // Periksa apakah username tersedia
    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM users WHERE username = '$username'"
    );

    if (mysqli_num_rows($query) === 1) {
        $user = mysqli_fetch_assoc($query);

        // Periksa password
        if (password_verify($password, $user['password'])) {

            // Periksa kecocokan role
            if ($user['role'] !== $role_pilihan) {
                $error = "Pilihan login tidak sesuai dengan akun Anda.";
            } else {
                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];

                if ($user['role'] == 'admin') {
                    header("Location: ../admin/dashboard.php");
                    exit;
                } elseif ($user['role'] == 'dosen') {
                    header("Location: ../dosen/dashboard.php");
                    exit;
                } elseif ($user['role'] == 'mahasiswa') {
                    header("Location: ../mahasiswa/dashboard.php");
                    exit;
                } else {
                    $error = "Role pengguna tidak valid.";
                }
            }

        } else {
            $error = "Password salah.";
        }

    } else {
        $error = "Username tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Presensi PTIK C</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #cbb9c9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #59485e;
        }

        .login-container {
            width: 100%;
            max-width: 950px;
            min-height: 540px;
            display: flex;
            background: #f8f0e8;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(75, 48, 75, 0.15);
        }

        .login-info {
            width: 45%;
            background: #e8dce7;
            padding: 55px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand {
            font-size: 27px;
            font-weight: bold;
            color: #634d69;
            margin-bottom: 45px;
        }

.illustration {
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: #c8b1c9;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.illustration img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

        .login-info h1 {
            font-size: 29px;
            line-height: 1.3;
            margin-bottom: 15px;
        }

        .login-info p {
            color: #837487;
            font-size: 14px;
            line-height: 1.8;
        }

        .login-form {
            flex: 1;
            padding: 55px 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-form h2 {
            font-size: 25px;
            margin-bottom: 10px;
            color: #59445f;
        }

        .subtitle {
            font-size: 13px;
            color: #98899a;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 9px;
            color: #6d5b71;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #dfd1df;
            border-radius: 12px;
            background: #fffaf5;
            outline: none;
            color: #59485e;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #a78bad;
            box-shadow: 0 0 0 3px rgba(167, 139, 173, 0.15);
        }

        .error-message {
            background: #f5dfe4;
            color: #a34f67;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 12px;
            background: #806786;
            color: white;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
            cursor: pointer;
            transition: 0.2s;
            margin-top: 5px;
        }

        button:hover {
            background: #694f70;
            transform: translateY(-2px);
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 11px;
            color: #a194a0;
        }

        @media (max-width: 700px) {
            .login-container {
                flex-direction: column;
                max-width: 430px;
            }

            .login-info {
                width: 100%;
                padding: 30px;
                min-height: 230px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .illustration {
                display: none;
            }

            .login-info h1 {
                font-size: 23px;
            }

            .login-form {
                padding: 35px 28px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <section class="login-info">

        <div class="brand">PRESENSI KELAS</div>

        <div class="illustration">
          <img src="../assets/img/logo-presensi.png" alt="Logo Presensi PTIK C">
        </div>

        <h1>HELLO, WELCOME!</h1>

        <p>
            Sistem Presensi Online PTIK C.
            Kelola dan pantau kehadiran perkuliahan
            dengan lebih mudah dan praktis.
        </p>

    </section>

    <section class="login-form">

        <h2>Selamat Datang</h2>

        <p class="subtitle">
            Silakan masuk menggunakan akun Anda.
        </p>

        <?php if ($error != ""): ?>
            <div class="error-message">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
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
            </div>

            <div class="form-group">
                <label>Masuk Sebagai</label>

                <select name="role" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="admin">Admin</option>
                    <option value="dosen">Dosen</option>
                    <option value="mahasiswa">Mahasiswa</option>
                </select>
            </div>

            <button type="submit" name="login">
                MASUK
            </button>

        </form>

        <div class="footer">
            Sistem Presensi Online PTIK C &copy; 2026
        </div>

    </section>

</div>

</body>
</html>