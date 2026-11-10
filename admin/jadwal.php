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
        jadwal.id_jadwal,
        mata_kuliah.kode_mk,
        mata_kuliah.nama_mk,
        users.nama AS nama_dosen,
        jadwal.hari,
        jadwal.jam_mulai,
        jadwal.jam_selesai,
        jadwal.ruang,
        jadwal.kelas
     FROM jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     INNER JOIN dosen
        ON jadwal.id_dosen = dosen.id_dosen
     INNER JOIN users
        ON dosen.id_user = users.id_user
     ORDER BY
        FIELD(jadwal.hari,
            'Senin', 'Selasa', 'Rabu',
            'Kamis', 'Jumat', 'Sabtu', 'Minggu'
        ),
        jadwal.jam_mulai ASC"
);

if (!$query) {
    die("Gagal mengambil data jadwal: " . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jadwal Kuliah PTIK C</title>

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
            max-width: 1250px;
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
            min-width: 1100px;
            border-collapse: collapse;
        }

        th {
            background: #eee4ed;
            color: #66516b;
            padding: 15px 12px;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee7ed;
            font-size: 13px;
            color: #625666;
            white-space: nowrap;
        }

        tbody tr:hover {
            background: #fbf5fa;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .course-code {
            color: #806889;
            font-weight: 600;
        }

        .class-badge {
            display: inline-block;
            background: #eee4ed;
            color: #735d78;
            padding: 5px 10px;
            border-radius: 7px;
            font-size: 12px;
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
                <h1>Data Jadwal Kuliah</h1>
                <p>Kelola jadwal perkuliahan mahasiswa PTIK C.</p>
            </div>

            <a href="jadwal_tambah.php" class="add-button">
                + Tambah Jadwal
            </a>
        </div>

        <div class="toolbar">
            <a href="dashboard.php" class="back-button">
                ← Kembali ke Dashboard
            </a>
        </div>

        <h3 class="section-title">Daftar Jadwal Kuliah</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>Dosen</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Ruang</th>
                        <th>Kelas</th>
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

                        <td class="course-code">
                            <?= htmlspecialchars($data['kode_mk']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['nama_mk']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['nama_dosen']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['hari']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['jam_mulai']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['jam_selesai']); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($data['ruang']); ?>
                        </td>

                        <td>
                            <span class="class-badge">
                                <?= htmlspecialchars($data['kelas']); ?>
                            </span>
                        </td>

                        <td>
                            <div class="action">
                                <a
                                    href="jadwal_edit.php?id=<?= $data['id_jadwal']; ?>"
                                    class="edit-button"
                                >
                                    Edit
                                </a>

                                <form
                                    action="jadwal_hapus.php"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus jadwal ini?');"
                                >
                                    <input
                                        type="hidden"
                                        name="id_jadwal"
                                        value="<?= $data['id_jadwal']; ?>"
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
                        <td colspan="10" class="empty">
                            Belum ada jadwal kuliah.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>