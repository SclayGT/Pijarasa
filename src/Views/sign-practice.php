<div class="page-heading"><div><p class="eyebrow">BAHASA ISYARAT</p><h1><?= e(
    $lesson['title'],
) ?></h1></div><a href="/belajar/isyarat">Kembali ke kegiatan</a></div>
<p class="notice"><?= $modelAvailable
    ? 'Model tersedia. Hasil pengenalan adalah bantuan latihan dan perlu dikonfirmasi bersama pendamping.'
    : 'Mode mandiri: model BISINDO belum tersedia. Kamera hanya untuk melihat latihanmu; jawaban tidak dinilai otomatis.' ?></p>
<section id="sign-practice" data-student="<?= e(
    $student['id'],
) ?>"><div class="camera-layout"><section class="panel"><h2>Ruang latihanmu</h2><div class="camera-frame"><video id="camera-video" playsinline muted aria-label="Pratinjau kamera lokal"></video><p id="camera-overlay">Kamera belum dinyalakan.</p></div><p id="camera-status" role="status" aria-live="polite">Kamera mati.</p><p class="hint">Video diproses di perangkatmu dan tidak diunggah.</p><?php if (
    $settings['camera_practice']
): ?><button type="button" class="button" id="start-camera">Nyalakan kamera</button><button type="button" class="button secondary" id="stop-camera" hidden>Matikan kamera</button><?php endif; ?><p class="hint">Jika izin ditolak, buka pengaturan izin situs pada browser. Kamu tetap bisa menggunakan penilaian mandiri di samping.</p></section><section class="panel"><p id="sign-position" class="eyebrow"></p><h2 id="sign-label" tabindex="-1"></h2><p id="sign-description"></p><div id="sign-media"><p class="hint">Media belum tersedia</p></div><p>Berlatih bersama pendamping. Pilih sesuai hasil latihanmu.</p><div class="actions"><button type="button" class="button" id="manual-yes">Sudah bisa</button><button type="button" class="button secondary" id="manual-no">Belum bisa</button></div><button type="button" class="button" id="accept-detection" hidden>Simpan hasil kamera</button><p id="sign-feedback" role="status"></p><button class="button secondary" type="button" id="sign-next" hidden>Berikutnya</button></section></div><section class="panel"><h2>Materi dalam putaran ini</h2><div class="letter-grid" id="sign-grid"></div></section></section><section class="panel narrow" id="sign-result" hidden><div class="pijar pijar-celebrate" aria-hidden="true"></div><h2>Latihan selesai.</h2><p id="sign-summary"></p><a class="button" href="/progres">Lihat progres</a><a class="button secondary" href="/beranda">Selesai</a></section>
<script id="sign-data" type="application/json"><?= json_encode(
    [
        'items' => array_slice($items, 0, $settings['items_per_round']),
        'student_id' => $student['id'],
        'model_available' => $modelAvailable,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script><script type="module" src="/assets/sign.js"></script>
