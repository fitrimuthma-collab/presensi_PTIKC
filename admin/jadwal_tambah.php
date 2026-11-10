<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = "";

$id_mk = "";
$id_dosen = "";
$hari = "";
$jam_mulai = "";
$jam_selesai = "";
$ruang = "";
$kelas = "";

// Ambil data mata kuliah
$query_mk = mysqli_query(
    $koneksi,
    "SELECT id_mk, kode_mk, nama_mk
     FROM mata_kuliah
     ORDER BY nama_mk ASC"
);

// Ambil data dosen
$query_dosen = mysqli_query(
    $koneksi,
    "SELECT dosen.id_dosen, users.nama
     FROM dosen
     INNER JOIN users ON dosen.id_user = users.id_user
     ORDER BY users.nama ASC"
);

// Proses form ketika tombol Simpan ditekan
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_mk = (int) ($_POST['id_mk'] ?? 0);
    $id_dosen = (int) ($_POST['id_dosen'] ?? 0);
    $hari = $_POST['hari'] ?? '';
    $jam_mulai = $_POST['jam_mulai'] ?? '';
    $jam_selesai = $_POST['jam_selesai'] ?? '';
    $ruang = trim($_POST['ruang'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');

    $daftar_hari = [
        "Senin", "Selasa", "Rabu", "Kamis",
        "Jumat", "Sabtu", "Minggu"
    ];

    if (
        $id_mk <= 0 || $id_dosen <= 0 ||
        !in_array($hari, $daftar_hari, true) ||
        empty($jam_mulai) || empty($jam_selesai) ||
        $jam_mulai >= $jam_selesai ||
        $ruang == "" || $kelas == ""
    ) {
        $pesan = "Semua data wajib diisi dan jam selesai harus setelah jam mulai.";
    } else {
        // Pastikan mata kuliah dan dosen benar-benar tersedia
        $cek_mk = mysqli_prepare(
            $koneksi,
            "SELECT id_mk FROM mata_kuliah WHERE id_mk = ?"
        );

        mysqli_stmt_bind_param($cek_mk, "i", $id_mk);
        mysqli_stmt_execute($cek_mk);
        $hasil_mk = mysqli_stmt_get_result($cek_mk);

        $cek_dosen = mysqli_prepare(
            $koneksi,
            "SELECT id_dosen FROM dosen WHERE id_dosen = ?"
        );

        mysqli_stmt_bind_param($cek_dosen, "i", $id_dosen);
        mysqli_stmt_execute($cek_dosen);
        $hasil_dosen = mysqli_stmt_get_result($cek_dosen);

        if (
            mysqli_num_rows($hasil_mk) == 0 ||
            mysqli_num_rows($hasil_dosen) == 0
        ) {
            $pesan = "Mata kuliah atau dosen yang dipilih tidak valid.";
        } else {
            $query = mysqli_prepare(
                $koneksi,
                "INSERT INTO jadwal
                (id_mk, id_dosen, hari, jam_mulai, jam_selesai, ruang, kelas)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "iisssss",
                $id_mk,
                $id_dosen,
                $hari,
                $jam_mulai,
                $jam_selesai,
                $ruang,
                $kelas
            );

            if (mysqli_stmt_execute($query)) {
                header("Location: jadwal.php");
                exit;
            } else {
                $pesan = "Gagal menyimpan jadwal: " . mysqli_stmt_error($query);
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
    <title>Tambah Jadwal Kuliah</title>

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

        .empty-warning {
            background: #f8f0df;
            color: #8a7040;
            padding: 17px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .management-links {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .management-links a {
            display: inline-block;
            text-decoration: none;
            background: #eee4ed;
            color: #735d78;
            padding: 10px 15px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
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

        input,
        select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dfd3df;
            border-radius: 10px;
            background: #fffdfb;
            font-size: 14px;
            color: #514653;
            outline: none;
            transition: 0.2s;
            font-family: inherit;
        }

        input:focus,
        select:focus {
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
            <h1>Tambah Jadwal Kuliah</h1>
            <p>Tambahkan jadwal perkuliahan baru ke dalam sistem presensi PTIK C.</p>
        </div>

        <a href="jadwal.php" class="back-button">
            ← Kembali ke Data Jadwal
        </a>

        <?php if ($pesan != ""): ?>
            <div class="error">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($query_mk) == 0 || mysqli_num_rows($query_dosen) == 0): ?>

            <div class="empty-warning">
                Data mata kuliah atau dosen masih kosong.
                Tambahkan data tersebut terlebih dahulu sebelum membuat jadwal.
            </div>

            <div class="management-links">
                <a href="mata_kuliah.php">Kelola Mata Kuliah</a>
                <a href="dosen.php">Kelola Data Dosen</a>
            </div>

        <?php else: ?>

            <form method="POST" action="">

                <div class="form-group">
                    <label>Mata Kuliah</label>
                    <select name="id_mk" required>
                        <option value="">-- Pilih Mata Kuliah --</option>

                        <?php while ($mk = mysqli_fetch_assoc($query_mk)): ?>
                            <option
                                value="<?= $mk['id_mk']; ?>"
                                <?= ($id_mk == $mk['id_mk']) ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($mk['kode_mk'] . " - " . $mk['nama_mk']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Dosen Pengampu</label>
                    <select name="id_dosen" required>
                        <option value="">-- Pilih Dosen --</option>

                        <?php while ($dosen = mysqli_fetch_assoc($query_dosen)): ?>
                            <option
                                value="<?= $dosen['id_dosen']; ?>"
                                <?= ($id_dosen == $dosen['id_dosen']) ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($dosen['nama']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Hari</label>
                    <select name="hari" required>
                        <option value="">-- Pilih Hari --</option>

                        <?php
                        $daftar_hari = [
                            "Senin", "Selasa", "Rabu", "Kamis",
                            "Jumat", "Sabtu", "Minggu"
                        ];

                        foreach ($daftar_hari as $nama_hari):
                        ?>
                            <option
                                value="<?= $nama_hari; ?>"
                                <?= ($hari == $nama_hari) ? 'selected' : ''; ?>
                            >
                                <?= $nama_hari; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jam Mulai</label>
                    <input
                        type="time"
                        name="jam_mulai"
                        value="<?= htmlspecialchars($jam_mulai); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Jam Selesai</label>
                    <input
                        type="time"
                        name="jam_selesai"
                        value="<?= htmlspecialchars($jam_selesai); ?>"
                        required
                    >
                    <p class="form-note">
                        Jam selesai harus setelah jam mulai.
                    </p>
                </div>

                <div class="form-group">
                    <label>Ruang</label>
                    <input
                        type="text"
                        name="ruang"
                        placeholder="Contoh: Lab Komputer 1"
                        value="<?= htmlspecialchars($ruang); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Kelas</label>
                    <input
                        type="text"
                        name="kelas"
                        placeholder="Contoh: PTIK C 2024"
                        value="<?= htmlspecialchars($kelas); ?>"
                        required
                    >
                </div>

                <div class="button-group">
                    <button type="submit" class="save-button">
                        Simpan Jadwal
                    </button>

                    <a href="jadwal.php" class="cancel-button">
                        Batal
                    </a>
                </div>

            </form>

        <?php endif; ?>

    </div>

</body>
</html>