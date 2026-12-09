<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../config/session.php';
require_once '../config/database.php';

// Ambil API Key dari environment variable atau file config/secrets.php
$apiKey = getenv('GEMINI_API_KEY') ?: '';
$secretsFile = __DIR__ . '/../config/secrets.php';
if ($apiKey === '' && file_exists($secretsFile)) {
    $secrets = require $secretsFile;
    $apiKey = $secrets['GEMINI_API_KEY'] ?? '';
}

if ($apiKey === '' || $apiKey === 'MASUKKAN_GEMINI_API_KEY_ANDA_DI_SINI') {
    http_response_code(500);
    echo json_encode(['error' => 'GEMINI_API_KEY belum dikonfigurasi di server atau config/secrets.php.']);
    exit;
}

$payload = json_decode(file_get_contents('php://input'), true) ?? [];
$mode    = $payload['mode'] ?? 'rekomendasi';

if ($mode === 'ringkasan') {
    $judul    = trim($payload['judul'] ?? '');
    $penulis  = trim($payload['penulis'] ?? '');
    $kategori = trim($payload['kategori'] ?? '');

    if ($judul === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Judul buku wajib diisi untuk membuat ringkasan.']);
        exit;
    }

    $prompt = "Buatkan sinopsis ringkas (maksimal 2 paragraf) dan 3 poin utama yang bisa dipelajari siswa dari buku berjudul "$judul" karya "$penulis" (kategori: $kategori) dalam Bahasa Indonesia yang jelas dan menarik.";
} else {
    $minat = trim($payload['minat'] ?? 'bacaan populer dan edukatif');

    // Ambil katalog buku yang tersedia menggunakan Prepared Statement
    $stmt = db_query($conn, "SELECT judul, penulis, kategori, stok FROM buku WHERE stok > 0 ORDER BY judul ASC LIMIT 40");
    $res  = $stmt->get_result();

    $katalog = [];
    while ($row = $res->fetch_assoc()) {
        $katalog[] = "- {$row['judul']} (Penulis: {$row['penulis']}, Kategori: {$row['kategori']}, Stok tersedia: {$row['stok']})";
    }

    if (empty($katalog)) {
        echo json_encode(['reply' => 'Saat ini belum ada buku dengan stok tersedia di katalog perpustakaan.']);
        exit;
    }

    $daftarBuku = implode("
", $katalog);
    $prompt = "Kamu adalah Asisten Pustakawan sekolah yang ramah. Berdasarkan minat pembaca: "$minat", pilih dan rekomendasikan maksimal 3 buku terbaik HANYA dari daftar katalog perpustakaan berikut beserta alasan singkatnya dalam Bahasa Indonesia:

$daftarBuku";
}

// Panggil Gemini Interactions API menggunakan model gemini-4-hydrogen
$ch = curl_init('https://generativelanguage.googleapis.com/v1/interactions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-goog-api-key: ' . $apiKey,
    ],
    CURLOPT_POSTFIELDS     => json_encode([
        'model' => 'gemini-4-hydrogen',
        'input' => $prompt,
    ]),
    CURLOPT_TIMEOUT        => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || $httpCode >= 400) {
    http_response_code(502);
    echo json_encode([
        'error'  => 'Gagal menghubungi layanan Gemini AI.',
        'detail' => $curlErr ?: $response,
    ]);
    exit;
}

$data = json_decode($response, true);

// Ekstrak teks respons dari langkah model_output terakhir
$hasilTeks = '';
foreach ($data['steps'] ?? [] as $step) {
    if (($step['type'] ?? '') === 'model_output') {
        foreach ($step['content'] ?? [] as $part) {
            if (($part['type'] ?? '') === 'text') {
                $hasilTeks .= $part['text'];
            }
        }
    }
}

echo json_encode(['reply' => trim($hasilTeks) ?: 'AI tidak mengembalikan teks jawaban.']);
