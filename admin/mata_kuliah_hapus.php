<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: mata_kuliah.php");
    exit;
}

$id_mk = $_POST['id_mk'] ?? '';

if (!ctype_digit((string)$id_mk) || (int)$id_mk < 1) {
    die("ID mata kuliah tidak valid.");
}

$id_mk = (int)$id_mk;

// Periksa apakah mata kuliah masih digunakan dalam jadwal
$cek = mysqli_prepare(
    $koneksi,
    "SELECT id_jadwal FROM jadwal WHERE id_mk = ? LIMIT 1"
);

mysqli_stmt_bind_param($cek, "i", $id_mk);
mysqli_stmt_execute($cek);
$hasil = mysqli_stmt_get_result($cek);
$ada_jadwal = mysqli_num_rows($hasil) > 0;
mysqli_stmt_close($cek);

if ($ada_jadwal) {
    echo "<script>
        alert('Mata kuliah tidak dapat dihapus karena masih digunakan dalam jadwal.');
        window.location.href = 'mata_kuliah.php';
    </script>";
    exit;
}

// Hapus mata kuliah
$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM mata_kuliah WHERE id_mk = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_mk);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: mata_kuliah.php");
    exit;
}

mysqli_stmt_close($stmt);

echo "<script>
    alert('Mata kuliah gagal dihapus.');
    window.location.href = 'mata_kuliah.php';
</script>";
exit;
?>