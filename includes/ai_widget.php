<!-- Widget Asisten Pustakawan AI (Sertakan di index.php atau buku/detail.php) -->
<div class="card shadow-sm border-primary mt-4">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span>🤖 Asisten Pustakawan AI</span>
        <span class="badge bg-light text-primary">Gemini AI</span>
    </div>
    <div class="card-body">
        <label for="aiMinatInput" class="form-label small text-muted">
            Cari rekomendasi buku berdasarkan topik, mata pelajaran, atau genre yang diminati siswa:
        </label>
        <div class="input-group mb-3">
            <input type="text" id="aiMinatInput" class="form-control"
                   placeholder="Contoh: pemrograman Python, novel sejarah, atau motivasi belajar...">
            <button class="btn btn-primary" type="button" onclick="panggilAsistenAI('rekomendasi')">
                Rekomendasikan Buku
            </button>
        </div>
        <div id="aiResponseBox" class="p-3 bg-light border rounded small" style="white-space: pre-line; display: none;"></div>
    </div>
</div>

<script>
async function panggilAsistenAI(mode, detailBuku = {}) {
    const box = document.getElementById('aiResponseBox');
    box.style.display = 'block';
    box.textContent = '⏳ Sedang menganalisis katalog dan menyusun jawaban...';

    const payload = mode === 'ringkasan'
        ? { mode: 'ringkasan', ...detailBuku }
        : { mode: 'rekomendasi', minat: document.getElementById('aiMinatInput').value };

    // Sesuaikan path relatif jika dipanggil dari subfolder seperti /buku/detail.php
    const endpoint = window.location.pathname.includes('/buku/')
        ? '../api/gemini_assistant.php'
        : 'api/gemini_assistant.php';

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        box.textContent = result.reply || ('⚠️ ' + (result.error || 'Terjadi kesalahan.'));
    } catch (err) {
        box.textContent = '⚠️ Gagal terhubung ke endpoint Asisten AI.';
    }
}
</script>
