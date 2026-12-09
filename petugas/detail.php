<?php
require_once '../config/session.php';
require_once '../config/database.php';

requireLogin();

$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;

// Ambil data petugas berdasarkan ID
$stmt = $conn->prepare("SELECT * FROM petugas WHERE id_petugas = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$petugas = $result->fetch_assoc();

// Jika petugas tidak ditemukan
if (!$petugas) {
    header('Location: index.php?error=Petugas tidak ditemukan');
    exit();
}

// Hitung total transaksi yang pernah dilayani petugas ini (Opsional, jika ada tabel peminjaman)
// Jika tabel peminjaman belum ada, bagian ini bisa dihapus atau dikomentari
$total_transaksi = 0;
$query_check = $conn->query("SHOW TABLES LIKE 'peminjaman'");
if($query_check->num_rows > 0) {
    $stmt_trans = $conn->prepare("SELECT COUNT(*) as total FROM peminjaman WHERE id_petugas = ?");
    $stmt_trans->bind_param("i", $id);
    $stmt_trans->execute();
    $total_transaksi = $stmt_trans->get_result()->fetch_assoc()['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Petugas - Perpustakaan SMK Budi Luhur</title>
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
                            <i class="fas fa-id-card me-3"></i>
                            Detail Petugas
                        </h1>
                        <p class="welcome-subtitle">
                            Informasi lengkap profil petugas
                        </p>
                    </div>
                    <div class="welcome-actions">
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Kembali
                        </a>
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
                            <?php if ($petugas['username'] == 'admin'): ?>
                                <span class="badge bg-danger">Administrator</span>
                            <?php else: ?>
                                <span class="badge bg-primary">Petugas Perpustakaan</span>
                            <?php endif; ?>
                        </p>
                        
                        <div class="d-grid gap-2 col-8 mx-auto">
                            <a href="edit.php?id=<?= $petugas['id_petugas'] ?>" class="btn btn-warning">
                                <i class="fas fa-edit me-2"></i>Edit Profil
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="data-table-container">
                        <div class="table-header">
                            <h3 class="table-title">
                                <i class="fas fa-info-circle me-2"></i>
                                Data Akun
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
                                <label class="col-sm-3 col-form-label text-muted">Status Akun</label>
                                <div class="col-sm-9">
                                    <span class="status-badge status-success">Aktif</span>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <h5 class="mt-4 mb-3 text-primary"><i class="fas fa-chart-line me-2"></i>Statistik Kinerja</h5>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-light">
                                        <small class="text-muted d-block">Transaksi Dilayani</small>
                                        <h4 class="mb-0"><?= $total_transaksi ?> <small class="text-muted fs-6">Peminjaman</small></h4>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>