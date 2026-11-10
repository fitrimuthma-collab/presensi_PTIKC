<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$query = mysqli_query(
    $koneksi,
    "SELECT 
        mahasiswa.id_mahasiswa,
        users.nama,
        users.username,
        mahasiswa.nim,
        mahasiswa.kelas,
        mahasiswa.angkatan
     FROM mahasiswa
     INNER JOIN users 
        ON mahasiswa.id_user = users.id_user
     ORDER BY users.nama"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa</title>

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
            max-width: 1200px;
            margin: auto;
            background: #f8f0e8;
            min-height: 650px;
            border-radius: 22px;
            padding: 35px;
            box-shadow: 0 12px 35px rgba(75, 48, 75, 0.12);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 25px;
            color: #59445f;
            margin-bottom: 8px;
        }

        .header p {
            color: #928394;
            font-size: 13px;
        }

        .button {
            display: inline-block;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 11px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.2s;
        }

        .btn-tambah {
            background: #806786;
            color: white;
        }

        .btn-tambah:hover {
            background: #694f70;
        }

        .btn-kembali {
            background: #e9dddc;
            color: #65536b;
        }

        .btn-kembali:hover {
            background: #ddcecf;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .toolbar h2 {
            font-size: 18px;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: #fffaf5;
            border-radius: 16px;
            padding: 12px;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            background: #e9dddc;
            color: #65536b;
            padding: 15px 12px;
            text-align: left;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee4eb;
            color: #6e6172;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .aksi {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .aksi form {
            margin: 0;
        }

        .btn-edit,
        .btn-hapus {
            padding: 8px 13px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
            display: inline-block;
        }

        .btn-edit {
            background: #806786;
            color: white;
        }

        .btn-edit:hover {
            background: #694f70;
        }

        .btn-hapus {
            background: #efd9df;
            color: #a34f67;
        }

        .btn-hapus:hover {
            background: #e8c6d0;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #968899;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #a194a0;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .container {
                padding: 22px 15px;
            }

            .header h1 {
                font-size: 21px;
            }

            .header {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="header">
        <div>
            <h1>Data Mahasiswa</h1>
            <p>Pengelolaan data mahasiswa PTIK C.</p>
        </div>

        <a href="mahasiswa_tambah.php" class="button btn-tambah">
            + Tambah Mahasiswa
        </a>
    </header>

    <div class="toolbar">
        <h2>Daftar Mahasiswa</h2>

        <a href="dashboard.php" class="button btn-kembali">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="table-container">

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>NIM</th>
                    <th>Kelas</th>
                    <th>Angkatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php
                $no = 1;

                while ($data = mysqli_fetch_assoc($query)):
                ?>

                <tr>
                    <td><?= $no++; ?></td>

                    <td>
                        <?= htmlspecialchars($data['nama']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['username']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['nim']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['kelas']); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($data['angkatan']); ?>
                    </td>

                    <td>
                        <div class="aksi">

                            <a
                                class="btn-edit"
                                href="mahasiswa_edit.php?id=<?= $data['id_mahasiswa']; ?>"
                            >
                                Edit
                            </a>

                            <form
                                action="mahasiswa_hapus.php"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus mahasiswa ini?');"
                            >

                                <input
                                    type="hidden"
                                    name="id_mahasiswa"
                                    value="<?= $data['id_mahasiswa']; ?>"
                                >

                                <button type="submit" class="btn-hapus">
                                    Hapus
                                </button>

                            </form>

                        </div>
                    </td>
                </tr>

                <?php endwhile; ?>

                <?php if (mysqli_num_rows($query) == 0): ?>
                    <tr>
                        <td colspan="7" class="empty-message">
                            Belum ada data mahasiswa.
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>

    </div>

    <div class="footer">
        Sistem Presensi Online PTIK C &copy; 2026
    </div>

</div>

</body>
</html>