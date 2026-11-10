<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$query = mysqli_query(
    $koneksi,
    "SELECT * FROM mata_kuliah
     ORDER BY nama_mk ASC"
);

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mata Kuliah PTIK C</title>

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
            padding: 35px 20px;
            color: #514653;
        }

        .container {
            max-width: 1150px;
            margin: auto;
            background: #fffaf5;
            padding: 35px;
            border-radius: 22px;
            box-shadow: 0 8px 25px rgba(75, 55, 75, 0.10);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 28px;
        }

        .header h1 {
            color: #66516b;
            font-size: 27px;
            margin-bottom: 7px;
        }

        .header p {
            color: #998b9a;
            font-size: 14px;
        }

        .add-button {
            display: inline-block;
            text-decoration: none;
            background: #9d829f;
            color: white;
            padding: 12px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s;
        }

        .add-button:hover {
            background: #846b87;
        }

        .toolbar {
            margin-bottom: 25px;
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
            transition: 0.2s;
        }

        .back-button:hover {
            background: #e2d2e2;
        }

        .section-title {
            color: #66516b;
            font-size: 19px;
            margin-bottom: 17px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #eadfe9;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        th {
            background: #eee4ed;
            color: #66516b;
            padding: 15px 14px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #eee7ed;
            font-size: 13px;
            color: #625666;
        }

        tbody tr:hover {
            background: #fbf5fa;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .code {
            font-weight: 600;
            color: #806889;
        }

        .sks {
            text-align: center;
            font-weight: 600;
        }

        .action {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .edit-button {
            display: inline-block;
            text-decoration: none;
            background: #eee4ed;
            color: #735d78;
            padding: 7px 12px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            border: none;
        }

        .edit-button:hover {
            background: #e2d2e2;
        }

        .delete-button {
            background: #f4dddd;
            color: #a45f63;
            padding: 7px 12px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }

        .delete-button:hover {
            background: #edcccc;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #998b9a;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .container {
                padding: 22px 16px;
            }

            .header h1 {
                font-size: 22px;
            }

            .header {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="header">
            <div>
                <h1>Data Mata Kuliah</h1>
                <p>Kelola daftar mata kuliah PTIK C.</p>
            </div>

            <a href="mata_kuliah_tambah.php" class="add-button">
                + Tambah Mata Kuliah
            </a>
        </div>

        <div class="toolbar">
            <a href="dashboard.php" class="back-button">
                ← Kembali ke Dashboard
            </a>
        </div>

        <h3 class="section-title">Daftar Mata Kuliah</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Mata Kuliah</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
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

                        <td class="code">
                            <?= htmlspecialchars($data['kode_mk']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['nama_mk']); ?>
                        </td>

                        <td class="sks">
                            <?= htmlspecialchars($data['sks']); ?>
                        </td>

                        <td>
                            <div class="action">
                                <a
                                    href="mata_kuliah_edit.php?id=<?= $data['id_mk']; ?>"
                                    class="edit-button"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="mata_kuliah_hapus.php"
                                    onsubmit="return confirm('Yakin ingin menghapus mata kuliah ini?');"
                                >
                                    <input
                                        type="hidden"
                                        name="id_mk"
                                        value="<?= $data['id_mk']; ?>"
                                    >

                                    <button type="submit" class="delete-button">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                    <?php if (mysqli_num_rows($query) == 0): ?>
                    <tr>
                        <td colspan="5" class="empty">
                            Belum ada data mata kuliah.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>