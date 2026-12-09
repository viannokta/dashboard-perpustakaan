<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireLogin();

$db = new Database();
$conn = $db->getConnection();

// AMBIL ID DARI SESSION (Bukan dari URL)
// Pastikan saat login, Anda sudah menyimpan id_petugas ke dalam session
$id = $_SESSION['id_petugas'] ?? 0;

// Ambil data petugas
$stmt = $conn->prepare("SELECT * FROM petugas WHERE id_petugas = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$petugas = $result->fetch_assoc();

if (!$petugas) {
    echo "Data petugas tidak ditemukan. Silakan login ulang.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Perpustakaan SMK Budi Luhur</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="modern-body">
    <?php include '../includes/navbar.php'; ?>

    <div class="dashboard-container">
        <div class="dashboard-sidebar">
            <?php include '../includes/sidebar.php'; ?>
        </div>

        <main class="dashboard-main">
            <div class="welcome-header">
                <div class="welcome-content">
                    <div class="welcome-text">
                        <h1 class="welcome-title">
                            <i class="fas fa-user-circle me-3"></i>
                            Profil Saya
                        </h1>
                        <p class="welcome-subtitle">
                            Kelola informasi akun Anda
                        </p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="data-table-container text-center p-5 h-100">
                        <div class="avatar-circle mb-4 mx-auto" style="width: 120px; height: 120px; background-color: #eef2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-user fa-4x text-primary"></i>
                        </div>
                        <h3 class="mb-1"><?= htmlspecialchars($petugas['nama_petugas']) ?></h3>
                        <p class="text-muted mb-3">
                            @<?= htmlspecialchars($petugas['username']) ?>
                        </p>
                        
                        <div class="d-grid gap-2 col-10 mx-auto">
                            <a href="edit.php?id=<?= $petugas['id_petugas'] ?>" class="btn btn-primary-custom">
                                <i class="fas fa-key me-2"></i>Ganti Password / Edit
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3 class="table-title">
                                <i class="fas fa-info-circle me-2"></i>
                                Detail Akun
                            </h3>
                        </div>
                        <div class="p-4">
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label text-muted">ID Petugas</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext fw-bold" value="#<?= $petugas['id_petugas'] ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label text-muted">Username</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext" value="<?= htmlspecialchars($petugas['username']) ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label text-muted">Nama Lengkap</label>
                                <div class="col-sm-9">
                                    <input type="text" readonly class="form-control-plaintext" value="<?= htmlspecialchars($petugas['nama_petugas']) ?>">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <label class="col-sm-3 col-form-label text-muted">Role</label>
                                <div class="col-sm-9">
                                    <?php if ($petugas['username'] == 'admin'): ?>
                                        <span class="badge bg-danger">Administrator</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Petugas</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 alert alert-light border">
                        <i class="fas fa-lock me-2"></i>
                        <strong>Keamanan:</strong> Terakhir login pada sesi saat ini. Jangan lupa logout jika menggunakan komputer umum.
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>