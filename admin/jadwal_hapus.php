<?php
session_start();
require_once "../config/koneksi.php";

// Hanya admin yang boleh mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Hanya menerima permintaan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: jadwal.php");
    exit;
}

// Pastikan ID jadwal tersedia dan valid
if (
    !isset($_POST['id_jadwal']) ||
    !ctype_digit((string) $_POST['id_jadwal']) ||
    (int) $_POST['id_jadwal'] <= 0
) {
    die("ID jadwal tidak valid.");
}

$id_jadwal = (int) $_POST['id_jadwal'];

// Siapkan query penghapusan
$hapus = mysqli_prepare(
    $koneksi,
    "DELETE FROM jadwal WHERE id_jadwal = ?"
);

if (!$hapus) {
    die("Gagal menyiapkan penghapusan: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param($hapus, "i", $id_jadwal);

try {
    if (mysqli_stmt_execute($hapus)) {
        if (mysqli_stmt_affected_rows($hapus) === 1) {
            header("Location: jadwal.php");
            exit;
        } else {
            echo "Jadwal tidak ditemukan atau sudah terhapus.";
        }
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() == 1451) {
        echo "Jadwal tidak dapat dihapus karena sudah memiliki sesi presensi. Data jadwal dan riwayat presensi tetap dipertahankan.";
    } else {
        echo "Terjadi kesalahan saat menghapus jadwal.";
    }
}

mysqli_stmt_close($hapus);
?>