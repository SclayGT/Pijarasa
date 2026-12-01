<div class="page-heading"><div><p class="eyebrow">DENGARKAN & PAHAMI</p><h1><?= e(
    $lesson['title'],
) ?></h1></div><a href="/belajar">Kembali ke kegiatan</a></div>
<section class="panel practice" id="audio-practice"><p id="audio-position" class="eyebrow" role="status"></p><h2 id="audio-question" tabindex="-1"></h2><p id="audio-text"></p><div class="actions"><button type="button" class="button" id="audio-play">Putar pertanyaan</button><button type="button" class="button secondary" id="audio-pause">Jeda / lanjutkan</button><button type="button" class="button secondary" id="audio-repeat">Ulangi</button><button type="button" class="button secondary" id="audio-slow" aria-pressed="false">Lebih pelan</button></div><p class="hint">Semua suara tersedia sebagai teks di layar. Pengenalan suara browser dapat diproses oleh layanan penyedia browser. Pijarasa tidak menyimpan rekaman audio.</p><div id="audio-options" class="answer-options"></div><form id="audio-typed"><label for="audio-answer">Tulis jawaban atau kalimat yang didengar<input id="audio-answer" autocomplete="off" maxlength="500" required></label><button class="button secondary">Periksa jawaban tertulis</button></form><div class="voice-panel"><h3>Jawab dengan suara</h3><p id="voice-state" role="status">Tekan tombol bicara, atau gunakan tombol angka 1–4 untuk memilih jawaban.</p><button type="button" class="button" id="voice-start">Tekan untuk bicara</button><button type="button" class="button secondary" id="voice-stop" hidden>Hentikan mikrofon</button><div id="voice-confirm" hidden><p id="voice-confirm-text" role="status"></p><button type="button" class="button" id="confirm-yes">Ya, gunakan jawaban</button><button type="button" class="button secondary" id="confirm-repeat">Ulangi jawaban</button></div></div><?php if (
    $settings['braille_enabled']
): ?><details><summary>Jawab dengan papan Braille</summary><?php require BASE_PATH .
    '/src/Views/braille-keyboard.php'; ?><button type="button" class="button secondary" id="audio-use-braille">Gunakan jawaban Braille</button></details><?php endif; ?><p id="audio-feedback" role="status"></p><button type="button" class="button" id="audio-next" hidden>Pertanyaan berikutnya</button></section><section class="panel narrow" id="audio-result" hidden><h2><?= e(
    $copy['complete'],
) ?></h2><p id="audio-summary"></p><a class="button" href="/progres">Lihat progres</a><a class="button secondary" href="/beranda">Selesai</a></section>
<script id="audio-data" type="application/json"><?= json_encode(
    [
        'items' => array_slice($items, 0, $settings['items_per_round']),
        'student_id' => $student['id'],
        'copy' => $copy,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script><script type="module" src="/assets/audio.js"></script>
