<?php
$fallbackNavLinks = [
    ['title' => 'Beranda', 'href' => base_url(), 'path' => '', 'target_blank' => false],
    ['title' => 'Berita', 'href' => base_url('berita'), 'path' => 'berita', 'target_blank' => false],
    ['title' => 'Galeri', 'href' => base_url('galeri'), 'path' => 'galeri', 'target_blank' => false],
    ['title' => 'PPID', 'href' => base_url('ppid'), 'path' => 'ppid', 'target_blank' => false],
    ['title' => 'SPMB', 'href' => base_url('spmb'), 'path' => 'spmb', 'target_blank' => false],
];
$fallbackNavigationGroups = [
    [
        'title' => 'Profil Sekolah',
        'children' => [
            ['title' => 'Visi, Misi & Tujuan', 'href' => base_url('visi-misi-tujuan'), 'path' => 'visi-misi-tujuan'],
            ['title' => 'Sejarah & Tugas Fungsi', 'href' => base_url('sejarah-tugas-fungsi'), 'path' => 'sejarah-tugas-fungsi'],
            ['title' => 'Struktur Organisasi & Profil Pimpinan', 'href' => base_url('struktur-organisasi'), 'path' => 'struktur-organisasi'],
            ['title' => 'Akreditasi & Prestasi Sekolah', 'href' => base_url('akreditasi-prestasi-sekolah'), 'path' => 'akreditasi-prestasi-sekolah'],
        ],
    ],
    [
        'title' => 'Program Keahlian',
        'children' => [
            ['title' => 'Teknik Kimia Industri', 'href' => base_url('keahlian/teknik-kimia-industri'), 'path' => 'keahlian/teknik-kimia-industri'],
            ['title' => 'Analisis Pengujian Laboratorium', 'href' => base_url('keahlian/analisis-pengujian-laboratorium'), 'path' => 'keahlian/analisis-pengujian-laboratorium'],
            ['title' => 'Teknik Mekanik Industri', 'href' => base_url('keahlian/teknik-mekanik-industri'), 'path' => 'keahlian/teknik-mekanik-industri'],
        ],
    ],
];
$menu = null; // null = tabel belum bisa dibaca
$resolveNavigationUrl = static function (string $url): ?string {
    if (preg_match('#^https://#i', $url) || preg_match('/^#(?:[A-Za-z0-9_-]+)?$/', $url)) {
        return $url;
    }
    if (preg_match('#^/(?!/)[A-Za-z0-9/_?=&%.-]*$#', $url)) {
        return base_url(ltrim($url, '/'));
    }

    return null;
};

try {
    $db = db_connect();
    if ($db->tableExists('navigation_items')) {
        $rows = $db->table('navigation_items')
            ->where('status', 'publish')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->getResultArray();
        $menu = [];
        foreach (navigation_tree($rows) as $row) {
            $href = $resolveNavigationUrl(trim((string) $row['url']));
            if ($href === null) {
                continue;
            }
            $item = [
                'title' => (string) $row['label'],
                'href' => $href,
                'path' => str_starts_with($row['url'], '/') ? trim((string) parse_url($row['url'], PHP_URL_PATH), '/') : null,
                'target_blank' => (int) $row['target_blank'] === 1,
                'children' => [],
            ];
            foreach ($row['children'] as $child) {
                $childHref = $resolveNavigationUrl(trim((string) $child['url']));
                if ($childHref === null) {
                    continue;
                }
                $item['children'][] = [
                    'title' => (string) $child['label'],
                    'href' => $childHref,
                    'path' => str_starts_with($child['url'], '/') ? trim((string) parse_url($child['url'], PHP_URL_PATH), '/') : null,
                    'target_blank' => (int) $child['target_blank'] === 1,
                ];
            }
            $menu[] = $item;
        }
    }
} catch (\Throwable $e) {
    log_message('warning', 'Public navigation items could not be loaded: {0}', [$e->getMessage()]);
}

// Menu bawaan hanya dipakai bila database/tabel belum tersedia
if ($menu === null) {
    $menu = [
        $fallbackNavLinks[0],
        $fallbackNavLinks[1],
        $fallbackNavigationGroups[0],
        $fallbackNavigationGroups[1],
        $fallbackNavLinks[2],
        $fallbackNavLinks[3],
        $fallbackNavLinks[4],
    ];
}

// Menu dengan tautan /spmb tampil sebagai tombol khusus
$spmb = null;
foreach ($menu as $key => $item) {
    if (empty($item['children']) && (($item['path'] ?? null) === 'spmb' || strcasecmp(trim($item['title']), 'SPMB') === 0)) {
        $spmb = $item;
        unset($menu[$key]);
    }
}
$menu = array_values($menu);
// Tombol SPMB selalu tampil, walau menunya belum ada atau berstatus draft
$spmb ??= ['title' => 'SPMB', 'href' => base_url('spmb'), 'path' => 'spmb', 'target_blank' => false];

$currentUri = trim(uri_string(), '/');
$icons = [
    'home'  => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'news'  => '<path d="M4 4h13a2 2 0 0 1 2 2v13H6a2 2 0 0 1-2-2z"/><path d="M8 8h7M8 12h7M8 16h4"/>',
    'info'  => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5v.01"/>',
    'spmb'  => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
    'menu'  => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.8"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.8"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.8"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.8"/>',
    'doc'   => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h4M9 13h6M9 17h6"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
];
$svg = static fn (string $name, string $class = 'i'): string => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
$isHome = $currentUri === '';
$isNews = str_starts_with($currentUri, 'berita');
$isPpid = $currentUri === 'ppid';
$isSpmb = $currentUri === 'spmb';
$isGallery = str_starts_with($currentUri, 'galeri');
$isNavigationPathActive = static fn (?string $path): bool => $path !== null
    && ($path === '' ? $currentUri === '' : ($currentUri === $path || str_starts_with($currentUri, $path . '/')));
$linkAttr = static fn (array $item): string => ! empty($item['target_blank']) ? ' target="_blank" rel="noopener noreferrer"' : '';
// Tab bawah (HP): maksimal 3 menu tanpa submenu
$tabs = array_slice(array_values(array_filter($menu, static fn (array $i): bool => empty($i['children']) && $i['href'] !== '#')), 0, 3);
$tabIcon = static fn (?string $path): string => match ($path) { '' => 'home', 'berita' => 'news', 'ppid' => 'info', default => 'doc' };
$isNavigationGroupActive = static function (array $group) use ($isNavigationPathActive): bool {
    foreach ($group['children'] ?? [] as $child) {
        if ($isNavigationPathActive($child['path'])) {
            return true;
        }
    }

    return false;
};
?>

<nav id="mainNav">
  <a href="<?= base_url() ?>" class="logo">
    <span class="logo-marks">
      <?php if ($logoImageUrl !== ''): ?>
        <img class="logo-mark-primary" src="<?= esc($logoImageUrl) ?>" alt="<?= esc($identity['school_name']) ?>">
      <?php else: ?>
        <em><?= esc($identity['logo_mark']) ?></em>
      <?php endif; ?>
      <?php if ($logoSecondaryImageUrl !== ''): ?>
        <img class="logo-mark-secondary" src="<?= esc($logoSecondaryImageUrl) ?>" alt="Logo identitas tambahan">
      <?php endif; ?>
    </span>
    <div class="logo-sub">
      <strong><?= esc($identity['school_name']) ?></strong>
      <span><?= esc($identity['location_name']) ?></span>
    </div>
  </a>

  <div class="nav-center">
    <ul id="navMenu">
      <li class="nav-pill-indicator" id="navIndicator" aria-hidden="true"></li>
      <?php foreach ($menu as $groupIndex => $group): ?>
        <?php if (empty($group['children'])): ?>
        <?php $isLinkActive = $isNavigationPathActive($group['path']); ?>
        <li><a href="<?= esc($group['href']) ?>" class="<?= $isLinkActive ? 'active' : '' ?>"<?= $isLinkActive ? ' aria-current="page"' : '' ?><?= $linkAttr($group) ?>><?= esc($group['title']) ?></a></li>
        <?php else: ?>
        <?php $groupId = 'navigationSubmenu' . $groupIndex; ?>
        <li class="nav-dropdown">
          <button type="button" class="nav-dropdown-toggle<?= $isNavigationGroupActive($group) ? ' active' : '' ?>" aria-expanded="false" aria-controls="<?= esc($groupId) ?>"<?= $isNavigationGroupActive($group) ? ' aria-current="page"' : '' ?>>
            <?= esc($group['title']) ?> <span aria-hidden="true">⌄</span>
          </button>
          <ul class="nav-dropdown-panel" id="<?= esc($groupId) ?>" aria-label="<?= esc('Submenu ' . $group['title']) ?>">
            <?php foreach ($group['children'] ?? [] as $child): ?>
              <?php $isChildActive = $isNavigationPathActive($child['path']); ?>
              <li><a href="<?= esc($child['href']) ?>" class="<?= $isChildActive ? 'active' : '' ?>"<?= $isChildActive ? ' aria-current="page"' : '' ?><?= ($child['target_blank'] ?? false) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= esc($child['title']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php endif; ?>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="nav-right">
    <button type="button" class="nav-menu-toggle" id="navMenuToggle" aria-expanded="false" aria-controls="navMenu" aria-label="Buka menu navigasi">
      <?= $svg('menu') ?>
    </button>
    <?php if ($spmb): ?>
    <a href="<?= esc($spmb['href']) ?>"<?= $linkAttr($spmb) ?> class="btn-nav-spmb" aria-label="Informasi SPMB">
      <span class="dot"></span>
      <span class="spmb-cube" aria-hidden="true">
        <span class="spmb-cube-face spmb-cube-front">S</span>
        <span class="spmb-cube-face spmb-cube-right">P</span>
        <span class="spmb-cube-face spmb-cube-back">M</span>
        <span class="spmb-cube-face spmb-cube-left">B</span>
        <span class="spmb-cube-face spmb-cube-top">✦</span>
        <span class="spmb-cube-face spmb-cube-bottom">✦</span>
      </span>
      <span class="lbl"><?= esc($spmb['title']) ?></span>
      <?= $svg('arrow', 'ar') ?>
    </a>
    <?php endif; ?>
  </div>
</nav>

<div class="tabbar" role="navigation" aria-label="Navigasi utama">
  <?php foreach ($tabs as $n => $tab): ?>
  <?php if ($n === 2 && $spmb): ?>
  <a href="<?= esc($spmb['href']) ?>" class="tb tb-fab<?= $isNavigationPathActive('spmb') ? ' active' : '' ?>"<?= $linkAttr($spmb) ?>><span class="tb-ic"><?= $svg('spmb') ?></span><small><?= esc($spmb['title']) ?></small></a>
  <?php endif; ?>
  <a href="<?= esc($tab['href']) ?>" class="tb<?= $isNavigationPathActive($tab['path']) ? ' active' : '' ?>"<?= $linkAttr($tab) ?>><span class="tb-ic"><?= $svg($tabIcon($tab['path'])) ?></span><small><?= esc($tab['title']) ?></small></a>
  <?php endforeach; ?>
  <?php if (count($tabs) < 3 && $spmb): ?>
  <a href="<?= esc($spmb['href']) ?>" class="tb tb-fab"<?= $linkAttr($spmb) ?>><span class="tb-ic"><?= $svg('spmb') ?></span><small><?= esc($spmb['title']) ?></small></a>
  <?php endif; ?>
  <button type="button" class="tb" id="sheetOpen" aria-haspopup="dialog" aria-controls="sheet"><span class="tb-ic"><?= $svg('menu') ?></span><small>Menu</small></button>
</div>

<div class="sheet" id="sheet" role="dialog" aria-modal="true" aria-label="Menu lengkap" aria-hidden="true">
  <div class="sheet-bg" data-close></div>
  <div class="sheet-panel" id="sheetPanel">
    <div class="sheet-grab" id="sheetGrab"><i></i></div>
    <div class="sheet-head">
      <div class="logo">
        <span class="logo-marks">
          <?php if ($logoImageUrl !== ''): ?>
            <img class="logo-mark-primary" src="<?= esc($logoImageUrl) ?>" alt="<?= esc($identity['school_name']) ?>">
          <?php else: ?>
            <em><?= esc($identity['logo_mark']) ?></em>
          <?php endif; ?>
          <?php if ($logoSecondaryImageUrl !== ''): ?>
            <img class="logo-mark-secondary" src="<?= esc($logoSecondaryImageUrl) ?>" alt="Logo identitas tambahan">
          <?php endif; ?>
        </span>
        <div class="logo-sub"><strong><?= esc($identity['school_name']) ?></strong><span><?= esc($identity['location_name']) ?></span></div>
      </div>
      <button type="button" class="sheet-x" data-close aria-label="Tutup">&times;</button>
    </div>
    <div class="sheet-list">
      <?php foreach ($menu as $group): ?>
        <?php if (empty($group['children'])): ?>
        <?php $isLinkActive = $isNavigationPathActive($group['path']); ?>
        <a href="<?= esc($group['href']) ?>" class="<?= $isLinkActive ? 'active' : '' ?>"<?= $linkAttr($group) ?>><span class="si"><?= $svg($tabIcon($group['path'])) ?></span><?= esc($group['title']) ?><?= $svg('arrow', 'go') ?></a>
        <?php else: ?>
        <details class="sheet-group" <?= $isNavigationGroupActive($group) ? 'open' : '' ?>>
          <summary><span class="si"><?= $svg($group['title'] === 'Profil Sekolah' ? 'info' : ($group['title'] === 'Program Keahlian' ? 'spmb' : 'doc')) ?></span><?= esc($group['title']) ?><span class="sheet-chevron" aria-hidden="true">⌄</span></summary>
          <div class="sheet-submenu">
            <?php foreach ($group['children'] ?? [] as $child): ?>
              <?php $isChildActive = $isNavigationPathActive($child['path']); ?>
              <a href="<?= esc($child['href']) ?>" class="<?= $isChildActive ? 'active' : '' ?>"<?= $isChildActive ? ' aria-current="page"' : '' ?><?= ($child['target_blank'] ?? false) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= esc($child['title']) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php if ($spmb): ?>
    <a href="<?= esc($spmb['href']) ?>"<?= $linkAttr($spmb) ?> class="btn-nav-spmb sheet-cta"><span class="dot"></span><span class="lbl"><?= esc($spmb['title']) ?></span><?= $svg('arrow', 'ar') ?></a>
    <?php endif; ?>
  </div>
</div>
