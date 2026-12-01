<div class="page-heading"><div><p class="eyebrow"><?= e(
    $lesson['track_title'],
) ?> · <?= e($student['level']) ?></p><h1><?= e(
    $lesson['title'],
) ?></h1></div><a href="/belajar">Pilih kegiatan lain</a></div>
<?php if (
    $lesson['slug'] === 'isyarat'
): ?><section class="panel"><p>Deskripsi bentuk tangan menunggu tinjauan penutur BISINDO. Latihan ini menggunakan penilaian mandiri bersama pendamping.</p><a class="button" href="/latihan/isyarat?lesson=<?= e(
    $lesson['id'],
) ?>">Buka latihan isyarat</a></section><?php elseif (
    $lesson['slug'] === 'braille_audio'
): ?><section class="panel"><div class="pijar pijar-read" aria-hidden="true"></div><p>Pilih cara berlatih yang nyaman untukmu.</p><a class="button" href="/latihan/<?= $lesson[
    'practice_mode'
] === 'braille'
    ? 'braille'
    : 'audio' ?>?lesson=<?= e($lesson['id']) ?>">Buka latihan <?= $lesson[
    'practice_mode'
] === 'braille'
    ? 'Braille'
    : 'audio' ?></a></section><?php else: ?>
<section id="practice" class="panel practice" data-student="<?= e(
    $student['id'],
) ?>"><div class="practice-top"><p id="round-position" role="status"></p><?php if (
    $settings['focus_mode']
): ?><p id="session-timer" aria-label="Sisa waktu sesi"></p><?php endif; ?><span class="tag">Perlu ditinjau</span></div><div id="question-area"><p id="question-context"></p><h2 id="question-title" tabindex="-1"></h2><button type="button" id="read-question" class="read-button">Bacakan petunjuk</button><form id="answer-form"><label for="typed-answer" id="answer-label">Jawabanmu</label><input id="typed-answer" autocomplete="off" required maxlength="100"><div id="answer-options" class="answer-options"></div><button class="button" id="check-answer">Periksa jawaban</button></form><p id="answer-feedback" role="status" aria-live="polite"></p><button type="button" class="button" id="next-question" hidden>Berikutnya</button></div><section id="round-result" hidden><div class="pijar pijar-celebrate" aria-hidden="true"></div><h2><?= e(
    $copy['complete'],
) ?></h2><p id="result-summary"></p><a class="button" href="/progres">Lihat progres</a><a class="button secondary" href="/beranda">Selesai</a></section><p id="save-status" role="status"></p></section>
<script id="lesson-data" type="application/json"><?= json_encode(
    [
        'items' => array_slice($items, 0, $settings['items_per_round']),
        'student_id' => $student['id'],
        'copy' => $copy,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script><script type="module" src="/assets/practice.js"></script>
<?php endif; ?>
