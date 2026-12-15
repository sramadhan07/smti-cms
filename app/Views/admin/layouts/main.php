<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Dashboard') ?> | CMS SHARELL</title>
    <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');</script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin.css') ?>" rel="stylesheet">
</head>
<body>
<?php
$names = ['super-admin' => 'Super Admin', 'editor' => 'Pengelola / Editor'];
$role  = $names[(session('roles') ?? [''])[0]] ?? 'Pengguna';
$init  = strtoupper(mb_substr((string) session('userName'), 0, 1));
$path  = trim(service('uri')->getPath(), '/');
$S     = static fn (string $n, string $slug, string $perm, string $icon = '') => [$n, 'admin/soon/' . $slug, $perm];
$M = [
    'Utama' => [
        ['Dashboard', 'house-door', 'admin', null],
    ],
    'Konten & Media' => [
        ['Berita & Artikel', 'newspaper', null, 'posts.view', [
            ['Semua Berita', 'admin/posts', 'posts.view'], ['Tambah Baru', 'admin/posts/create', 'posts.create'],
            ['Kategori', 'admin/categories', 'posts.view'], ['Tag', 'admin/tags', 'posts.view'], $S('Komentar', 'komentar', 'posts.view')]],
        ['Halaman', 'file-earmark-text', null, 'pages.view', [
            ['Semua Halaman', 'admin/pages', 'pages.view'], ['Tambah Baru', 'admin/pages/create', 'pages.create']]],
        ['Media Library', 'images', 'admin/media', 'media.view'],
        ['Galeri Kegiatan', 'collection', 'admin/galleries', 'media.view'],
    ],
    'Modul Khusus Sekolah' => [
        ['Direktori SDM', 'person-badge', null, 'school_profile.view', [
            ['Kepala Sekolah & KTU', 'admin/sdm/kepala-ktu', 'school_profile.view'],
            ['Guru & Wali Kelas', 'admin/sdm/guru-wali-kelas', 'school_profile.view'],
            ['Staf Tata Usaha', 'admin/sdm/staf-tata-usaha', 'school_profile.view']]],
        ['Agenda & Unduhan', 'calendar-event', null, 'events.view', [
            $S('Kalender Akademik', 'kalender-akademik', 'events.view'), $S('Pusat Unduhan', 'pusat-unduhan', 'events.view')]],
        ['Info PPDB', 'megaphone', null, 'services.view', [
            $S('Alur & Informasi', 'ppdb-alur-informasi', 'services.view'), $S('Brosur Digital', 'ppdb-brosur-digital', 'services.view')]],
    ],
    'Tampilan & Navigasi' => [
        ['Hero Slider', 'card-image', 'admin/appearance/slides', 'appearance.view'],
        ['Menu Navigasi', 'list-nested', 'admin/navigation', 'navigation.view'],
        ['Identitas Visual', 'palette', 'admin/appearance/identity', 'appearance.view'],
    ],
    'Interaksi & SEO' => [
        ['Pesan Masuk', 'inbox', 'admin/messages', 'notifications.view'],
        ['SEO & Analitik', 'graph-up', 'admin/soon/seo-analitik', 'seo.view'],
    ],
    'Sistem & Keamanan' => [
        ['Pengguna', 'people', null, 'users.view', [['Semua Pengguna', 'admin/users', 'users.view'], ['Tambah Pengguna', 'admin/users/create', 'users.create']]],
        ['Role & Hak Akses', 'shield-lock', 'admin/roles', 'users.manage'],
        ['Activity Log', 'clock-history', 'admin/soon/activity-log', 'logs.view'],
        ['Laporan Website', 'file-earmark-bar-graph', 'admin/laporan', 'settings.view'],
        ['Pengaturan Umum', 'gear', 'admin/soon/pengaturan-umum', 'settings.view'],
    ],
];
// Menu aktif = tautan dengan awalan terpanjang
$best = '';
foreach ($M as $items) {
    foreach ($items as $it) {
        foreach (isset($it[4]) ? $it[4] : [[0, $it[2]]] as $c) {
            $u = $c[1];
            if ($u && ($path === $u || str_starts_with($path, $u . '/')) && strlen($u) > strlen($best)) {
                $best = $u;
            }
        }
    }
}
$ok = static fn (?string $perm) => $perm === null || can($perm);
$gn = 0;
$unread = 0;
try {
    if (can('notifications.view') && db_connect()->tableExists('messages')) {
        $unread = db_connect()->table('messages')->where('status', 'new')->countAllResults();
    }
} catch (\Throwable $e) {
    $unread = 0;
}
?>
<aside class="sidebar">
    <div class="brand"><i class="bi bi-layers-fill"></i> School CMS</div>
    <ul class="menu">
        <?php foreach ($M as $group => $items):
            $vis = array_filter($items, static fn ($i) => $ok($i[3]));
            if (! $vis) continue; ?>
            <li class="glabel"><?= esc(strtoupper($group)) ?></li>
            <?php foreach ($vis as $it): ?>
                <?php if (! isset($it[4])): ?>
                    <li><a href="<?= base_url($it[2]) ?>" class="<?= $best === $it[2] ? 'active' : '' ?>"><i class="bi bi-<?= $it[1] ?>"></i><?= esc($it[0]) ?><?php if ($it[2] === 'admin/messages' && $unread > 0): ?> <span class="badge text-bg-danger ms-auto"><?= (int) $unread ?></span><?php endif; ?></a></li>
                <?php else:
                    $kids = array_filter($it[4], static fn ($c) => $ok($c[2]));
                    $open = in_array($best, array_column($kids, 1), true);
                    $gid  = 'g' . (++$gn); ?>
                    <li>
                        <a href="#<?= $gid ?>" class="grp <?= $open ? 'has-active' : '' ?>" data-bs-toggle="collapse" aria-expanded="<?= $open ? 'true' : 'false' ?>">
                            <i class="bi bi-<?= $it[1] ?>"></i><?= esc($it[0]) ?><i class="bi bi-chevron-down chev"></i>
                        </a>
                        <ul class="sub collapse <?= $open ? 'show' : '' ?>" id="<?= $gid ?>">
                            <?php foreach ($kids as $c): ?>
                                <li><a href="<?= base_url($c[1]) ?>" class="<?= $best === $c[1] ? 'active' : '' ?>"><?= esc($c[0]) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </ul>
</aside>

<div class="content">
    <div class="topbar">
        <div class="crumb">Aplikasi &rsaquo; <b><?= esc($title ?? '') ?></b></div>
        <div class="d-flex align-items-center gap-3">
            <a href="<?= base_url() ?>" target="_blank" class="text-decoration-none crumb" title="Lihat Website"><i class="bi bi-box-arrow-up-right"></i></a>
            <div class="dropdown">
                <button class="pf-trigger" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="tb-av"><?= esc($init) ?></span>
                    <span class="d-none d-md-block text-start lh-sm"><b><?= esc(session('userName')) ?></b><br><small><?= esc($role) ?></small></span>
                    <i class="bi bi-chevron-down small"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end pf-menu">
                    <div class="profile">
                        <div class="av"><?= esc($init) ?></div>
                        <b><?= esc(session('userName')) ?></b>
                        <small><?= esc($role) ?></small>
                        <a href="<?= base_url('admin/profile') ?>" class="btn btn-sm"><i class="bi bi-person-lines-fill"></i> Lihat Profil</a>
                        <form action="<?= base_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?>
                            <button class="btn btn-sm btn-logout"><i class="bi bi-box-arrow-right"></i> Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <main>
        <?php if (session()->getFlashdata('success')): ?><div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div><?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?><div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div><?php endif; ?>
        <?= $this->renderSection('content') ?>
    </main>
</div>

<label class="dm">Dark Mode <input class="form-check-input m-0" type="checkbox" role="switch" id="dm"></label>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var t = document.getElementById('dm'), h = document.documentElement;
    t.checked = h.getAttribute('data-bs-theme') === 'dark';
    t.addEventListener('change', function () {
        var v = t.checked ? 'dark' : 'light';
        h.setAttribute('data-bs-theme', v); localStorage.setItem('theme', v);
    });
})();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
