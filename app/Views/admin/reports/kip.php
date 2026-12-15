<?php $s = $stat; $n = static fn ($v) => number_format((int) $v, 0, ',', '.'); $d = static fn ($v) => $v ? tgl_id($v) : '-'; $no = 0; ?>
<div class="kop center">
    <h1>LAPORAN KETERBUKAAN INFORMASI PUBLIK</h1>
    <div><strong><?= esc(strtoupper($identity['school_name'] . ' ' . $identity['location_name'])) ?></strong></div>
    <div class="muted">Melalui Website: <?= esc($url) ?></div>
</div>
<p class="center">Periode: <strong><?= esc($d($from)) ?></strong> s/d <strong><?= esc($d($to)) ?></strong><br><span class="muted">Disusun berdasarkan UU No. 14 Tahun 2008 tentang Keterbukaan Informasi Publik</span></p>

<h2>A. Dasar &amp; Tujuan</h2>
<p>Laporan ini memuat informasi publik yang disediakan dan diumumkan badan publik melalui website resmi sekolah, serta layanan permintaan informasi dari masyarakat, sebagai bentuk akuntabilitas dan transparansi penyelenggaraan layanan pendidikan.</p>

<h2>B. Ringkasan Layanan Informasi</h2>
<table>
    <tr><th>Uraian</th><th class="n">Jumlah</th></tr>
    <tr><td>Halaman informasi yang dipublikasikan</td><td class="n"><?= $n($s['pages_publish']) ?></td></tr>
    <tr><td>Berita / pengumuman yang dipublikasikan</td><td class="n"><?= $n($s['posts_publish']) ?></td></tr>
    <tr><td>Berita / pengumuman baru pada periode</td><td class="n"><?= $n($s['posts_new']) ?></td></tr>
    <tr><td>Album galeri dokumentasi kegiatan</td><td class="n"><?= $n($s['albums']) ?></td></tr>
    <tr><td>Data struktur organisasi, guru, dan tenaga kependidikan</td><td class="n"><?= $n($s['staff']) ?></td></tr>
    <tr><td>Pesan / permohonan informasi masuk pada periode</td><td class="n"><?= $n($s['msg_period']) ?></td></tr>
    <tr><td>Pesan / permohonan yang belum ditindaklanjuti</td><td class="n"><?= $n($s['msg_new']) ?></td></tr>
</table>

<h2>C. Daftar Informasi Publik</h2>
<h3>1. Informasi Profil &amp; Layanan (Halaman Website)</h3>
<table><tr><th class="n">No</th><th>Judul Informasi</th><th>Tautan</th><th>Tanggal</th></tr>
<?php $no = 0; foreach ($pubPages as $r): ?><tr><td class="n"><?= ++$no ?></td><td><?= esc($r['title']) ?></td><td><?= esc($url . '/' . $r['slug']) ?></td><td><?= esc($d($r['tgl'])) ?></td></tr><?php endforeach; ?>
<?php if (! $pubPages): ?><tr><td colspan="4">Belum ada halaman terbit.</td></tr><?php endif; ?></table>

<h3>2. Informasi Berkala &amp; Serta-Merta (Berita / Pengumuman, 100 terbaru)</h3>
<table><tr><th class="n">No</th><th>Judul Informasi</th><th>Tautan</th><th>Tanggal</th></tr>
<?php $no = 0; foreach ($pubPosts as $r): ?><tr><td class="n"><?= ++$no ?></td><td><?= esc($r['title']) ?></td><td><?= esc($url . '/berita/' . $r['slug']) ?></td><td><?= esc($d($r['tgl'])) ?></td></tr><?php endforeach; ?>
<?php if (! $pubPosts): ?><tr><td colspan="4">Belum ada berita terbit.</td></tr><?php endif; ?></table>

<h3>3. Informasi Tersedia Setiap Saat</h3>
<table><tr><th class="n">No</th><th>Jenis Informasi</th><th>Tautan</th></tr>
<tr><td class="n">1</td><td>Galeri kegiatan sekolah</td><td><?= esc($url) ?>/galeri</td></tr>
<tr><td class="n">2</td><td>Struktur organisasi</td><td><?= esc($url) ?>/struktur-organisasi</td></tr>
<tr><td class="n">3</td><td>Guru &amp; wali kelas</td><td><?= esc($url) ?>/guru-wali-kelas</td></tr>
<tr><td class="n">4</td><td>Staf tata usaha</td><td><?= esc($url) ?>/staf-tata-usaha</td></tr>
<tr><td class="n">5</td><td>Layanan pesan / permohonan informasi</td><td><?= esc($url) ?>/pesan</td></tr></table>

<h2>D. Mekanisme Permohonan Informasi</h2>
<p>Pemohon menyampaikan permohonan melalui formulir pesan pada website atau datang langsung ke sekolah. Badan publik memberikan tanggapan tertulis paling lambat 10 (sepuluh) hari kerja sejak permohonan diterima, dan dapat diperpanjang paling lama 7 (tujuh) hari kerja disertai alasan tertulis. Pemohon yang tidak puas dapat mengajukan keberatan kepada atasan PPID dan selanjutnya sengketa informasi kepada Komisi Informasi.</p>

<h2>E. Evaluasi &amp; Tindak Lanjut</h2>
<p>Total pesan/permohonan sepanjang waktu: <?= $n($s['msg_total']) ?>. Aktivitas pembaruan konten pada periode: <?= $n($s['activities']) ?> aktivitas pengelolaan. Pembaruan informasi publik dilakukan secara berkala oleh pengelola website.</p>

<table class="ttd"><tr><td>Mengetahui,<br>Kepala Sekolah / Atasan PPID<br><br><br><br>(................................)<br>NIP. ..........................</td>
<td><?= esc(ucwords(strtolower($identity['location_name']))) ?>, <?= esc($d($printed)) ?><br>Pengelola Informasi Website<br><br><br><br><strong><?= esc($author) ?></strong></td></tr></table>
