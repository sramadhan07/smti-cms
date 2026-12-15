<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Frontend\Home::index');

// Autentikasi
$routes->get('login', 'Auth\Login::index');
$routes->post('login', 'Auth\Login::attempt');
$routes->post('logout', 'Auth\Login::logout');

// Area admin (wajib login)
$routes->group('admin', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'Admin\Dashboard::index');

    // Profil saya
    $routes->get('profile', 'Admin\Profile::index');
    $routes->post('profile', 'Admin\Profile::update');

    // Konten (Berita & Artikel, Halaman)
    $routes->post('posts/quick-draft', 'Admin\Posts::quickDraft', ['filter' => 'permission:posts.create']);
    foreach (['posts' => 'Posts', 'pages' => 'Pages'] as $r => $c) {
        $routes->get($r, "Admin\\$c::index", ['filter' => "permission:$r.view"]);
        $routes->post("$r/bulk", "Admin\\$c::bulk", ['filter' => "permission:$r.edit"]);
        $routes->get("$r/create", "Admin\\$c::create", ['filter' => "permission:$r.create"]);
        $routes->post("$r/store", "Admin\\$c::store", ['filter' => "permission:$r.create"]);
        $routes->get("$r/(:num)/edit", "Admin\\$c::edit/$1", ['filter' => "permission:$r.edit"]);
        $routes->post("$r/(:num)/update", "Admin\\$c::update/$1", ['filter' => "permission:$r.edit"]);
        $routes->post("$r/(:num)/quick-update", "Admin\\$c::quickUpdate/$1", ['filter' => "permission:$r.edit"]);
        $routes->post("$r/(:num)/autosave", "Admin\\$c::autosave/$1", ['filter' => "permission:$r.edit"]);
        $routes->get("$r/(:num)/revisions", "Admin\\$c::revisions/$1", ['filter' => "permission:$r.view"]);
        $routes->post("$r/(:num)/revisions/(:num)/restore", "Admin\\$c::restoreRevision/$1/$2", ['filter' => "permission:$r.edit"]);
        $routes->post("$r/(:num)/trash", "Admin\\$c::trash/$1", ['filter' => "permission:$r.delete"]);
        $routes->post("$r/(:num)/restore", "Admin\\$c::restore/$1", ['filter' => "permission:$r.delete"]);
        $routes->post("$r/(:num)/delete", "Admin\\$c::destroy/$1", ['filter' => "permission:$r.delete"]);
    }

    // Kategori
    $routes->get('categories', 'Admin\Categories::index', ['filter' => 'permission:posts.view']);
    $routes->post('categories/store', 'Admin\Categories::store', ['filter' => 'permission:posts.edit']);
    $routes->post('categories/(:num)/delete', 'Admin\Categories::delete/$1', ['filter' => 'permission:posts.edit']);
    $routes->get('tags', 'Admin\Tags::index', ['filter' => 'permission:posts.view']);
    $routes->post('tags/store', 'Admin\Tags::store', ['filter' => 'permission:posts.edit']);
    $routes->post('tags/(:num)/delete', 'Admin\Tags::delete/$1', ['filter' => 'permission:posts.edit']);

    // Pustaka media
    $routes->get('media', 'Admin\Media::index', ['filter' => 'permission:media.view']);
    $routes->get('media/picker', 'Admin\Media::picker', ['filter' => 'permission:media.view']);
    $routes->post('media/upload', 'Admin\Media::upload', ['filter' => 'permission:media.create']);
    $routes->post('media/(:num)/update', 'Admin\Media::update/$1', ['filter' => 'permission:media.edit']);
    $routes->post('media/(:num)/delete', 'Admin\Media::delete/$1', ['filter' => 'permission:media.delete']);
    $routes->get('galleries', 'Admin\Galleries::index', ['filter' => 'permission:media.view']);
    $routes->post('galleries', 'Admin\Galleries::store', ['filter' => 'permission:media.create']);
    $routes->get('galleries/(:num)', 'Admin\Galleries::show/$1', ['filter' => 'permission:media.view']);
    $routes->post('galleries/(:num)/images', 'Admin\Galleries::addImages/$1', ['filter' => 'permission:media.create']);
    $routes->post('galleries/(:num)/status', 'Admin\Galleries::updateStatus/$1', ['filter' => 'permission:media.edit']);
    $routes->post('galleries/(:num)/photos/(:num)/remove', 'Admin\Galleries::removePhoto/$1/$2', ['filter' => 'permission:media.edit']);
    $routes->post('galleries/(:num)/delete', 'Admin\Galleries::delete/$1', ['filter' => 'permission:media.delete']);

    // Direktori SDM
    $routes->get('sdm/(:segment)', 'Admin\StaffDirectory::index/$1', ['filter' => 'permission:school_profile.view']);
    $routes->get('sdm/(:segment)/create', 'Admin\StaffDirectory::create/$1', ['filter' => 'permission:school_profile.create']);
    $routes->post('sdm/(:segment)/store', 'Admin\StaffDirectory::store/$1', ['filter' => 'permission:school_profile.create']);
    $routes->get('sdm/(:segment)/(:num)/edit', 'Admin\StaffDirectory::edit/$1/$2', ['filter' => 'permission:school_profile.edit']);
    $routes->post('sdm/(:segment)/(:num)/update', 'Admin\StaffDirectory::update/$1/$2', ['filter' => 'permission:school_profile.edit']);
    $routes->post('sdm/(:segment)/(:num)/delete', 'Admin\StaffDirectory::delete/$1/$2', ['filter' => 'permission:school_profile.delete']);

    // Tampilan dan navigasi
    $routes->get('appearance/slides', 'Admin\HeroSlider::index', ['filter' => 'permission:appearance.view']);
    $routes->get('appearance/slides/create', 'Admin\HeroSlider::create', ['filter' => 'permission:appearance.create']);
    $routes->post('appearance/slides/store', 'Admin\HeroSlider::store', ['filter' => 'permission:appearance.create']);
    $routes->get('appearance/slides/(:num)/edit', 'Admin\HeroSlider::edit/$1', ['filter' => 'permission:appearance.edit']);
    $routes->post('appearance/slides/(:num)/update', 'Admin\HeroSlider::update/$1', ['filter' => 'permission:appearance.edit']);
    $routes->post('appearance/slides/(:num)/delete', 'Admin\HeroSlider::delete/$1', ['filter' => 'permission:appearance.delete']);
    $routes->get('navigation', 'Admin\Navigation::index', ['filter' => 'permission:navigation.view']);
    $routes->get('navigation/create', 'Admin\Navigation::create', ['filter' => 'permission:navigation.create']);
    $routes->post('navigation/store', 'Admin\Navigation::store', ['filter' => 'permission:navigation.create']);
    $routes->get('navigation/(:num)/edit', 'Admin\Navigation::edit/$1', ['filter' => 'permission:navigation.edit']);
    $routes->post('navigation/(:num)/update', 'Admin\Navigation::update/$1', ['filter' => 'permission:navigation.edit']);
    $routes->post('navigation/(:num)/delete', 'Admin\Navigation::delete/$1', ['filter' => 'permission:navigation.delete']);
    $routes->get('appearance/identity', 'Admin\SiteIdentity::index', ['filter' => 'permission:appearance.view']);
    $routes->post('appearance/identity', 'Admin\SiteIdentity::update', ['filter' => 'permission:appearance.edit']);
    $routes->get('services', 'Admin\SchoolServices::index', ['filter' => 'permission:services.view']);
    $routes->get('services/create', 'Admin\SchoolServices::create', ['filter' => 'permission:services.create']);
    $routes->post('services/store', 'Admin\SchoolServices::store', ['filter' => 'permission:services.create']);
    $routes->get('services/(:num)/edit', 'Admin\SchoolServices::edit/$1', ['filter' => 'permission:services.edit']);
    $routes->post('services/(:num)/update', 'Admin\SchoolServices::update/$1', ['filter' => 'permission:services.edit']);
    $routes->post('services/(:num)/delete', 'Admin\SchoolServices::delete/$1', ['filter' => 'permission:services.delete']);

    // Pesan masuk dari pengunjung
    $routes->get('messages', 'Admin\Messages::index', ['filter' => 'permission:notifications.view']);
    $routes->get('messages/(:num)', 'Admin\Messages::show/$1', ['filter' => 'permission:notifications.view']);
    $routes->post('messages/(:num)/status', 'Admin\Messages::setStatus/$1', ['filter' => 'permission:notifications.edit']);
    $routes->post('messages/(:num)/delete', 'Admin\Messages::delete/$1', ['filter' => 'permission:notifications.delete']);

    // Laporan komprehensif website
    $routes->post('laporan/cetak', 'Admin\Reports::download', ['filter' => 'permission:settings.view']);

    // SEO dan analitik
    $routes->get('seo-analitik', 'Admin\SeoAnalytics::index', ['filter' => 'permission:seo.view']);
    $routes->post('seo-analitik', 'Admin\SeoAnalytics::update', ['filter' => 'permission:seo.edit']);

    $routes->get('soon/(:segment)', 'Admin\Soon::show/$1');

    // Ganti password
    $routes->get('password', 'Admin\Password::index');
    $routes->post('password', 'Admin\Password::update');

    // Manajemen pengguna
    $routes->get('users', 'Admin\Users::index', ['filter' => 'permission:users.view']);
    $routes->get('users/create', 'Admin\Users::create', ['filter' => 'permission:users.create']);
    $routes->post('users/store', 'Admin\Users::store', ['filter' => 'permission:users.create']);
    $routes->get('users/(:num)/edit', 'Admin\Users::edit/$1', ['filter' => 'permission:users.edit']);
    $routes->post('users/(:num)/update', 'Admin\Users::update/$1', ['filter' => 'permission:users.edit']);
    $routes->post('users/(:num)/delete', 'Admin\Users::delete/$1', ['filter' => 'permission:users.delete']);

    // Role & hak akses
    $routes->get('roles', 'Admin\Roles::index', ['filter' => 'permission:users.manage']);
    $routes->get('roles/(:num)/edit', 'Admin\Roles::edit/$1', ['filter' => 'permission:users.manage']);
    $routes->post('roles/(:num)/update', 'Admin\Roles::update/$1', ['filter' => 'permission:users.manage']);
});

// Website publik
$routes->get('sitemap.xml', 'Frontend\Seo::sitemap');
$routes->get('robots.txt', 'Frontend\Seo::robots');
$routes->get('berita', 'Frontend\News::index');
$routes->get('berita/(:segment)', 'Frontend\News::show/$1');
$routes->get('galeri', 'Frontend\Gallery::index');
$routes->get('galeri/(:segment)', 'Frontend\Gallery::show/$1');
$routes->get('struktur-organisasi', 'Frontend\StaffDirectory::organization');
$routes->get('guru-wali-kelas', 'Frontend\StaffDirectory::teachers');
$routes->get('staf-tata-usaha', 'Frontend\StaffDirectory::administrativeStaff');
$routes->get('keahlian/(:segment)', 'Frontend\Keahlian::show/$1');
$routes->get('pesan', 'Frontend\Pesan::index');
$routes->get('pesan/soal', 'Frontend\Pesan::soal');
$routes->post('pesan', 'Frontend\Pesan::send');
$routes->get('(:segment)', 'Frontend\Page::show/$1'); // halaman dinamis dari CMS
