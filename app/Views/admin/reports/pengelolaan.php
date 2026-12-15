<?php $s = $stat; $n = static fn ($v) => number_format((int) $v, 0, ',', '.'); $d = static fn ($v) => $v ? tgl_id($v) : '-'; ?>
<div class="kop center">
    <h1>LAPORAN PENGELOLAAN WEBSITE</h1>
    <div><strong><?= esc(strtoupper($identity['school_name'] . ' ' . $identity['location_name'])) ?></strong></div>
    <div class="muted"><?= esc($url) ?></div>
</div>
<p class="center">Periode: <strong><?= esc($d($from)) ?></strong> s/d <strong><?= esc($d($to)) ?></strong><br><span class="muted">Dicetak: <?= esc($d($printed)) ?> oleh <?= esc($author) ?></span></p>

<h2>A. Ringkasan Umum</h2>
<table>
    <tr><th>Indikator</th><th class="n">Jumlah</th><th>Indikator</th><th class="n">Jumlah</th></tr>
    <tr><td>Berita terbit</td><td class="n"><?= $n($s['posts_publish']) ?></td><td>Halaman terbit</td><td class="n"><?= $n($s['pages_publish']) ?></td></tr>
    <tr><td>Berita draf</td><td class="n"><?= $n($s['posts_draft']) ?></td><td>Halaman draf</td><td class="n"><?= $n($s['pages_draft']) ?></td></tr>
    <tr><td>Berita baru pada periode</td><td class="n"><?= $n($s['posts_new']) ?></td><td>Berita di tempat sampah</td><td class="n"><?= $n($s['posts_trash']) ?></td></tr>
    <tr><td>Kategori / Tag</td><td class="n"><?= $n($s['categories']) ?> / <?= $n($s['tags']) ?></td><td>Berkas media</td><td class="n"><?= $n($s['media']) ?></td></tr>
    <tr><td>Album galeri</td><td class="n"><?= $n($s['albums']) ?></td><td>Hero slider</td><td class="n"><?= $n($s['slides']) ?></td></tr>
    <tr><td>Item menu navigasi</td><td class="n"><?= $n($s['menu']) ?></td><td>Data SDM (struktur/guru/TU)</td><td class="n"><?= $n($s['staff']) ?></td></tr>
</table>

<h2>B. Pengelolaan Konten</h2>
<h3>1. Berita terbit per kategori</h3>
<table><tr><th>Kategori</th><th class="n">Jumlah</th></tr>
<?php foreach ($postsByCat as $r): ?><tr><td><?= esc($r['name']) ?></td><td class="n"><?= $n($r['total']) ?></td></tr><?php endforeach; ?>
<?php if (! $postsByCat): ?><tr><td colspan="2">Belum ada berita terbit.</td></tr><?php endif; ?></table>

<?php if ($topPosts): ?>
<h3>2. Berita paling banyak dibaca</h3>
<table><tr><th>Judul</th><th>Tanggal Terbit</th><th class="n">Dibaca</th></tr>
<?php foreach ($topPosts as $r): ?><tr><td><?= esc($r['title']) ?></td><td><?= esc($d($r['published_at'])) ?></td><td class="n"><?= $n($r['view_count']) ?></td></tr><?php endforeach; ?></table>
<?php endif; ?>

<h3><?= $topPosts ? '3' : '2' ?>. Berita yang dibuat pada periode laporan</h3>
<table><tr><th>Judul</th><th>Status</th><th>Dibuat</th></tr>
<?php foreach ($newPosts as $r): ?><tr><td><?= esc($r['title']) ?></td><td><?= esc($r['status']) ?></td><td><?= esc($d($r['created_at'])) ?></td></tr><?php endforeach; ?>
<?php if (! $newPosts): ?><tr><td colspan="3">Tidak ada berita baru pada periode ini.</td></tr><?php endif; ?></table>

<h2>C. Pengguna &amp; Hak Akses</h2>
<p>Total pengguna <?= $n($s['users']) ?>, aktif <?= $n($s['users_active']) ?>. Login berhasil pada periode: <?= $n($s['logins']) ?>.</p>
<table><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Login Terakhir</th></tr>
<?php foreach ($users as $r): ?><tr><td><?= esc($r['name']) ?></td><td><?= esc($r['username']) ?></td><td><?= esc($r['roles'] ?? '-') ?></td><td><?= esc($r['status']) ?></td><td><?= esc($d($r['last_login'])) ?></td></tr><?php endforeach; ?></table>

<h2>D. Aktivitas Pengelolaan (Activity Log)</h2>
<p>Total aktivitas tercatat pada periode: <strong><?= $n($s['activities']) ?></strong>.</p>
<table><tr><th>Modul</th><th class="n">Aktivitas</th></tr>
<?php foreach ($byModule as $r): ?><tr><td><?= esc($r['module']) ?></td><td class="n"><?= $n($r['total']) ?></td></tr><?php endforeach; ?>
<?php if (! $byModule): ?><tr><td colspan="2">Tidak ada aktivitas.</td></tr><?php endif; ?></table>
<table><tr><th>Pengelola</th><th class="n">Aktivitas</th></tr>
<?php foreach ($byUser as $r): ?><tr><td><?= esc($r['name']) ?></td><td class="n"><?= $n($r['total']) ?></td></tr><?php endforeach; ?></table>
<h3>40 aktivitas terbaru</h3>
<table><tr><th>Waktu</th><th>Pengelola</th><th>Modul</th><th>Keterangan</th></tr>
<?php foreach ($logs as $r): ?><tr><td><?= esc($r['created_at']) ?></td><td><?= esc($r['name'] ?? 'Sistem') ?></td><td><?= esc($r['module'] ?? '-') ?></td><td><?= esc($r['description'] ?: $r['action']) ?></td></tr><?php endforeach; ?></table>

<h2>E. Interaksi Pengunjung</h2>
<table>
    <tr><td>Pesan masuk pada periode</td><td class="n"><?= $n($s['msg_period']) ?></td></tr>
    <tr><td>Total pesan masuk</td><td class="n"><?= $n($s['msg_total']) ?></td></tr>
    <tr><td>Pesan belum ditindaklanjuti</td><td class="n"><?= $n($s['msg_new']) ?></td></tr>
</table>

<table class="ttd"><tr><td>Mengetahui,<br>Kepala Sekolah<br><br><br><br>(................................)<br>NIP. ..........................</td>
<td><?= esc(ucwords(strtolower($identity['location_name']))) ?>, <?= esc($d($printed)) ?><br>Administrator Website<br><br><br><br><strong><?= esc($author) ?></strong></td></tr></table>
