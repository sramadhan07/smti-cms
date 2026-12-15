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
    $percent = $previousNumeric != 0.0
        ? ($delta / $previousNumeric) * 100
        : null;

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
?>

<div class="kop center">
    <h1>LAPORAN PENGELOLAAN DAN STATISTIK WEBSITE</h1>
    <div><strong><?= esc(strtoupper($text($identity['institution']))) ?></strong></div>
    <div class="muted"><?= esc($text($identity['website'])) ?></div>
</div>

<p class="center">Periode laporan: <strong><?= esc($period) ?></strong><br>
Periode pembanding: <strong><?= esc($text($identity['comparison_period'])) ?></strong></p>

<h2>IDENTITAS LAPORAN</h2>
<table>
    <tr><th style="width:34%">Uraian</th><th>Keterangan</th></tr>
    <tr><td>Nama instansi/unit kerja</td><td><?= esc($text($identity['institution'])) ?></td></tr>
    <tr><td>Alamat website</td><td><?= esc($text($identity['website'])) ?></td></tr>
    <tr><td>Periode laporan</td><td><?= esc($period) ?></td></tr>
    <tr><td>Periode pembanding</td><td><?= esc($text($identity['comparison_period'])) ?></td></tr>
    <tr><td>Sumber data statistik</td><td><?= esc($text($identity['data_source'])) ?></td></tr>
    <tr><td>Penyusun</td><td><?= esc($text($identity['preparer_name'])) ?>, NIP <?= esc($text($identity['preparer_nip'])) ?>, <?= esc($text($identity['preparer_position'])) ?></td></tr>
    <tr><td>Pimpinan pengesah</td><td><?= esc($text($identity['approver_name'])) ?>, NIP <?= esc($text($identity['approver_nip'])) ?>, <?= esc($text($identity['approver_position'])) ?></td></tr>
</table>

<h2>BAB I PENDAHULUAN</h2>
<h3>A. Latar Belakang</h3>
<p>Laporan ini disusun untuk menggambarkan pengelolaan website, statistik kunjungan, keterbukaan informasi publik, pemeliharaan teknis, dan keamanan informasi pada instansi pemerintah. Penyusunan dilakukan sebagai bentuk akuntabilitas dan pengendalian pengelolaan layanan informasi berbasis website.</p>

<h3>B. Tujuan</h3>
<p>Laporan bertujuan untuk mengevaluasi kinerja website, membandingkan statistik periode berjalan dengan periode pembanding, menilai kepatuhan terhadap ketentuan yang berlaku, mencatat pemeliharaan teknis dan keamanan, serta menetapkan tindak lanjut atas kendala yang ditemukan.</p>

<h3>C. Dasar Hukum</h3>
<ol>
    <li>Undang-Undang Nomor 14 Tahun 2008 tentang Keterbukaan Informasi Publik.</li>
    <li>Peraturan Presiden Nomor 95 Tahun 2018 tentang Sistem Pemerintahan Berbasis Elektronik.</li>
    <li>Peraturan Menteri Komunikasi dan Digital Nomor 5 Tahun 2025 tentang Domain Pemerintah dan Penyelenggara Sistem Elektronik Lingkup Publik.</li>
</ol>

<h3>D. Ringkasan Eksekutif</h3>
<p>Ringkasan ini disusun berdasarkan data yang tercatat pada periode laporan dan data pembanding yang disampaikan dalam laporan ini. Data yang tidak tersedia ditandai sebagai <strong>[Belum diisi]</strong> dan tidak dijadikan dasar simpulan kuantitatif.</p>
<table>
    <tr><th>Aspek</th><th>Status/ringkasan</th></tr>
    <tr><td>Statistik pengunjung</td><td>Sumber data: <?= esc($text($identity['data_source'])) ?>.</td></tr>
    <tr><td>Kepatuhan regulasi</td><td>Domain: <?= esc($text($compliance['domain_status'])) ?>; PSE: <?= esc($text($compliance['pse_status'])) ?>.</td></tr>
    <tr><td>Pemeliharaan teknis</td><td>Uptime <?= esc($text($technical['uptime'])) ?>%; downtime <?= esc($text($technical['downtime'])) ?>.</td></tr>
    <tr><td>Keamanan</td><td>Insiden keamanan: <?= esc($text($technical['security_incidents'])) ?>.</td></tr>
</table>

<h2>BAB II STATISTIK WEBSITE DAN ANALISIS TREN</h2>
<h3>A. Statistik Pengunjung</h3>
<table>
    <tr><th>Indikator</th><th class="n">Periode Ini</th><th class="n">Periode Lalu</th><th class="n">Selisih</th><th class="n">Perubahan</th></tr>
    <?php
    $metricLabels = [
        'users' => 'Total pengunjung (users)',
        'new_users' => 'Pengunjung baru',
        'returning_users' => 'Pengunjung kembali',
        'sessions' => 'Total sesi',
        'pageviews' => 'Tayangan halaman',
        'pages_per_session' => 'Halaman per sesi',
        'avg_duration' => 'Rata-rata durasi kunjungan',
        'engagement_rate' => 'Rasio keterlibatan',
    ];
    foreach ($metricLabels as $key => $label):
        $change = $metric($stats['current'], $stats['previous'], $key, $key === 'avg_duration');
        $currentDisplay = $key === 'avg_duration'
            ? $text($stats['current'][$key])
            : $number($stats['current'][$key]) . ($key === 'engagement_rate' && is_numeric($stats['current'][$key]) ? '%' : '');
        $previousDisplay = $key === 'avg_duration'
            ? $text($stats['previous'][$key])
            : $number($stats['previous'][$key]) . ($key === 'engagement_rate' && is_numeric($stats['previous'][$key]) ? '%' : '');
    ?>
        <tr>
            <td><?= esc($label) ?></td>
            <td class="n"><?= esc($currentDisplay) ?></td>
            <td class="n"><?= esc($previousDisplay) ?></td>
            <td class="n"><?= esc($change['delta']) ?></td>
            <td class="n"><?= esc($change['percent']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h3>B. Halaman dan Dokumen Terpopuler</h3>
<table>
    <tr><th class="n">No</th><th>Judul</th><th>URL</th><th class="n">Tayangan/Unduhan</th><th>Kategori</th></tr>
    <?php $no = 0; foreach ($stats['top_pages'] as $row): ?>
        <tr><td class="n"><?= ++$no ?></td><td><?= esc($text($row['title'] ?? '')) ?></td><td><?= esc($text($row['url'] ?? '')) ?></td><td class="n"><?= esc($number($row['views'] ?? '')) ?></td><td><?= esc($text($row['category'] ?? '')) ?></td></tr>
    <?php endforeach; ?>
    <?php if ($stats['top_pages'] === []): ?><tr><td colspan="5">[Belum diisi]</td></tr><?php endif; ?>
</table>

<h3>C. Sumber Trafik</h3>
<table>
    <tr><th>Sumber</th><th class="n">Jumlah Sesi</th><th class="n">Persentase</th></tr>
    <?php foreach ($stats['traffic'] as $row): ?>
        <tr><td><?= esc($text($row['source'] ?? '')) ?></td><td class="n"><?= esc($number($row['sessions'] ?? '')) ?></td><td class="n"><?= esc($number($row['percentage'] ?? '')) ?><?= is_numeric($row['percentage'] ?? null) ? '%' : '' ?></td></tr>
    <?php endforeach; ?>
    <?php if ($stats['traffic'] === []): ?><tr><td colspan="3">[Belum diisi]</td></tr><?php endif; ?>
</table>

<h3>D. Perangkat, Peramban, dan Wilayah</h3>
<table>
    <tr><th>Aspek</th><th>Ringkasan</th></tr>
    <tr><td>Perangkat</td><td><?= esc($text($stats['devices'])) ?></td></tr>
    <tr><td>Peramban utama</td><td><?= esc($text($stats['browsers'])) ?></td></tr>
    <tr><td>Wilayah teratas</td><td><?= esc($text($stats['regions'])) ?></td></tr>
</table>

<h3>E. Layanan Publik dan Interaksi</h3>
<table>
    <tr><th>Indikator</th><th>Nilai/status</th></tr>
    <tr><td>Klik layanan</td><td><?= esc($number($stats['service_clicks'])) ?></td></tr>
    <tr><td>Unduhan dokumen</td><td><?= esc($number($stats['document_downloads'])) ?></td></tr>
    <tr><td>Permohonan PPID</td><td><?= esc($text($stats['ppid_requests'])) ?></td></tr>
    <tr><td>Pengaduan</td><td><?= esc($text($stats['complaints'])) ?></td></tr>
</table>

<h3>F. Analisis Tren</h3>
<p>Perbandingan dihitung secara otomatis dari nilai periode ini dan periode pembanding. Selisih merupakan nilai periode ini dikurangi periode pembanding. Persentase perubahan dihitung terhadap nilai periode pembanding; apabila nilai pembanding nol atau belum tersedia, persentase perubahan ditandai <strong>[Belum diisi]</strong>.</p>

<h2>BAB III CHECKLIST KEPATUHAN REGULASI DAN REKAP KONTEN</h2>
<h3>A. Checklist Kepatuhan</h3>
<table>
    <tr><th>No</th><th>Persyaratan</th><th>Status/Bukti</th></tr>
    <tr><td>1</td><td>Domain resmi dan penataan subdomain sesuai PM Komdigi No. 5 Tahun 2025</td><td><?= esc($text($compliance['domain_status'])) ?><br>Bukti: <?= esc($text($compliance['domain_evidence'])) ?></td></tr>
    <tr><td>2</td><td>Pendaftaran PSE Lingkup Publik sesuai PM Komdigi No. 5 Tahun 2025</td><td><?= esc($text($compliance['pse_status'])) ?><br>Nomor tanda daftar: <?= esc($text($compliance['pse_number'])) ?></td></tr>
    <tr><td>3</td><td>Ketersediaan informasi wajib berkala</td><td><?= esc($text($compliance['periodic_info'])) ?></td></tr>
    <tr><td>4</td><td>Ketersediaan informasi serta-merta</td><td><?= esc($text($compliance['immediate_info'])) ?></td></tr>
    <tr><td>5</td><td>Ketersediaan informasi setiap saat</td><td><?= esc($text($compliance['available_info'])) ?></td></tr>
    <tr><td>6</td><td>Tautan PPID</td><td><?= esc($text($compliance['ppid_url'])) ?></td></tr>
</table>

<h3>B. Rekap Konten pada Periode Laporan</h3>
<table>
    <tr><th>Jenis Konten</th><th class="n">Baru</th><th class="n">Diperbarui</th><th>Keterangan</th></tr>
    <tr><td>Berita/pengumuman</td><td class="n"><?= $n($s['posts_new']) ?></td><td class="n"><?= $n($s['posts_updated']) ?></td><td>Data berasal dari CMS pada periode laporan.</td></tr>
    <tr><td>Halaman statis</td><td class="n"><?= $n($s['pages_new']) ?></td><td class="n"><?= $n($s['pages_updated']) ?></td><td>Data berasal dari CMS pada periode laporan.</td></tr>
    <tr><td>Dokumen publik/berkas media</td><td class="n"><?= $n($s['media_new']) ?></td><td class="n">[Belum diisi]</td><td>Riwayat pembaruan dokumen belum tersedia pada skema CMS saat ini.</td></tr>
</table>

<h2>BAB IV PEMELIHARAAN TEKNIS DAN KEAMANAN</h2>
<table>
    <tr><th>Aspek</th><th>Rincian</th></tr>
    <tr><td>Uptime</td><td><?= esc($text($technical['uptime'])) ?>%</td></tr>
    <tr><td>Total downtime</td><td><?= esc($text($technical['downtime'])) ?></td></tr>
    <tr><td>Jadwal backup</td><td><?= esc($text($technical['backup_schedule'])) ?></td></tr>
    <tr><td>Lokasi penyimpanan backup</td><td><?= esc($text($technical['backup_location'])) ?></td></tr>
    <tr><td>Hasil uji pemulihan backup</td><td><?= esc($text($technical['backup_test'])) ?></td></tr>
    <tr><td>Versi CMS/aplikasi</td><td><?= esc($text($technical['cms_version'])) ?></td></tr>
    <tr><td>Versi PHP</td><td><?= esc($text($technical['php_version'])) ?></td></tr>
    <tr><td>Versi database</td><td><?= esc($text($technical['database_version'])) ?></td></tr>
    <tr><td>Masa berlaku SSL/HTTPS</td><td><?= esc($d($technical['ssl_expiry'])) ?></td></tr>
    <tr><td>Evaluasi hak akses admin</td><td><?= esc($text($technical['access_review'])) ?></td></tr>
    <tr><td>Jumlah insiden keamanan</td><td><?= esc($text($technical['security_incidents'])) ?></td></tr>
</table>

<h2>BAB V KENDALA, TINDAK LANJUT, DAN PENUTUP</h2>
<h3>A. Kendala dan Tindak Lanjut</h3>
<table>
    <tr><th>No</th><th>Kendala</th><th>Akar Masalah</th><th>Rencana Perbaikan</th><th>Penanggung Jawab</th><th>Target Selesai</th></tr>
    <?php $no = 0; foreach ($technical['issues'] as $row): ?>
        <tr>
            <td><?= ++$no ?></td>
            <td><?= esc($text($row['issue'] ?? '')) ?></td>
            <td><?= esc($text($row['root_cause'] ?? '')) ?></td>
            <td><?= esc($text($row['action'] ?? '')) ?></td>
            <td><?= esc($text($row['owner'] ?? '')) ?></td>
            <td><?= esc($d($row['target'] ?? '')) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($technical['issues'] === []): ?><tr><td colspan="6">[Belum diisi]</td></tr><?php endif; ?>
</table>

<h3>B. Penutup</h3>
<p>Laporan ini merupakan bahan evaluasi pengelolaan website dan keterbukaan informasi publik pada periode yang tercantum. Tindak lanjut wajib dilakukan sesuai rencana perbaikan, penanggung jawab, dan target penyelesaian yang telah ditetapkan. Data yang belum tersedia harus dilengkapi sebelum laporan digunakan sebagai bukti kepatuhan.</p>

<h3>C. Lembar Pengesahan</h3>
<table class="ttd">
    <tr>
        <td>Dibuat oleh,<br><?= esc($text($identity['preparer_position'])) ?><br><br><br><br><strong><?= esc($text($identity['preparer_name'])) ?></strong><br>NIP <?= esc($text($identity['preparer_nip'])) ?></td>
        <td>Disahkan oleh,<br><?= esc($text($identity['approver_position'])) ?><br><br><br><br><strong><?= esc($text($identity['approver_name'])) ?></strong><br>NIP <?= esc($text($identity['approver_nip'])) ?></td>
    </tr>
</table>

<h2>DAFTAR LAMPIRAN</h2>
<p><?= esc($text($technical['attachments'])) ?></p>
