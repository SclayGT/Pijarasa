<div class="page-heading"><div><p class="eyebrow">RANGKAI TITIK, TEMUKAN KATA</p><h1><?= e(
    $lesson['title'],
) ?></h1></div><a href="/belajar/braille_audio">Kembali ke kegiatan</a></div><section class="panel practice" id="braille-practice"><p id="braille-position" class="eyebrow"></p><h2 id="braille-target" tabindex="-1"></h2><p id="braille-instruction"></p><button type="button" class="read-button" id="braille-read">Bacakan petunjuk</button><details><summary>Lihat petunjuk pola</summary><p id="braille-pattern-help"></p></details><?php require BASE_PATH .
    '/src/Views/braille-keyboard.php'; ?><button type="button" id="braille-check" class="button">Periksa jawaban</button><p id="braille-feedback" role="status"></p><button type="button" id="braille-next" class="button secondary" hidden>Berikutnya</button></section><section class="panel narrow" id="braille-result" hidden><div class="pijar pijar-celebrate" aria-hidden="true"></div><h2><?= e(
    $copy['complete'],
) ?></h2><p id="braille-summary"></p><a class="button" href="/progres">Lihat progres</a><a class="button secondary" href="/beranda">Selesai</a></section><script id="braille-data" type="application/json"><?= json_encode(
    [
        'items' => array_slice($items, 0, $settings['items_per_round']),
        'student_id' => $student['id'],
        'copy' => $copy,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script><script type="module" src="/assets/braille-practice.js"></script>
