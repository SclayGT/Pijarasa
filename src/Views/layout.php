<!doctype html>
<html lang="id" data-display-scope="<?= e($displayScope) ?>" data-level="<?= e($level) ?>" data-contrast="<?= e(
    $settings['contrast'] ?? 'normal',
) ?>" data-text-scale="<?= e(
    $settings['text_scale'] ?? 'normal',
) ?>" data-font="<?= e(
    $settings['font_family'] ?? 'lexend',
) ?>" data-focus="<?= !empty($settings['focus_mode'])
    ? 'true'
    : 'false' ?>" data-motion="<?= !empty($settings['reduce_motion'])
    ? 'reduced'
    : 'normal' ?>" data-audio="<?= e($settings['audio_mode'] ?? 'off') ?>">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4B3FD1"><meta name="csrf-token" content="<?= e(
        \BahasaKita\Support\Security::token(),
    ) ?>">
    <meta name="description" content="Pijarasa, ruang belajar yang menyesuaikan kebutuhanmu.">
    <title><?= e($title) ?> · Pijarasa</title>
    <script src="/assets/display-preferences.js"></script>
    <link rel="preload" href="/assets/fonts/lexend.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/assets/app.css"><link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
    <link rel="manifest" href="/manifest.webmanifest">
    <script type="module" src="/assets/app.js"></script>
</head>
<body>
<div class="utility"><button type="button" id="audio-mode" aria-pressed="false">Mode Audio</button><a class="skip" href="#isi">Langsung ke isi</a><span>Ruang untuk setiap cara belajar</span><button type="button" id="accessibility-open" aria-expanded="false" aria-controls="accessibility">Tampilan</button></div>
<header class="header wrap">
    <a class="brand" href="<?= $user
        ? ($user['role'] === 'guru'
            ? '/guru'
            : ($user['role'] === 'ortu'
                ? '/orang-tua'
                : '/beranda'))
        : '/' ?>" aria-label="Pijarasa beranda"><img class="brand-icon" src="/assets/icon.svg" alt="" width="42" height="42">Pija<span>rasa</span></a>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Buka menu utama" aria-expanded="false" aria-controls="main-nav" hidden>
        <svg class="nav-toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path class="nav-icon-menu" d="M4 6h16M4 12h16M4 18h16"/><path class="nav-icon-close" d="m6 6 12 12M18 6 6 18"/></svg>
        <span>Menu</span>
    </button>
    <nav class="main-nav" id="main-nav" aria-label="Menu utama">
    <?php if (
        !$user
    ): ?><a href="/#cara-belajar">Cara belajar</a><a href="/tentang">Tentang</a>
    <?php elseif (
        $user['role'] === 'guru'
    ): ?><a href="/guru">Ruang guru</a><a href="/guru/tugas">Tugas</a><a href="/kamus">Kamus</a>
    <?php elseif (
        $user['role'] === 'siswa'
    ): ?><a href="/beranda">Beranda</a><a href="/belajar">Belajar</a><a href="/kamus">Kamus</a><a href="/progres">Progres</a>
    <?php else: ?><a href="/orang-tua">Ringkasan anak</a><?php endif; ?>
    <?php if (
        $user
    ): ?><form method="post" action="/keluar"><?= csrf() ?><button class="text-button" type="submit">Keluar</button></form><?php endif; ?>
    </nav>
</header>
<section id="accessibility" class="wrap panel" hidden aria-label="Pengaturan tampilan">
    <h2>Nyaman untukmu</h2><div class="form-grid"><label>Ukuran teks<select id="text-scale"><option value="normal">Standar</option><option value="large">Besar</option><option value="xl">Sangat besar</option></select></label><label>Kontras<select id="contrast"><option value="normal">Standar</option><option value="high">Tinggi</option><option value="max">Maksimal</option></select></label><label>Tema<select id="color-mode"><option value="light">Terang</option><option value="dark">Gelap</option></select></label></div>
</section>
<main id="isi" class="wrap" tabindex="-1"><?= $content ?></main>
<div id="live-feedback" class="sr-only" role="status" aria-live="polite"></div>
<aside id="audio-transcript" class="transcript wrap" hidden aria-label="Teks yang dibacakan"><p id="spoken-text"></p><button type="button" id="stop-speaking">Hentikan suara</button><button type="button" id="voice-guide" aria-pressed="true">Panduan suara aktif</button></aside>
<footer class="wrap footer"><a class="brand footer-brand" href="/">Pijarasa</a><p>Langkah kecil, kesempatan yang sama.</p><nav aria-label="Informasi"><a href="/tentang">Tentang & privasi</a><a href="/dampak">Masalah dan dampak</a></nav></footer>
<script id="resolved-settings" type="application/json"><?= json_encode(
    $settings,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script>
<?php if (
    $offlineProfile
): ?><script id="offline-profile" type="application/json"><?= json_encode(
    $offlineProfile,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
) ?></script><p class="wrap hint" id="sync-status" role="status"></p><?php endif; ?>
</body></html>
