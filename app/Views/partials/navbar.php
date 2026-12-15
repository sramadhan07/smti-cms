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
            ['title' => 'Visi, Misi & Tujuan', 'href' => base_url('visi-misi-tujuan'), 'path' => 'visi-misi-tujuan', 'target_blank' => false],
            ['title' => 'Sejarah & Tugas Fungsi', 'href' => base_url('sejarah-tugas-fungsi'), 'path' => 'sejarah-tugas-fungsi', 'target_blank' => false],
            ['title' => 'Struktur Organisasi & Profil Pimpinan', 'href' => base_url('struktur-organisasi'), 'path' => 'struktur-organisasi', 'target_blank' => false],
            ['title' => 'Akreditasi & Prestasi Sekolah', 'href' => base_url('akreditasi-prestasi-sekolah'), 'path' => 'akreditasi-prestasi-sekolah', 'target_blank' => false],
        ],
    ],
    [
        'title' => 'Program Keahlian',
        'children' => [
            ['title' => 'Teknik Kimia Industri', 'href' => base_url('keahlian/teknik-kimia-industri'), 'path' => 'keahlian/teknik-kimia-industri', 'target_blank' => false],
            ['title' => 'Analisis Pengujian Laboratorium', 'href' => base_url('keahlian/analisis-pengujian-laboratorium'), 'path' => 'keahlian/analisis-pengujian-laboratorium', 'target_blank' => false],
            ['title' => 'Teknik Mekanik Industri', 'href' => base_url('keahlian/teknik-mekanik-industri'), 'path' => 'keahlian/teknik-mekanik-industri', 'target_blank' => false],
        ],
    ],
];

$navLinks = [];
$navigationGroups = [];

$resolveNavigationUrl = static function (string $url): ?string {
    if (preg_match('#^https?://#i', $url) || preg_match('/^#(?:[A-Za-z0-9_-]+)?$/', $url)) {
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
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $itemsById = [];
        foreach ($rows as $row) {
            if ($row['parent_id'] !== null) {
                continue;
            }
            $href = $resolveNavigationUrl(trim((string) $row['url']));
            if ($href === null) {
                continue;
            }
            $itemsById[(int) $row['id']] = [
                'title' => (string) $row['label'],
                'href' => $href,
                'path' => str_starts_with($row['url'], '/') ? trim((string) parse_url($row['url'], PHP_URL_PATH), '/') : '',
                'target_blank' => (int) ($row['target_blank'] ?? 0) === 1,
                'children' => [],
            ];
        }

        foreach ($rows as $row) {
            $parentId = (int) ($row['parent_id'] ?? 0);
            if ($parentId === 0 || ! isset($itemsById[$parentId])) {
                continue;
            }
            $href = $resolveNavigationUrl(trim((string) $row['url']));
            if ($href === null) {
                continue;
            }
            $itemsById[$parentId]['children'][] = [
                'title' => (string) $row['label'],
                'href' => $href,
                'path' => str_starts_with($row['url'], '/') ? trim((string) parse_url($row['url'], PHP_URL_PATH), '/') : '',
                'target_blank' => (int) ($row['target_blank'] ?? 0) === 1,
            ];
        }

        foreach ($itemsById as $item) {
            if ($item['children'] !== []) {
                $navigationGroups[] = $item;
            } else {
                $navLinks[] = $item;
            }
        }
    }
} catch (\Throwable $e) {
    log_message('warning', 'Public navigation items could not be loaded: {0}', [$e->getMessage()]);
}

if ($navLinks === [] && $navigationGroups === []) {
    $navLinks = $fallbackNavLinks;
    $navigationGroups = $fallbackNavigationGroups;
}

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

$isNavigationPathActive = static fn (string $path): bool => $path !== ''
    && ($currentUri === $path || str_starts_with($currentUri, $path . '/'));

$isNavigationGroupActive = static function (array $group) use ($isNavigationPathActive): bool {
    foreach ($group['children'] ?? [] as $child) {
        if ($isNavigationPathActive($child['path'])) {
            return true;
        }
    }
    return false;
};
?>

<nav id="mainNav" class="pro-nav">
  <!-- KIRI: Logo -->
  <a href="<?= base_url() ?>" class="logo">
    <?php if (!empty($logoImageUrl)): ?>
      <img src="<?= esc($logoImageUrl) ?>" alt="<?= esc($identity['school_name']) ?>" style="width:42px;height:42px;object-fit:contain">
    <?php else: ?>
      <em><?= esc($identity['logo_mark']) ?></em>
    <?php endif; ?>
    <div class="logo-sub">
      <strong><?= esc($identity['school_name']) ?></strong>
      <span><?= esc($identity['location_name']) ?></span>
    </div>
  </a>

  <!-- TENGAH: Menu Utama Desktop (Tanpa Panah Bawah) -->
  <div class="nav-center">
    <ul id="navMenu">
      <?php foreach ($navLinks as $link): ?>
        <?php if ($link['path'] === 'spmb') continue; ?>
        <?php $isLinkActive = $link['path'] === '' ? $isHome : $isNavigationPathActive($link['path']); ?>
        <li>
          <a href="<?= esc($link['href']) ?>"
             class="nav-link<?= $isLinkActive ? ' active' : '' ?>"
             <?= $isLinkActive ? ' aria-current="page"' : '' ?>
             <?= $link['target_blank'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
            <span><?= esc($link['title']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>

      <?php foreach ($navigationGroups as $groupIndex => $group): ?>
        <?php $groupId = 'navigationSubmenu' . $groupIndex; ?>
        <?php $isGroupActive = $isNavigationGroupActive($group); ?>
        <li class="nav-dropdown">
          <button type="button"
                  class="nav-link nav-dropdown-toggle<?= $isGroupActive ? ' active' : '' ?>"
                  aria-expanded="false"
                  aria-controls="<?= esc($groupId) ?>"
                  <?= $isGroupActive ? ' aria-current="page"' : '' ?>>
            <span><?= esc($group['title']) ?></span>
          </button>
          <ul class="nav-dropdown-panel" id="<?= esc($groupId) ?>" aria-label="<?= esc('Submenu ' . $group['title']) ?>">
            <?php foreach ($group['children'] ?? [] as $child): ?>
              <?php $isChildActive = $isNavigationPathActive($child['path']); ?>
              <li>
                <a href="<?= esc($child['href']) ?>"
                   class="<?= $isChildActive ? 'active' : '' ?>"
                   <?= $isChildActive ? ' aria-current="page"' : '' ?>
                   <?= ($child['target_blank'] ?? false) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                  <?= esc($child['title']) ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <!-- KANAN: Tombol Mobile Toggle & CTA SPMB -->
  <div class="nav-right">
    <button type="button" class="nav-menu-toggle" id="navMenuToggle" aria-expanded="false" aria-controls="navMenu" aria-label="Buka menu navigasi">
      <?= $svg('menu') ?>
    </button>
    <a href="<?= base_url('spmb') ?>" class="btn-nav-spmb" aria-label="Informasi SPMB">
      <span class="dot"></span>
      <span class="lbl">SPMB</span>
      <?= $svg('arrow', 'ar') ?>
    </a>
  </div>
</nav>

<!-- ===== MOBILE: Bottom Tabbar ===== -->
<div class="tabbar" role="navigation" aria-label="Navigasi utama">
  <a href="<?= base_url() ?>" class="tb<?= $isHome ? ' active' : '' ?>"><span class="tb-ic"><?= $svg('home') ?></span><small>Beranda</small></a>
  <a href="<?= base_url('berita') ?>" class="tb<?= $isNews ? ' active' : '' ?>"><span class="tb-ic"><?= $svg('news') ?></span><small>Berita</small></a>
  <a href="<?= base_url('spmb') ?>" class="tb tb-fab<?= $isSpmb ? ' active' : '' ?>"><span class="tb-ic"><?= $svg('spmb') ?></span><small>SPMB</small></a>
  <a href="<?= base_url('ppid') ?>" class="tb<?= $isPpid ? ' active' : '' ?>"><span class="tb-ic"><?= $svg('info') ?></span><small>PPID</small></a>
  <button type="button" class="tb" id="sheetOpen" aria-haspopup="dialog" aria-controls="sheet"><span class="tb-ic"><?= $svg('menu') ?></span><small>Menu</small></button>
</div>

<!-- ===== MOBILE: Bottom Sheet Menu ===== -->
<div class="sheet" id="sheet" role="dialog" aria-modal="true" aria-label="Menu lengkap" aria-hidden="true">
  <div class="sheet-bg" data-close></div>
  <div class="sheet-panel" id="sheetPanel">
    <div class="sheet-grab" id="sheetGrab"><i></i></div>
    <div class="sheet-head">
      <div class="logo">
        <?php if (!empty($logoImageUrl)): ?>
          <img src="<?= esc($logoImageUrl) ?>" alt="<?= esc($identity['school_name']) ?>" style="width:38px;height:38px;object-fit:contain">
        <?php else: ?>
          <em><?= esc($identity['logo_mark']) ?></em>
        <?php endif; ?>
        <div class="logo-sub"><strong><?= esc($identity['school_name']) ?></strong><span><?= esc($identity['location_name']) ?></span></div>
      </div>
      <button type="button" class="sheet-x" data-close aria-label="Tutup">&times;</button>
    </div>
    <div class="sheet-list">
      <?php foreach ($navLinks as $link): ?>
        <?php if ($link['path'] === 'spmb') continue; ?>
        <?php $isLinkActive = $link['path'] === '' ? $isHome : $isNavigationPathActive($link['path']); ?>
        <?php $icon = $link['path'] === '' ? 'home' : ($link['path'] === 'berita' ? 'news' : ($link['path'] === 'ppid' ? 'info' : 'doc')); ?>
        <a href="<?= esc($link['href']) ?>" class="<?= $isLinkActive ? 'active' : '' ?>"<?= $isLinkActive ? ' aria-current="page"' : '' ?><?= $link['target_blank'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
          <span class="si"><?= $svg($icon) ?></span><?= esc($link['title']) ?><?= $svg('arrow', 'go') ?>
        </a>
      <?php endforeach; ?>
      <?php foreach ($navigationGroups as $group): ?>
        <details class="sheet-group" <?= $isNavigationGroupActive($group) ? 'open' : '' ?>>
          <summary><span class="si"><?= $svg($group['title'] === 'Profil Sekolah' ? 'info' : ($group['title'] === 'Program Keahlian' ? 'spmb' : 'doc')) ?></span><?= esc($group['title']) ?><span class="sheet-chevron" aria-hidden="true">⌄</span></summary>
          <div class="sheet-submenu">
            <?php foreach ($group['children'] ?? [] as $child): ?>
              <?php $isChildActive = $isNavigationPathActive($child['path']); ?>
              <a href="<?= esc($child['href']) ?>" class="<?= $isChildActive ? 'active' : '' ?>"<?= $isChildActive ? ' aria-current="page"' : '' ?><?= ($child['target_blank'] ?? false) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= esc($child['title']) ?></a>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
    <a href="<?= base_url('spmb') ?>" class="btn-nav-spmb sheet-cta"><span class="dot"></span><span class="lbl">Daftar SPMB Sekarang</span><?= $svg('arrow', 'ar') ?></a>
  </div>
</div>