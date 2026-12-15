<?php
$s = $stat;
$m = $manual;
$n = static fn ($v) => number_format((int) $v, 0, ',', '.');
$d = static fn ($v) => $v ? tgl_id($v) : '[Belum diisi]';
$text = static fn ($value): string => trim((string) $value) === '' ? '[Belum diisi]' : (string) $value;
$number = static function ($value): string {
    if (! is_numeric($value)) {
        return '[Belum diisi]';
    }

    return number_format((float) $value, (float) $value === (float) (int) $value ? 0 : 2, ',', '.');
};
$durationSeconds = static function ($value): ?int {
    if (! preg_match('/^\d{1,3}:[0-5]\d$/', trim((string) $value))) {
        return null;
    }

    [$minutes, $seconds] = array_map('intval', explode(':', trim((string) $value)));

    return ($minutes * 60) + $seconds;
};
$formatDurationDelta = static function (int $seconds): string {
    $sign = $seconds < 0 ? '-' : ($seconds > 0 ? '+' : '');
    $seconds = abs($seconds);

    return $sign . sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
};
$metric = static function (array $current, array $previous, string $key, bool $duration = false) use ($durationSeconds, $formatDurationDelta): array {
    $currentValue = $duration ? $durationSeconds($current[$key] ?? '') : ($current[$key] ?? null);
    $previousValue = $duration ? $durationSeconds($previous[$key] ?? '') : ($previous[$key] ?? null);
    $currentNumeric = is_numeric($currentValue) ? (float) $currentValue : null;
    $previousNumeric = is_numeric($previousValue) ? (float) $previousValue : null;

    if ($currentNumeric === null || $previousNumeric === null) {
        return ['delta' => '[Belum diisi]', 'percent' => '[Belum diisi]'];
    }

    $delta = $currentNumeric - $previousNumeric;
    $percent = $previousNumeric != 0.0 ? ($delta / $previousNumeric) * 100 : null;

    return [
        'delta' => $duration
            ? $formatDurationDelta((int) $delta)
            : ($delta > 0 ? '+' : '') . number_format($delta, 2, ',', '.'),
        'percent' => $percent === null
            ? '[Belum diisi]'
            : ($percent > 0 ? '+' : '') . number_format($percent, 2, ',', '.') . '%',
    ];
};
$identity = $m['identity'];
$stats = $m['stats'];
$compliance = $m['compliance'];
$technical = $m['technical'];
$period = $d($from) . ' s/d ' . $d($to);
$websiteName = $text($identity['institution']);
?>

<div class="kop center">
    <h1>LAPORAN KOMPREHENSIF WEBSITE</h1>
    <div><strong><?= esc(strtoupper($websiteName)) ?></strong></div>
    <div class="muted"><?= esc($text($identity['website'])) ?></div>
</div>

<table>
    <tr><th style="width:34%">Nama Website</th><td><?= esc($websiteName) ?></td></tr>
    <tr><th>Jenis Website</th><td>Portal Informasi Sekolah</td></tr>
    <tr><th>Periode Pelaporan</th><td><?= esc($period) ?></td></tr>
    <tr><th>Disusun Oleh</th><td><?= esc($text($identity['preparer_name'])) ?> — <?= esc($text($identity['preparer_position'])) ?> (NIP <?= esc($text($identity['preparer_nip'])) ?>)</td></tr>
    <tr><th>Ditujukan Kepada</th><td>[Belum diisi]</td></tr>
    <tr><th>Tanggal Laporan</th><td><?= esc($d($printed)) ?></td></tr>
    <tr><th>Sumber Data Statistik</th><td><?= esc($text($identity['data_source'])) ?></td></tr>
    <tr><th>Periode Pembanding</th><td><?= esc($text($identity['comparison_period'])) ?></td></tr>
</table>

<h2>1. Ringkasan Eksekutif <span class="muted">(Executive Summary)</span></h2>
<h3>1.1 Ikhtisar Performa Utama (KPI Utama)</h3>
<table>
    <tr><th>Metrik Utama</th><th class="n">Periode Sebelumnya</th><th class="n">Periode Ini</th><th class="n">Perubahan</th><th>Target</th><th>Status</th></tr>
    <?php
    $kpi = [
        'users' => 'Total Pengunjung (Users)',
        'sessions' => 'Sesi (Sessions)',
        'pageviews' => 'Tayangan Halaman (Pageviews)',
        'engagement_rate' => 'Bounce Rate / Engagement Rate',
        'avg_duration' => 'Rata-rata Durasi Sesi',
    ];
    foreach ($kpi as $key => $label):
        $change = $metric($stats['current'], $stats['previous'], $key, $key === 'avg_duration');
        $current = $key === 'avg_duration'
            ? $text($stats['current'][$key])
            : $number($stats['current'][$key]) . ($key === 'engagement_rate' && is_numeric($stats['current'][$key]) ? '%' : '');
        $previous = $key === 'avg_duration'
            ? $text($stats['previous'][$key])
            : $number($stats['previous'][$key]) . ($key === 'engagement_rate' && is_numeric($stats['previous'][$key]) ? '%' : '');
    ?>
        <tr>
            <td><?= esc($label) ?></td>
            <td class="n"><?= esc($previous) ?></td>
            <td class="n"><?= esc($current) ?></td>
            <td class="n"><?= esc($change['percent']) ?></td>
            <td>[Belum diisi]</td>
            <td>[Belum diisi]</td>
        </tr>
    <?php endforeach; ?>
    <tr><td>Konversi / Transaksi / Leads</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <tr><td>Conversion Rate (CR)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <tr><td>Pendapatan / Nilai Lead (Revenue)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
</table>

<h3>1.2 Sorotan Pencapaian (Highlights)</h3>
<ul>
    <li>Website mencatat <?= esc($number($stats['current']['pageviews'])) ?> tayangan halaman pada periode laporan.</li>
    <li>Konten baru pada periode ini: <?= $n($s['posts_new']) ?> berita/pengumuman dan <?= $n($s['pages_new']) ?> halaman statis.</li>
    <li>Informasi pencapaian kampanye atau fitur baru lainnya: <strong>[Belum diisi]</strong>.</li>
</ul>

<h3>1.3 Kendala Utama &amp; Risiko (Challenges &amp; Risks)</h3>
<?php if ($technical['issues'] !== []): ?>
    <ul>
        <?php foreach ($technical['issues'] as $row): ?>
            <li><?= esc($text($row['issue'] ?? '')) ?><?= ! empty($row['root_cause']) ? ' — akar masalah: ' . esc($row['root_cause']) : '' ?></li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>[Belum diisi]</p>
<?php endif; ?>

<h2>2. Analitik Trafik &amp; Perilaku Pengguna <span class="muted">(Web Analytics)</span></h2>
<h3>2.1 Sumber Trafik (Traffic Channels)</h3>
<table>
    <tr><th>Kanal / Sumber Trafik</th><th class="n">Users</th><th class="n">Sessions</th><th class="n">Pangsa Trafik</th><th class="n">Engagement Rate</th><th class="n">Konversi</th><th>Revenue</th></tr>
    <?php foreach ($stats['traffic'] as $row): ?>
        <tr>
            <td><?= esc($text($row['source'] ?? '')) ?></td>
            <td>[Belum diisi]</td>
            <td class="n"><?= esc($number($row['sessions'] ?? '')) ?></td>
            <td class="n"><?= esc($number($row['percentage'] ?? '')) ?><?= is_numeric($row['percentage'] ?? null) ? '%' : '' ?></td>
            <td>[Belum diisi]</td>
            <td>[Belum diisi]</td>
            <td>[Belum diisi]</td>
        </tr>
    <?php endforeach; ?>
    <?php if ($stats['traffic'] === []): ?><tr><td colspan="7">[Belum diisi]</td></tr><?php endif; ?>
    <?php foreach (['Paid Search', 'Paid Social', 'Email Marketing', 'Lainnya / Unassigned'] as $source): ?>
        <tr><td><?= esc($source) ?></td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <?php endforeach; ?>
</table>

<h3>2.2 Demografi &amp; Perangkat Pengguna</h3>
<ul>
    <li><strong>Lokasi Geografis Teratas:</strong> <?= esc($text($stats['regions'])) ?></li>
    <li><strong>Distribusi Perangkat:</strong> <?= esc($text($stats['devices'])) ?></li>
    <li><strong>Browser &amp; Sistem Operasi Dominan:</strong> <?= esc($text($stats['browsers'])) ?>; sistem operasi: <strong>[Belum diisi]</strong></li>
    <li><strong>Pengguna Baru vs. Pengunjung Kembali:</strong> <?= esc($number($stats['current']['new_users'])) ?> baru vs. <?= esc($number($stats['current']['returning_users'])) ?> kembali.</li>
</ul>

<h3>2.3 Halaman Populer &amp; Alur Pengguna (Top Pages &amp; User Journey)</h3>
<table>
    <tr><th class="n">No</th><th>URL / Judul Halaman</th><th class="n">Pageviews</th><th>Avg. Time</th><th>Bounce / Exit Rate</th></tr>
    <?php $no = 0; foreach ($stats['top_pages'] as $row): ?>
        <tr><td class="n"><?= ++$no ?></td><td><?= esc($text($row['title'])) ?><br><span class="muted"><?= esc($text($row['url'])) ?></span></td><td class="n"><?= esc($number($row['views'])) ?></td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <?php endforeach; ?>
    <?php if ($stats['top_pages'] === []): ?><tr><td colspan="5">[Belum diisi]</td></tr><?php endif; ?>
</table>
<p><strong>Halaman Exit Rate / Drop-off Tertinggi:</strong> [Belum diisi]</p>
<p><strong>Alur Navigasi &amp; Event Penting:</strong> [Belum diisi]</p>

<h2>3. SEO &amp; Visibilitas Mesin Pencari <span class="muted">(Search Engine Optimization)</span></h2>
<h3>3.1 Performa di Mesin Pencari (Google Search Console)</h3>
<table>
    <tr><th>Metrik</th><th>Nilai</th></tr>
    <tr><td>Total Clicks</td><td>[Belum diisi]</td></tr>
    <tr><td>Total Impressions</td><td>[Belum diisi]</td></tr>
    <tr><td>Rata-rata CTR</td><td>[Belum diisi]</td></tr>
    <tr><td>Rata-rata Posisi</td><td>[Belum diisi]</td></tr>
</table>

<h3>3.2 Kata Kunci Utama (Top Keywords)</h3>
<table>
    <tr><th>Kata Kunci</th><th class="n">Clicks</th><th class="n">Impressions</th><th class="n">CTR</th><th class="n">Posisi Rata-rata</th><th class="n">Perubahan Posisi</th></tr>
    <?php for ($i = 1; $i <= 4; $i++): ?>
        <tr><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <?php endfor; ?>
</table>

<h3>3.3 Status Indeksasi &amp; Kesehatan SEO Teknis</h3>
<ul>
    <li><strong>Halaman Terindeks:</strong> [Belum diisi]</li>
    <li><strong>Halaman Tidak Terindeks / Dikecualikan:</strong> [Belum diisi]</li>
    <li><strong>Status Sitemap.xml &amp; Robots.txt:</strong> [Belum diisi]</li>
    <li><strong>Broken links / Redirect chains:</strong> [Belum diisi]</li>
    <li><strong>Title tag &amp; Meta Description:</strong> [Belum diisi]</li>
    <li><strong>Structured Data / Schema Markup:</strong> [Belum diisi]</li>
    <li><strong>Profil Backlink:</strong> [Belum diisi]</li>
</ul>

<h2>4. Performa Teknis &amp; Kecepatan Website <span class="muted">(Technical &amp; Speed Audit)</span></h2>
<h3>4.1 Core Web Vitals</h3>
<table>
    <tr><th>Metrik</th><th>Mobile</th><th>Desktop</th><th>Batas Aman</th><th>Status</th></tr>
    <tr><td>LCP (Largest Contentful Paint)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>&le; 2,5 s</td><td>[Belum diisi]</td></tr>
    <tr><td>INP (Interaction to Next Paint)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>&le; 200 ms</td><td>[Belum diisi]</td></tr>
    <tr><td>CLS (Cumulative Layout Shift)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>&le; 0,1</td><td>[Belum diisi]</td></tr>
    <tr><td>TTFB (Time to First Byte)</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>&le; 800 ms</td><td>[Belum diisi]</td></tr>
</table>

<h3>4.2 Infrastruktur, Uptime, &amp; Bug</h3>
<table>
    <tr><th>Aspek</th><th>Rincian</th></tr>
    <tr><td>Uptime Server</td><td><?= esc($text($technical['uptime'])) ?>%; total downtime <?= esc($text($technical['downtime'])) ?>.</td></tr>
    <tr><td>Penggunaan Sumber Daya Hosting / Server</td><td>CPU: [Belum diisi] | RAM: [Belum diisi] | Storage: [Belum diisi] | Bandwidth: [Belum diisi]</td></tr>
    <tr><td>Error Log &amp; Bug Kritis</td><td>[Belum diisi]</td></tr>
    <tr><td>Error Log &amp; Bug Menengah/Minor</td><td>[Belum diisi]</td></tr>
</table>

<h2>5. Keamanan, Privasi, &amp; Kepatuhan <span class="muted">(Security &amp; Compliance)</span></h2>
<table>
    <tr><th>Aspek</th><th>Rincian</th></tr>
    <tr><td>Sertifikat SSL / HTTPS</td><td><?= esc($d($technical['ssl_expiry'])) ?></td></tr>
    <tr><td>Pemindaian Malware &amp; Blacklist</td><td>[Belum diisi]</td></tr>
    <tr><td>Pembaruan Sistem</td><td>CMS/aplikasi <?= esc($text($technical['cms_version'])) ?>; PHP <?= esc($text($technical['php_version'])) ?>; database <?= esc($text($technical['database_version'])) ?>. Evaluasi pembaruan: [Belum diisi]</td></tr>
    <tr><td>Backup Data</td><td>Jadwal <?= esc($text($technical['backup_schedule'])) ?>; lokasi <?= esc($text($technical['backup_location'])) ?>; uji pemulihan <?= esc($text($technical['backup_test'])) ?>.</td></tr>
    <tr><td>Hak Akses Administrator</td><td><?= esc($text($technical['access_review'])) ?></td></tr>
    <tr><td>Insiden Keamanan</td><td><?= esc($text($technical['security_incidents'])) ?></td></tr>
    <tr><td>Kepatuhan Privasi &amp; Cookie Consent</td><td>[Belum diisi]</td></tr>
</table>

<h2>6. Performa Bisnis, Konten, &amp; Konversi <span class="muted">(Business &amp; Conversion)</span></h2>
<h3>6.1 Funnel Konversi</h3>
<table>
    <tr><th>Tahap</th><th>Jumlah Pengguna</th><th>Persentase dari Tahap Sebelumnya</th></tr>
    <tr><td>Kunjungan ke Halaman Target / Produk</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <tr><td>Interaksi Awal (Klik CTA / Buka Form)</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <tr><td>Proses Lanjutan (Pengisian Data)</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <tr><td>Konversi Selesai (Submit Lead / Registrasi)</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
</table>

<h3>6.2 Performa Konten &amp; Produk/Layanan Unggulan</h3>
<table>
    <tr><th>Jenis Konten</th><th class="n">Baru</th><th class="n">Diperbarui</th><th>Keterangan</th></tr>
    <tr><td>Berita / Pengumuman</td><td class="n"><?= $n($s['posts_new']) ?></td><td class="n"><?= $n($s['posts_updated']) ?></td><td>Data dari CMS.</td></tr>
    <tr><td>Halaman Statis</td><td class="n"><?= $n($s['pages_new']) ?></td><td class="n"><?= $n($s['pages_updated']) ?></td><td>Data dari CMS.</td></tr>
    <tr><td>Dokumen Publik / Berkas Media</td><td class="n"><?= $n($s['media_new']) ?></td><td class="n">[Belum diisi]</td><td>Riwayat pembaruan dokumen belum tersedia.</td></tr>
</table>
<p><strong>Produk / Layanan / Artikel Terbaik:</strong> [Belum diisi]</p>
<p><strong>Catatan Kampanye / Promosi:</strong> [Belum diisi]</p>

<h2>7. Kesimpulan &amp; Rencana Tindak Lanjut <span class="muted">(Action Plan)</span></h2>
<p>Laporan ini menyajikan hasil pengamatan atas kinerja website pada periode yang ditentukan. Data yang belum tersedia harus dilengkapi dari sumber resmi sebelum digunakan sebagai bukti kepatuhan atau evaluasi kinerja.</p>
<table>
    <tr><th>Prioritas</th><th>Item Tindakan</th><th>Detail / Langkah Perbaikan</th><th>PIC</th><th>Tenggat Waktu</th><th>Target Dampak</th></tr>
    <?php if ($technical['issues'] !== []): ?>
        <?php foreach ($technical['issues'] as $row): ?>
            <tr><td>[Belum diisi]</td><td><?= esc($text($row['issue'] ?? '')) ?></td><td><?= esc($text($row['action'] ?? '')) ?></td><td><?= esc($text($row['owner'] ?? '')) ?></td><td><?= esc($d($row['target'] ?? '')) ?></td><td>[Belum diisi]</td></tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td><td>[Belum diisi]</td></tr>
    <?php endif; ?>
</table>

<h2>8. Lampiran <span class="muted">(Appendices)</span></h2>
<ul>
    <li>Tangkapan layar dashboard analytics &amp; Search Console: [Belum diisi]</li>
    <li>Hasil pengujian kecepatan (PageSpeed Insights / GTmetrix): [Belum diisi]</li>
    <li>Daftar URL bermasalah / log teknis: [Belum diisi]</li>
    <li>Daftar lampiran yang dicatat: <?= esc($text($technical['attachments'])) ?></li>
</ul>

<h2>Lembar Pengesahan</h2>
<table class="ttd">
    <tr>
        <td>Dibuat oleh,<br><?= esc($text($identity['preparer_position'])) ?><br><br><br><br><strong><?= esc($text($identity['preparer_name'])) ?></strong><br>NIP <?= esc($text($identity['preparer_nip'])) ?></td>
        <td>Disahkan oleh,<br><?= esc($text($identity['approver_position'])) ?><br><br><br><br><strong><?= esc($text($identity['approver_name'])) ?></strong><br>NIP <?= esc($text($identity['approver_nip'])) ?></td>
    </tr>
</table>
