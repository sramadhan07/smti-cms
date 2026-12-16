<?php
helper('site');
$identity = [
    'school_name' => 'SMK SMTI',
    'location_name' => 'BANDA ACEH',
    'logo_mark' => 'SMTI',
    'logo_image_url' => '/uploads/media/df3a0ddc952cda533b618b72621fb176.webp',
    'logo_secondary_image_url' => '/uploads/media/808b7b81505197fc4f62a3203344ef1f.webp',
    'primary_color' => '#003366',
    'accent_color' => '#009b4d',
];
try {
    $db = db_connect();
    if ($db->tableExists('settings')) {
        $settings = $db->table('settings')->select('setting_key, setting_value')
            ->whereIn('setting_key', array_keys($identity))->get()->getResultArray();
        foreach ($settings as $setting) {
            $identity[$setting['setting_key']] = (string) $setting['setting_value'];
        }
    }
    $identity['logo_image_url'] = $identity['logo_image_url'] !== ''
        ? $identity['logo_image_url']
        : '/uploads/media/df3a0ddc952cda533b618b72621fb176.webp';
    $identity['logo_secondary_image_url'] = $identity['logo_secondary_image_url'] !== ''
        ? $identity['logo_secondary_image_url']
        : '/uploads/media/808b7b81505197fc4f62a3203344ef1f.webp';
} catch (\Throwable $e) {
    log_message('warning', 'Public site identity settings could not be loaded: {0}', [$e->getMessage()]);
}
$identity['primary_color'] = preg_match('/^#[0-9A-Fa-f]{6}$/', $identity['primary_color']) ? $identity['primary_color'] : '#003366';
$identity['accent_color'] = preg_match('/^#[0-9A-Fa-f]{6}$/', $identity['accent_color']) ? $identity['accent_color'] : '#009b4d';
$identity['logo_image_url'] = preg_match('#^/uploads/media/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $identity['logo_image_url'])
    || preg_match('#^https://[A-Za-z0-9.-]+(?::[0-9]+)?/[^\s\'"<>\\\\()]*$#i', $identity['logo_image_url'])
    ? $identity['logo_image_url']
    : '';
$identity['logo_secondary_image_url'] = preg_match('#^/uploads/media/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $identity['logo_secondary_image_url'])
    || preg_match('#^https://[A-Za-z0-9.-]+(?::[0-9]+)?/[^\s\'"<>\\\\()]*$#i', $identity['logo_secondary_image_url'])
    ? $identity['logo_secondary_image_url']
    : '';
$logoImageUrl = $identity['logo_image_url'] === ''
    ? ''
    : (str_starts_with($identity['logo_image_url'], '/') ? base_url(ltrim($identity['logo_image_url'], '/')) : $identity['logo_image_url']);
$logoSecondaryImageUrl = $identity['logo_secondary_image_url'] === ''
    ? ''
    : (str_starts_with($identity['logo_secondary_image_url'], '/') ? base_url(ltrim($identity['logo_secondary_image_url'], '/')) : $identity['logo_secondary_image_url']);

$seoSettings = [
    'seo_site_title' => 'SMK SMTI Banda Aceh',
    'seo_site_description' => 'SMK SMTI Banda Aceh membekali siswa dengan kompetensi teknologi industri, karakter profesional, dan pengalaman praktik nyata.',
    'seo_keywords' => 'SMK SMTI Banda Aceh, sekolah industri, teknologi industri',
    'seo_google_verification' => '',
    'seo_bing_verification' => '',
    'seo_robots' => 'index,follow',
    'seo_og_image' => '',
    'seo_schema_enabled' => '1',
];
try {
    $db = db_connect();
    if ($db->tableExists('settings')) {
        $rows = $db->table('settings')->select('setting_key, setting_value')->whereIn('setting_key', array_keys($seoSettings))->get()->getResultArray();
        foreach ($rows as $row) {
            $seoSettings[$row['setting_key']] = (string) $row['setting_value'];
        }
    }
} catch (\Throwable $e) {
    log_message('warning', 'Public SEO settings could not be loaded: {0}', [$e->getMessage()]);
}
$full = trim((string) ($seoTitle ?? $title ?? $seoSettings['seo_site_title']));
$full = $full !== '' ? $full : $seoSettings['seo_site_title'];
$desc = trim((string) ($seoDescription ?? $desc ?? $seoSettings['seo_site_description']));
$desc = $desc !== '' ? $desc : $seoSettings['seo_site_description'];
$canonical = trim((string) ($canonicalUrl ?? ''));
$canonical = $canonical !== '' ? $canonical : current_url();
$robots = trim((string) ($robotsIndex ?? ''));
$robots = $robots !== '' ? $robots : $seoSettings['seo_robots'];
$keywords = trim((string) ($seoKeywords ?? $seoSettings['seo_keywords']));
$ogImage = trim((string) ($seoSettings['seo_og_image']));
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => $identity['school_name'] . ' ' . $identity['location_name'],
    'url' => base_url(),
    'description' => $seoSettings['seo_site_description'],
];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#003366">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="default">
<title><?= esc($full) ?></title>
<meta name="description" content="<?= esc($desc) ?>">
<meta name="robots" content="<?= esc($robots) ?>">
<?php if ($keywords !== ''): ?><meta name="keywords" content="<?= esc($keywords) ?>"><?php endif; ?>
<?php if ($seoSettings['seo_google_verification'] !== ''): ?><meta name="google-site-verification" content="<?= esc($seoSettings['seo_google_verification']) ?>"><?php endif; ?>
<?php if ($seoSettings['seo_bing_verification'] !== ''): ?><meta name="msvalidate.01" content="<?= esc($seoSettings['seo_bing_verification']) ?>"><?php endif; ?>
<link rel="canonical" href="<?= esc($canonical) ?>">
<meta property="og:title" content="<?= esc($full) ?>"><meta property="og:description" content="<?= esc($desc) ?>"><meta property="og:type" content="website"><meta property="og:url" content="<?= esc($canonical) ?>">
<?php if ($ogImage !== ''): ?><meta property="og:image" content="<?= esc($ogImage) ?>"><?php endif; ?>
<?php if ($seoSettings['seo_schema_enabled'] === '1'): ?><script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
<link rel="stylesheet" href="<?= base_url('assets/css/site.css?v=31') ?>">
</head>
<body style="--kmp-navy: <?= esc($identity['primary_color']) ?>; --blue: <?= esc($identity['primary_color']) ?>; --green: <?= esc($identity['accent_color']) ?>;">
<?php if ($preloader ?? false): ?>
<div id="pre" role="status" aria-label="Memuat halaman">
  <p aria-hidden="true">
    <?php $i = 0; foreach (explode(' ', trim($identity['school_name'] . ' ' . $identity['location_name'])) as $word): ?>
      <span><?php foreach (mb_str_split($word) as $char): ?><i style="--i:<?= $i++ ?>"><?= esc($char) ?></i><?php endforeach; ?></span>
    <?php endforeach; ?>
  </p>
</div>
<?php endif; ?>

<?= view('frontend/navigasi', [
    'identity' => $identity,
    'logoImageUrl' => $logoImageUrl,
    'logoSecondaryImageUrl' => $logoSecondaryImageUrl,
]) ?>

<main><?= $this->renderSection('content') ?></main>

<footer>
  <span>&copy; <?= date('Y') ?> <?= esc($identity['school_name'] . ' ' . $identity['location_name']) ?> &middot; Kementerian Perindustrian RI.</span>
  <span><a href="<?= base_url() ?>">Beranda</a> &middot; <a href="<?= base_url('berita') ?>">Berita</a> &middot; <a href="<?= base_url('galeri') ?>">Galeri</a> &middot; <a href="<?= base_url('struktur-organisasi') ?>">Profil SDM</a> &middot; <a href="<?= base_url('ppid') ?>">PPID</a> &middot; <a href="<?= base_url('spmb') ?>">SPMB</a> &middot; <a href="<?= base_url('pesan') ?>">Pesan</a></span>
  <span><?= esc($identity['location_name']) ?> &middot; Indonesia</span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="<?= base_url('assets/js/site.js?v=13') ?>"></script>
</body></html>