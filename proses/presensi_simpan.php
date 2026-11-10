<?php
session_start();

require_once "../config/koneksi.php";

// 1. Pastikan pengguna sudah login sebagai mahasiswa
if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'mahasiswa'
) {
    header("Location: ../auth/login.php");
    exit;
}

// 2. Proses hanya boleh menggunakan metode POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../mahasiswa/presensi.php");
    exit;
}

// 3. Periksa ID sesi
if (
    !isset($_POST['id_sesi']) ||
    !ctype_digit((string) $_POST['id_sesi']) ||
    (int) $_POST['id_sesi'] <= 0
) {
    die("ID sesi presensi tidak valid.");
}

$id_sesi = (int) $_POST['id_sesi'];
$id_user = (int) $_SESSION['id_user'];

// 4. Ambil identitas mahasiswa
$query_mahasiswa = mysqli_prepare(
    $koneksi,
    "SELECT id_mahasiswa, kelas
     FROM mahasiswa
     WHERE id_user = ?"
);

mysqli_stmt_bind_param(
    $query_mahasiswa,
    "i",
    $id_user
);

mysqli_stmt_execute($query_mahasiswa);

$hasil_mahasiswa = mysqli_stmt_get_result($query_mahasiswa);
$data_mahasiswa = mysqli_fetch_assoc($hasil_mahasiswa);

if (!$data_mahasiswa) {
    die("Data mahasiswa tidak ditemukan.");
}

$id_mahasiswa = (int) $data_mahasiswa['id_mahasiswa'];
$kelas = $data_mahasiswa['kelas'];

// 5. Pastikan sesi masih dibuka, berlaku hari ini,
//    dan jadwal sesuai dengan kelas mahasiswa
$query_sesi = mysqli_prepare(
    $koneksi,
    "SELECT s.id_sesi
     FROM sesi_presensi s
     JOIN jadwal j ON s.id_jadwal = j.id_jadwal
     WHERE s.id_sesi = ?
     AND s.status = 'dibuka'
     AND s.tanggal = CURDATE()
     AND LOWER(j.kelas) LIKE CONCAT('%', LOWER(?), '%')"
);

mysqli_stmt_bind_param(
    $query_sesi,
    "is",
    $id_sesi,
    $kelas
);

mysqli_stmt_execute($query_sesi);

$hasil_sesi = mysqli_stmt_get_result($query_sesi);
$data_sesi = mysqli_fetch_assoc($hasil_sesi);

if (!$data_sesi) {
    die("Sesi presensi tidak aktif, sudah ditutup, atau bukan untuk kelas Anda.");
}

// 6. Pastikan foto dikirim dari kamera
if (!isset($_POST['foto']) || empty($_POST['foto'])) {
    die("Foto bukti presensi belum dikirim.");
}

$data_foto = $_POST['foto'];

// 7. Validasi format foto JPEG
if (
    !preg_match(
        '/^data:image\/jpeg;base64,([A-Za-z0-9+\/=\r\n]+)$/',
        $data_foto,
        $cocok
    )
) {
    die("Format foto tidak valid. Gunakan foto JPEG dari kamera.");
}

$isi_base64 = preg_replace('/\s+/', '', $cocok[1]);

$foto = base64_decode($isi_base64, true);

if ($foto === false || strlen($foto) == 0) {
    die("Data foto tidak dapat dibaca.");
}

// 8. Batasi ukuran foto maksimal 5 MB
if (strlen($foto) > 5 * 1024 * 1024) {
    die("Ukuran foto terlalu besar. Maksimal 5 MB.");
}

// 9. Pastikan file benar-benar gambar JPEG
$info_gambar = getimagesizefromstring($foto);

if (
    $info_gambar === false ||
    $info_gambar['mime'] !== 'image/jpeg'
) {
    die("File yang dikirim bukan gambar JPEG yang valid.");
}

// 10. Siapkan folder penyimpanan foto
$folder_foto = "../uploads/bukti_presensi/";

if (!is_dir($folder_foto) || !is_writable($folder_foto)) {
    die("Folder penyimpanan foto tidak ditemukan atau tidak dapat ditulis.");
}

// 11. Buat nama file acak
$nama_file = "presensi_" .
    $id_mahasiswa . "_" .
    bin2hex(random_bytes(8)) . ".jpg";

$lokasi_foto = $folder_foto . $nama_file;

// Simpan foto ke folder
if (file_put_contents($lokasi_foto, $foto, LOCK_EX) === false) {
    die("Foto gagal disimpan ke folder.");
}

// 12. Simpan data presensi ke database
$path_database = "uploads/bukti_presensi/" . $nama_file;

$query_simpan = mysqli_prepare(
    $koneksi,
    "INSERT INTO presensi
     (id_sesi, id_mahasiswa, waktu_presensi, status, foto_bukti)
     VALUES (?, ?, NOW(), 'hadir', ?)"
);

mysqli_stmt_bind_param(
    $query_simpan,
    "iis",
    $id_sesi,
    $id_mahasiswa,
    $path_database
);

try {
    if (mysqli_stmt_execute($query_simpan)) {
        header("Location: ../mahasiswa/riwayat.php?presensi=berhasil");
        exit;
    }
} catch (mysqli_sql_exception $error) {

    // Hapus foto jika penyimpanan database gagal
    if (file_exists($lokasi_foto)) {
        unlink($lokasi_foto);
    }

    // Tangani presensi ganda
    if ($error->getCode() == 1062) {
        header("Location: ../mahasiswa/presensi.php?error=duplikat");
        exit;
    }

    die("Terjadi kesalahan saat menyimpan presensi. Silakan coba kembali.");
}
?>