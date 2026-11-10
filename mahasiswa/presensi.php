<?php
session_start();

require_once "../config/koneksi.php";

// Pastikan hanya mahasiswa yang bisa mengakses
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'mahasiswa') {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];

// Ambil data mahasiswa
$stmt_mahasiswa = mysqli_prepare(
    $koneksi,
    "SELECT id_mahasiswa, nama, nim, kelas
     FROM mahasiswa
     INNER JOIN users
        ON mahasiswa.id_user = users.id_user
     WHERE mahasiswa.id_user = ?"
);

mysqli_stmt_bind_param($stmt_mahasiswa, "i", $id_user);
mysqli_stmt_execute($stmt_mahasiswa);

$hasil_mahasiswa = mysqli_stmt_get_result($stmt_mahasiswa);
$data_mahasiswa = mysqli_fetch_assoc($hasil_mahasiswa);

if (!$data_mahasiswa) {
    die("Data mahasiswa tidak ditemukan.");
}

$id_mahasiswa = (int) $data_mahasiswa['id_mahasiswa'];
$kelas = trim($data_mahasiswa['kelas']);

// Ambil sesi presensi yang sedang dibuka untuk kelas mahasiswa
$stmt_sesi = mysqli_prepare(
    $koneksi,
    "SELECT
        sesi_presensi.id_sesi,
        sesi_presensi.tanggal,
        sesi_presensi.jam_buka,
        mata_kuliah.kode_mk,
        mata_kuliah.nama_mk,
        jadwal.hari,
        jadwal.jam_mulai,
        jadwal.jam_selesai,
        jadwal.ruang,
        jadwal.kelas,
        users.nama AS nama_dosen
     FROM sesi_presensi
     INNER JOIN jadwal
        ON sesi_presensi.id_jadwal = jadwal.id_jadwal
     INNER JOIN mata_kuliah
        ON jadwal.id_mk = mata_kuliah.id_mk
     INNER JOIN dosen
        ON jadwal.id_dosen = dosen.id_dosen
     INNER JOIN users
        ON dosen.id_user = users.id_user
     WHERE LOWER(jadwal.kelas) LIKE CONCAT('%', LOWER(?), '%')
       AND sesi_presensi.tanggal = CURDATE()
       AND sesi_presensi.status = 'dibuka'
     ORDER BY sesi_presensi.jam_buka DESC"
);

mysqli_stmt_bind_param($stmt_sesi, "s", $kelas);
mysqli_stmt_execute($stmt_sesi);

$hasil_sesi = mysqli_stmt_get_result($stmt_sesi);
$total_sesi = mysqli_num_rows($hasil_sesi);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Presensi Mahasiswa</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            min-height: 100vh;
            background: #eeeaf5;
            color: #51475f;
            padding: 35px;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .header {
            background: #dcd2ed;
            padding: 30px 35px;
            border-radius: 22px;
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 27px;
            color: #55466e;
            margin-bottom: 8px;
        }

        .header p {
            color: #746886;
            font-size: 14px;
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            text-decoration: none;
            color: #695583;
            font-weight: 600;
            font-size: 14px;
        }

        .back-link:hover {
            color: #49365f;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 24px;
        }

        .profile-card {
            background: #fffdf9;
            padding: 22px;
            border-radius: 17px;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .profile-card span {
            display: block;
            color: #8b7e9b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .profile-card strong {
            color: #5b4b70;
            font-size: 17px;
        }

        .notice {
            padding: 15px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 600;
        }

        .notice-error {
            background: #fbe8e8;
            color: #a34848;
        }

        .section-title {
            color: #5b4b70;
            font-size: 20px;
            margin-bottom: 18px;
        }

        .session-card {
            background: #fffdf9;
            padding: 28px;
            border-radius: 20px;
            margin-bottom: 24px;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .session-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee9f2;
            margin-bottom: 22px;
        }

        .session-header h3 {
            color: #5b4b70;
            font-size: 21px;
            margin-bottom: 7px;
        }

        .course-code {
            color: #95899f;
            font-size: 13px;
        }

        .open-badge {
            background: #e4f2e8;
            color: #4d805c;
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            margin-bottom: 25px;
        }

        .info-item {
            background: #f5f1fa;
            padding: 15px;
            border-radius: 12px;
        }

        .info-item span {
            display: block;
            color: #8b7e9b;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .info-item strong {
            color: #5b4b70;
            font-size: 14px;
        }

        .camera-section {
            background: #f8f5fb;
            border: 1px solid #eee7f5;
            padding: 22px;
            border-radius: 16px;
        }

        .camera-section h4 {
            color: #5b4b70;
            font-size: 17px;
            margin-bottom: 8px;
        }

        .camera-section .description {
            color: #897e95;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .camera-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            align-items: start;
        }

        .camera-box {
            background: #e9e3f0;
            border-radius: 13px;
            padding: 12px;
        }

        .camera-box video,
        .camera-box img {
            display: block;
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border-radius: 9px;
            background: #302b36;
        }

        .camera-label {
            color: #756985;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .camera-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 12px 17px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-camera {
            background: #e5dcf0;
            color: #695583;
        }

        .btn-camera:hover {
            background: #d8cbe9;
        }

        .btn-capture {
            background: #9b86b9;
            color: white;
        }

        .btn-capture:hover {
            background: #80699f;
        }

        .btn-submit {
            background: #789b80;
            color: white;
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            font-size: 14px;
        }

        .btn-submit:hover {
            background: #63866b;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .camera-status {
            color: #897e95;
            font-size: 13px;
            margin-top: 15px;
        }

        .empty {
            background: #fffdf9;
            border-radius: 20px;
            padding: 45px 25px;
            text-align: center;
            box-shadow: 0 5px 18px rgba(91, 73, 117, 0.06);
        }

        .empty h3 {
            color: #5b4b70;
            font-size: 19px;
            margin-bottom: 10px;
        }

        .empty p {
            color: #95899f;
            font-size: 14px;
            line-height: 1.6;
        }

        @media (max-width: 750px) {
            body {
                padding: 18px;
            }

            .header {
                padding: 24px;
            }

            .header h1 {
                font-size: 22px;
            }

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .session-card {
                padding: 20px;
            }

            .camera-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .camera-buttons {
                flex-direction: column;
            }

            .camera-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Presensi Mahasiswa</h1>
        <p>Lakukan presensi perkuliahan dengan mengambil foto sebagai bukti kehadiran.</p>

        <a href="dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>
    </div>

    <div class="profile-grid">

        <div class="profile-card">
            <span>Nama Mahasiswa</span>
            <strong><?= htmlspecialchars($data_mahasiswa['nama']); ?></strong>
        </div>

        <div class="profile-card">
            <span>Nomor Induk Mahasiswa</span>
            <strong><?= htmlspecialchars($data_mahasiswa['nim']); ?></strong>
        </div>

        <div class="profile-card">
            <span>Kelas</span>
            <strong><?= htmlspecialchars($kelas); ?></strong>
        </div>

    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] == 'duplikat'): ?>
        <div class="notice notice-error">
            Anda sudah melakukan presensi pada sesi ini. Presensi ganda tidak diperbolehkan.
        </div>
    <?php endif; ?>

    <h2 class="section-title">Sesi Presensi yang Sedang Dibuka</h2>

    <?php if ($total_sesi > 0): ?>

        <?php while ($sesi = mysqli_fetch_assoc($hasil_sesi)): ?>

            <div class="session-card">

                <div class="session-header">
                    <div>
                        <h3><?= htmlspecialchars($sesi['nama_mk']); ?></h3>
                        <p class="course-code">
                            Kode Mata Kuliah: <?= htmlspecialchars($sesi['kode_mk']); ?>
                        </p>
                    </div>

                    <span class="open-badge">
                        ● Sesi Sedang Dibuka
                    </span>
                </div>

                <div class="info-grid">

                    <div class="info-item">
                        <span>Dosen Pengampu</span>
                        <strong><?= htmlspecialchars($sesi['nama_dosen']); ?></strong>
                    </div>

                    <div class="info-item">
                        <span>Tanggal</span>
                        <strong><?= htmlspecialchars($sesi['tanggal']); ?></strong>
                    </div>

                    <div class="info-item">
                        <span>Jam Perkuliahan</span>
                        <strong>
                            <?= htmlspecialchars($sesi['jam_mulai']); ?>
                            - <?= htmlspecialchars($sesi['jam_selesai']); ?>
                        </strong>
                    </div>

                    <div class="info-item">
                        <span>Jam Sesi Dibuka</span>
                        <strong><?= htmlspecialchars($sesi['jam_buka']); ?></strong>
                    </div>

                    <div class="info-item">
                        <span>Ruang</span>
                        <strong><?= htmlspecialchars($sesi['ruang']); ?></strong>
                    </div>

                    <div class="info-item">
                        <span>Kelas</span>
                        <strong><?= htmlspecialchars($sesi['kelas']); ?></strong>
                    </div>

                </div>

                <form
                    action="../proses/presensi_simpan.php"
                    method="POST"
                    id="form-presensi-<?= $sesi['id_sesi']; ?>"
                    onsubmit="return validasiFoto(<?= $sesi['id_sesi']; ?>)"
                >

                    <input
                        type="hidden"
                        name="id_sesi"
                        value="<?= $sesi['id_sesi']; ?>"
                    >

                    <input
                        type="hidden"
                        name="foto"
                        id="foto-<?= $sesi['id_sesi']; ?>"
                    >

                    <div class="camera-section">

                        <h4>Ambil Foto Presensi</h4>

                        <p class="description">
                            Aktifkan kamera, posisikan wajah Anda dengan jelas,
                            lalu ambil foto sebagai bukti kehadiran.
                        </p>

                        <div class="camera-layout">

                            <div>
                                <p class="camera-label">Kamera</p>

                                <div class="camera-box">
                                    <video
                                        id="kamera-<?= $sesi['id_sesi']; ?>"
                                        autoplay
                                        playsinline
                                    ></video>
                                </div>
                            </div>

                            <div>
                                <p class="camera-label">Pratinjau Foto</p>

                                <div class="camera-box">
                                    <img
                                        id="preview-<?= $sesi['id_sesi']; ?>"
                                        alt="Pratinjau foto presensi"
                                        style="display:none;"
                                    >

                                    <div
                                        id="preview-placeholder-<?= $sesi['id_sesi']; ?>"
                                        style="
                                            aspect-ratio: 4 / 3;
                                            display:flex;
                                            align-items:center;
                                            justify-content:center;
                                            text-align:center;
                                            color:#897e95;
                                            font-size:13px;
                                            padding:15px;
                                        "
                                    >
                                        Foto yang diambil akan muncul di sini.
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="camera-buttons">

                            <button
                                type="button"
                                class="btn btn-camera"
                                onclick="aktifkanKamera(<?= $sesi['id_sesi']; ?>)"
                            >
                                Aktifkan Kamera
                            </button>

                            <button
                                type="button"
                                class="btn btn-capture"
                                onclick="ambilFoto(<?= $sesi['id_sesi']; ?>)"
                            >
                                Ambil Foto
                            </button>

                        </div>

                        <p
                            class="camera-status"
                            id="status-kamera-<?= $sesi['id_sesi']; ?>"
                            aria-live="polite"
                        >
                            Kamera belum diaktifkan.
                        </p>

                        <canvas
                            id="canvas-<?= $sesi['id_sesi']; ?>"
                            style="display:none;"
                        ></canvas>

                        <button type="submit" class="btn btn-submit">
                            Kirim Presensi
                        </button>

                    </div>

                </form>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>Belum Ada Sesi Presensi</h3>
            <p>
                Saat ini belum ada dosen yang membuka sesi presensi
                untuk kelas Anda. Silakan periksa kembali nanti.
            </p>
        </div>

    <?php endif; ?>

</div>

<script>
async function aktifkanKamera(id) {
    const video = document.getElementById("kamera-" + id);
    const status = document.getElementById("status-kamera-" + id);

    try {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error("Browser tidak mendukung akses kamera.");
        }

        // Hentikan stream sebelumnya jika kamera diaktifkan ulang
        if (video.srcObject) {
            video.srcObject.getTracks().forEach(track => track.stop());
        }

        const stream = await navigator.mediaDevices.getUserMedia({
            video: true,
            audio: false
        });

        video.srcObject = stream;
        await video.play();

        status.textContent = "Kamera berhasil diaktifkan. Silakan ambil foto.";

    } catch (error) {
        console.error("Kesalahan kamera:", error);
        status.textContent = "Kamera gagal diaktifkan: " + error.message;
    }
}

function ambilFoto(id) {
    const video = document.getElementById("kamera-" + id);
    const canvas = document.getElementById("canvas-" + id);
    const foto = document.getElementById("foto-" + id);
    const preview = document.getElementById("preview-" + id);
    const placeholder = document.getElementById("preview-placeholder-" + id);
    const status = document.getElementById("status-kamera-" + id);

    if (!video.srcObject || video.videoWidth === 0) {
        alert("Aktifkan kamera terlebih dahulu.");
        return;
    }

    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;

    const context = canvas.getContext("2d");
    context.drawImage(video, 0, 0);

    const hasilFoto = canvas.toDataURL("image/jpeg", 0.85);

    foto.value = hasilFoto;
    preview.src = hasilFoto;
    preview.style.display = "block";
    placeholder.style.display = "none";

    status.textContent = "Foto berhasil diambil. Periksa pratinjau sebelum mengirim presensi.";
}

function validasiFoto(id) {
    const foto = document.getElementById("foto-" + id);

    if (!foto.value) {
        alert("Silakan aktifkan kamera dan ambil foto terlebih dahulu.");
        return false;
    }

    return confirm("Apakah foto sudah benar dan Anda ingin mengirim presensi?");
}

// Hentikan kamera ketika halaman ditinggalkan
window.addEventListener("beforeunload", function () {
    document.querySelectorAll("video").forEach(video => {
        if (video.srcObject) {
            video.srcObject.getTracks().forEach(track => track.stop());
        }
    });
});
</script>

</body>
</html>