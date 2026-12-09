<?php
// Aktifkan pelaporan error strict agar dapat ditangani oleh blok try-catch & transaksi SQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_perpus'; // Sesuaikan dengan nama database di database.sql Anda

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Database Connection Error: ' . $e->getMessage());
    http_response_code(500);
    die('Terjadi gangguan koneksi ke database. Silakan hubungi administrator.');
}

/**
 * Helper aman untuk menjalankan query Prepared Statement.
 *
 * @param mysqli $conn   Objek koneksi MySQLi
 * @param string $sql    Query SQL dengan placeholder (?)
 * @param string $types  Tipe parameter ('i', 's', 'd', 'b'), kosongkan jika tanpa parameter
 * @param array  $params Array nilai parameter
 * @return mysqli_stmt
 */
function db_query(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = $conn->prepare($sql);
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}
