<?php
session_start();
require_once "../config/koneksi.php";

// Pastikan hanya admin yang bisa menghapus dosen
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// Penghapusan hanya boleh melalui metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dosen.php");
    exit;
}

// Ambil ID dosen
$id_dosen = $_POST['id_dosen'] ?? '';

if (!ctype_digit((string) $id_dosen) || (int) $id_dosen < 1) {
    die("ID dosen tidak valid.");
}

$id_dosen = (int) $id_dosen;

// Periksa apakah dosen terdaftar
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT id_user FROM dosen WHERE id_dosen = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_dosen);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data dosen tidak ditemukan.");
}

$id_user = (int) $data['id_user'];

// Periksa apakah dosen sudah memiliki jadwal
$cek_jadwal = mysqli_prepare(
    $koneksi,
    "SELECT id_jadwal FROM jadwal WHERE id_dosen = ? LIMIT 1"
);

mysqli_stmt_bind_param($cek_jadwal, "i", $id_dosen);
mysqli_stmt_execute($cek_jadwal);
$hasil_jadwal = mysqli_stmt_get_result($cek_jadwal);
$ada_jadwal = mysqli_num_rows($hasil_jadwal) > 0;
mysqli_stmt_close($cek_jadwal);

if ($ada_jadwal) {
    echo "<script>
        alert('Dosen tidak dapat dihapus karena masih memiliki jadwal kuliah.');
        window.location.href = 'dosen.php';
    </script>";
    exit;
}

// Hapus data dosen dan akun pengguna dalam satu transaksi
try {
    mysqli_begin_transaction($koneksi);

    // Hapus data dari tabel dosen terlebih dahulu
    $hapus_dosen = mysqli_prepare(
        $koneksi,
        "DELETE FROM dosen WHERE id_dosen = ?"
    );

    mysqli_stmt_bind_param($hapus_dosen, "i", $id_dosen);

    if (!mysqli_stmt_execute($hapus_dosen)) {
        throw new Exception("Gagal menghapus data dosen.");
    }

    mysqli_stmt_close($hapus_dosen);

    // Setelah itu hapus akun dari tabel users
    $hapus_user = mysqli_prepare(
        $koneksi,
        "DELETE FROM users WHERE id_user = ?"
    );

    mysqli_stmt_bind_param($hapus_user, "i", $id_user);

    if (!mysqli_stmt_execute($hapus_user)) {
        throw new Exception("Gagal menghapus akun pengguna.");
    }

    mysqli_stmt_close($hapus_user);

    mysqli_commit($koneksi);

    header("Location: dosen.php");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);

    die("Penghapusan gagal. Data mungkin masih terhubung dengan data lain.");
}
?>