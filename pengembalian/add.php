<?php
require_once '../config/session.php';
require_once '../config/database.php';

$error = '';
$tarif_denda_per_hari = 1000; // Rp 1.000 per hari keterlambatan

// Proses form pengembalian buku
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_peminjaman = filter_input(INPUT_POST, 'id_peminjaman', FILTER_VALIDATE_INT);
    $tgl_kembali   = trim($_POST['tanggal_kembali'] ?? date('Y-m-d'));
    $keterangan    = trim($_POST['keterangan'] ?? '');

    if (!$id_peminjaman) {
        $error = 'Pilih data peminjaman yang valid.';
    } else {
        try {
            // Mulai Database Transaction agar update status, denda, dan stok bersifat atomik
            $conn->begin_transaction();

            // 1. Ambil data peminjaman dengan row locking (FOR UPDATE) agar stok tidak bentrok
            $stmtPinjam = db_query(
                $conn,
                "SELECT id_peminjaman, id_buku, jumlah, tanggal_jatuh_tempo, status 
                 FROM peminjaman 
                 WHERE id_peminjaman = ? FOR UPDATE",
                'i',
                [$id_peminjaman]
            );
            $peminjaman = $stmtPinjam->get_result()->fetch_assoc();

            if (!$peminjaman) {
                throw new Exception('Data peminjaman tidak ditemukan.');
            }
            if (strtolower($peminjaman['status']) === 'dikembalikan') {
                throw new Exception('Buku pada transaksi ini sudah dikembalikan sebelumnya.');
            }

            // 2. Hitung selisih hari keterlambatan & nominal denda secara akurat
            $tglJatuhTempo = new DateTime($peminjaman['tanggal_jatuh_tempo']);
            $tglDikembalikan = new DateTime($tgl_kembali);
            $hariTerlambat = 0;

            if ($tglDikembalikan > $tglJatuhTempo) {
                $hariTerlambat = (int) $tglJatuhTempo->diff($tglDikembalikan)->days;
            }
            $totalDenda = $hariTerlambat * $tarif_denda_per_hari;
            $statusDenda = ($totalDenda > 0) ? 'belum_lunas' : 'lunas';

            // 3. Simpan data ke tabel pengembalian (Prepared Statement)
            db_query(
                $conn,
                "INSERT INTO pengembalian (id_peminjaman, tanggal_kembali, keterlambatan, denda, status_denda, keterangan) 
                 VALUES (?, ?, ?, ?, ?, ?)",
                'isidss',
                [$id_peminjaman, $tgl_kembali, $hariTerlambat, $totalDenda, $statusDenda, $keterangan]
            );

            // 4. Perbarui status transaksi pada tabel peminjaman
            db_query(
                $conn,
                "UPDATE peminjaman SET status = 'dikembalikan' WHERE id_peminjaman = ?",
                'i',
                [$id_peminjaman]
            );

            // 5. Tambahkan kembali stok buku secara otomatis sesuai jumlah yang dipinjam
            $jumlahKembali = max(1, (int) ($peminjaman['jumlah'] ?? 1));
            db_query(
                $conn,
                "UPDATE buku SET stok = stok + ? WHERE id_buku = ?",
                'ii',
                [$jumlahKembali, (int) $peminjaman['id_buku']]
            );

            // Simpan seluruh perubahan secara permanen
            $conn->commit();

            header('Location: index.php?status=success&denda=' . $totalDenda);
            exit;
        } catch (Exception $e) {
            // Batalkan semua perubahan jika terjadi kegagalan di salah satu tahap
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Ambil daftar peminjaman yang masih aktif (belum dikembalikan) menggunakan Prepared Statement
$stmtAktif = db_query(
    $conn,
    "SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.jumlah,
            s.nama AS nama_siswa, s.nis, b.judul AS judul_buku
     FROM peminjaman p
     JOIN siswa s ON p.id_siswa = s.id_siswa
     JOIN buku b ON p.id_buku = b.id_buku
     WHERE p.status != 'dikembalikan'
     ORDER BY p.tanggal_jatuh_tempo ASC"
);
$daftarPinjam = $stmtAktif->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Pengembalian Buku</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <h2 class="h4 mb-3">Proses Pengembalian Buku</h2>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="id_peminjaman" class="form-label">Transaksi Peminjaman Aktif</label>
                            <select name="id_peminjaman" id="id_peminjaman" class="form-select" required onchange="hitungEstimasiDenda()">
                                <option value="">-- Pilih Peminjaman --</option>
                                <?php foreach ($daftarPinjam as $row): ?>
                                    <option value="<?= (int) $row['id_peminjaman'] ?>"
                                            data-jatuh-tempo="<?= htmlspecialchars($row['tanggal_jatuh_tempo'], ENT_QUOTES, 'UTF-8') ?>">
                                        #<?= (int) $row['id_peminjaman'] ?> - <?= htmlspecialchars($row['nama_siswa'], ENT_QUOTES, 'UTF-8') ?>
                                        (<?= htmlspecialchars($row['judul_buku'], ENT_QUOTES, 'UTF-8') ?> | Jatuh Tempo: <?= htmlspecialchars($row['tanggal_jatuh_tempo'], ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tanggal_kembali" class="form-label">Tanggal Dikembalikan</label>
                                <input type="date" name="tanggal_kembali" id="tanggal_kembali" class="form-control"
                                       value="<?= date('Y-m-d') ?>" required onchange="hitungEstimasiDenda()">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Estimasi Keterlambatan & Denda (Rp <?= number_format($tarif_denda_per_hari, 0, ',', '.') ?>/hari)</label>
                                <input type="text" id="preview_denda" class="form-control bg-light fw-bold" value="0 hari (Rp 0)" readonly>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="keterangan" class="form-label">Catatan Kondisi Buku (Opsional)</label>
                            <textarea name="keterangan" id="keterangan" class="form-control" rows="2" placeholder="Contoh: Kondisi baik, sampul rapi"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan Pengembalian & Pulihkan Stok</button>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
function hitungEstimasiDenda() {
    const select = document.getElementById('id_peminjaman');
    const option = select.options[select.selectedIndex];
    const tglKembaliVal = document.getElementById('tanggal_kembali').value;
    const preview = document.getElementById('preview_denda');
    const tarif = <?= (int) $tarif_denda_per_hari ?>;

    if (!option || !option.dataset.jatuhTempo || !tglKembaliVal) {
        preview.value = '0 hari (Rp 0)';
        return;
    }

    const jatuhTempo = new Date(option.dataset.jatuhTempo + 'T00:00:00');
    const kembali = new Date(tglKembaliVal + 'T00:00:00');
    const selisihMs = kembali - jatuhTempo;
    const hariTerlambat = selisihMs > 0 ? Math.floor(selisihMs / (1000 * 60 * 60 * 24)) : 0;
    const totalDenda = hariTerlambat * tarif;

    preview.value = `${hariTerlambat} hari (Rp ${totalDenda.toLocaleString('id-ID')})`;
}
</script>
</body>
</html>
