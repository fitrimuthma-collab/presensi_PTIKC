<?php
session_start();

require_once "../config/koneksi.php";

// Pastikan pengguna sudah login sebagai dosen
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

// Proses penutupan hanya boleh melalui POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

// Validasi ID sesi
if (
    !isset($_POST['id_sesi']) ||
    !ctype_digit((string) $_POST['id_sesi']) ||
    (int) $_POST['id_sesi'] <= 0
) {
    die("ID sesi tidak valid.");
}

$id_sesi = (int) $_POST['id_sesi'];

// Ambil ID dosen berdasarkan akun yang sedang login
$id_user = $_SESSION['id_user'];

$query_dosen = mysqli_prepare(
    $koneksi,
    "SELECT id_dosen FROM dosen WHERE id_user = ?"
);

mysqli_stmt_bind_param($query_dosen, "i", $id_user);
mysqli_stmt_execute($query_dosen);

$hasil_dosen = mysqli_stmt_get_result($query_dosen);
$data_dosen = mysqli_fetch_assoc($hasil_dosen);

if (!$data_dosen) {
    die("Data dosen tidak ditemukan.");
}

$id_dosen = $data_dosen['id_dosen'];

// Pastikan sesi tersebut milik dosen yang sedang login
$query_sesi = mysqli_prepare(
    $koneksi,
    "SELECT s.id_jadwal
     FROM sesi_presensi s
     JOIN jadwal j ON s.id_jadwal = j.id_jadwal
     WHERE s.id_sesi = ?
     AND j.id_dosen = ?
     AND s.status = 'dibuka'"
);

mysqli_stmt_bind_param($query_sesi, "ii", $id_sesi, $id_dosen);
mysqli_stmt_execute($query_sesi);

$hasil_sesi = mysqli_stmt_get_result($query_sesi);
$data_sesi = mysqli_fetch_assoc($hasil_sesi);

if (!$data_sesi) {
    die("Sesi tidak ditemukan, sudah ditutup, atau bukan milik Anda.");
}

$id_jadwal = $data_sesi['id_jadwal'];

// Tutup sesi presensi
$query_tutup = mysqli_prepare(
    $koneksi,
    "UPDATE sesi_presensi
     SET jam_tutup = CURTIME(),
         status = 'ditutup'
     WHERE id_sesi = ?
     AND status = 'dibuka'"
);

mysqli_stmt_bind_param($query_tutup, "i", $id_sesi);

if (mysqli_stmt_execute($query_tutup)) {

    if (mysqli_stmt_affected_rows($query_tutup) === 1) {
        header("Location: sesi_buka.php?id_jadwal=" . $id_jadwal);
        exit;
    } else {
        echo "Sesi gagal ditutup atau sudah ditutup sebelumnya.";
    }

} else {
    echo "Terjadi kesalahan saat menutup sesi: "
        . mysqli_error($koneksi);
}
?>