<?php
session_start();
require_once "../config/koneksi.php";

// Hanya dosen yang boleh mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'dosen') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Validasi ID sesi
if (
    !isset($_GET['id_sesi']) ||
    !ctype_digit((string) $_GET['id_sesi']) ||
    (int) $_GET['id_sesi'] <= 0
) {
    die("ID sesi tidak valid.");
}

$id_sesi = (int) $_GET['id_sesi'];

// Pastikan sesi milik dosen yang login
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        s.id_sesi,
        s.tanggal,
        s.status,
        mk.nama_mk,
        j.kelas
     FROM sesi_presensi s
     JOIN jadwal j ON s.id_jadwal = j.id_jadwal
     JOIN dosen d ON j.id_dosen = d.id_dosen
     JOIN mata_kuliah mk ON j.id_mk = mk.id_mk
     WHERE s.id_sesi = ? AND d.id_user = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id_sesi, $id_user);
mysqli_stmt_execute($stmt);
$result_sesi = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result_sesi) !== 1) {
    die("Sesi tidak ditemukan atau akses ditolak.");
}

$sesi = mysqli_fetch_assoc($result_sesi);

// Ambil semua mahasiswa dan status presensi
$stmt_mhs = mysqli_prepare(
    $koneksi,
    "SELECT
        m.nim,
        u.nama,
        p.waktu_presensi,
        p.status AS status_presensi
     FROM mahasiswa m
     JOIN users u ON m.id_user = u.id_user
     LEFT JOIN presensi p
        ON p.id_mahasiswa = m.id_mahasiswa
        AND p.id_sesi = ?
     WHERE LOCATE(
        LOWER(TRIM(m.kelas)),
        LOWER(TRIM(?))
     ) > 0
     ORDER BY u.nama ASC"
);

mysqli_stmt_bind_param(
    $stmt_mhs,
    "is",
    $id_sesi,
    $sesi['kelas']
);

mysqli_stmt_execute($stmt_mhs);
$result_mhs = mysqli_stmt_get_result($stmt_mhs);

// Nama file laporan
$nama_file = "Rekap_Presensi_" . $id_sesi . ".csv";

// Header download CSV
header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nama_file\"");

// Buka output
$output = fopen("php://output", "w");

// BOM agar karakter UTF-8 terbaca Excel
fwrite($output, "\xEF\xBB\xBF");

// Informasi laporan
fputcsv($output, ["REKAP PRESENSI MAHASISWA"], ";");
fputcsv($output, ["Mata Kuliah", $sesi['nama_mk']], ";");
fputcsv($output, ["Kelas", $sesi['kelas']], ";");
fputcsv($output, ["Tanggal", $sesi['tanggal']], ";");
fputcsv($output, [], ";");

// Judul kolom
fputcsv(
    $output,
    ["No", "NIM", "Nama Mahasiswa", "Waktu Presensi", "Status"],
    ";"
);

$no = 1;

while ($data = mysqli_fetch_assoc($result_mhs)) {
    $status = $data['status_presensi'] == 'hadir'
        ? 'Hadir'
        : 'Belum Hadir';

    fputcsv(
        $output,
        [
            $no++,
            $data['nim'],
            $data['nama'],
            $data['waktu_presensi'] ?? '-',
            $status
        ],
        ";"
    );
}

fclose($output);
exit;
?>