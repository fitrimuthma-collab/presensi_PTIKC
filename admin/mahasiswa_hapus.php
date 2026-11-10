<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan yang mengakses adalah admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil ID mahasiswa dari formulir
$id_mahasiswa = $_POST['id_mahasiswa'] ?? '';

if (!ctype_digit((string)$id_mahasiswa) || (int)$id_mahasiswa < 1) {
    die("ID mahasiswa tidak valid.");
}

$id_mahasiswa = (int)$id_mahasiswa;

// Cari akun pengguna yang terhubung
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_user FROM mahasiswa WHERE id_mahasiswa = ?"
);
mysqli_stmt_bind_param($stmt, "i", $id_mahasiswa);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

if (!$data) {
    die("Data mahasiswa tidak ditemukan.");
}

$id_user = $data['id_user'];

// Cek apakah mahasiswa punya riwayat presensi
$cek = mysqli_prepare(
    $koneksi,
    "SELECT id_presensi FROM presensi WHERE id_mahasiswa = ? LIMIT 1"
);
mysqli_stmt_bind_param($cek, "i", $id_mahasiswa);
mysqli_stmt_execute($cek);
$riwayat = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($riwayat) > 0) {
    die("Mahasiswa memiliki riwayat presensi, sehingga tidak bisa dihapus.");
}

// Hapus kedua data secara bersamaan
mysqli_begin_transaction($koneksi);

try {
    // Hapus data mahasiswa terlebih dahulu
    $hapus_mhs = mysqli_prepare(
        $koneksi,
        "DELETE FROM mahasiswa WHERE id_mahasiswa = ?"
    );
    mysqli_stmt_bind_param($hapus_mhs, "i", $id_mahasiswa);
    mysqli_stmt_execute($hapus_mhs);

    // Kemudian hapus akun pengguna
    $hapus_user = mysqli_prepare(
        $koneksi,
        "DELETE FROM users WHERE id_user = ?"
    );
    mysqli_stmt_bind_param($hapus_user, "i", $id_user);
    mysqli_stmt_execute($hapus_user);

    mysqli_commit($koneksi);

    header("Location: mahasiswa.php");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    die("Gagal menghapus data mahasiswa.");
}
?>