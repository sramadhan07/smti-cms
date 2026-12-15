<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php
$metricDelta = static function (int $current, int $previous): string {
    if ($previous === 0) {
        return $current > 0 ? '+100%' : '0%';
    }

    $value = (($current - $previous) / $previous) * 100;

    return ($value > 0 ? '+' : '') . number_format($value, 1, ',', '.') . '%';
};
$number = static fn (int $value): string => number_format($value, 0, ',', '.');
$current = $analytics['current'];
$previous = $analytics['previous'];
?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">SEO &amp; Analitik</h5>
        <p class="text-muted small mb-0">Pantau trafik organik, kesehatan SEO, dan pengaturan pencarian website.</p>
    </div>
    <a href="<?= esc($audit['sitemap']) ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-diagram-3"></i> Buka Sitemap</a>
</div>

<form method="get" action="<?= base_url('admin/seo-analitik') ?>" class="card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-sm-4 col-md-3">
            <label for="seoFrom" class="form-label">Periode awal</label>
            <input id="seoFrom" type="date" name="dari" value="<?= esc($from) ?>" class="form-control" required>
        </div>
        <div class="col-sm-4 col-md-3">
            <label for="seoTo" class="form-label">Periode akhir</label>
            <input id="seoTo" type="date" name="sampai" value="<?= esc($to) ?>" class="form-control" required>
        </div>
        <div class="col-sm-4">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan Filter</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-4">
    <?php foreach (
        [
            ['Pengunjung', $current['users'], $previous['users'], 'people', 'c-blue'],
            ['Sesi', $current['sessions'], $previous['sessions'], 'activity', 'c-ye'],
            ['Tayangan Halaman', $current['pageviews'], $previous['pageviews'], 'eye', 'c-or'],
            ['Pengunjung Baru', $current['new_users'], 0, 'person-plus', 'c-gr'],
        ] as $card
    ): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat h-100">
                <i class="bi bi-<?= esc($card[3]) ?> <?= esc($card[4]) ?>"></i>
                <div class="num"><?= $number($card[1]) ?></div>
                <div class="lbl"><?= esc($card[0]) ?></div>
                <?php if ($card[0] !== 'Pengunjung Baru'): ?>
                    <span class="bdg <?= $card[1] >= $card[2] ? 'up' : 'dn' ?>"><?= esc($metricDelta($card[1], $card[2])) ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (! $analytics['available']): ?>
    <div class="alert alert-info"><i class="bi bi-info-circle me-1"></i>Belum ada data analitik. Data akan muncul setelah pengunjung membuka halaman website publik.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3">Trafik Website</h6>
            <div style="height:280px"><canvas id="seoTrafficChart"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-3">Sumber Trafik</h6>
            <div style="height:220px"><canvas id="seoSourceChart"></canvas></div>
            <div id="seoSourceLegend" class="mt-3"></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Halaman Terpopuler</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Halaman</th><th class="text-end">Tayangan</th><th class="text-end">Pengunjung</th></tr></thead>
                        <tbody>
                        <?php if ($analytics['top_pages'] === []): ?><tr><td colspan="3" class="text-center text-muted py-4">Belum ada data.</td></tr><?php endif; ?>
                        <?php foreach ($analytics['top_pages'] as $row): ?>
                            <tr><td class="text-break"><a href="<?= esc(base_url(ltrim($row['path'], '/'))) ?>" target="_blank"><?= esc($row['path']) ?></a></td><td class="text-end"><?= $number((int) $row['pageviews']) ?></td><td class="text-end"><?= $number((int) $row['users']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Perangkat &amp; Browser</h6>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="small text-muted">Perangkat</span>
                        <ul class="list-group list-group-flush mt-2">
                            <?php foreach ($analytics['devices'] as $row): ?><li class="list-group-item d-flex justify-content-between px-0"><span><?= esc($row['label']) ?></span><b><?= $number((int) $row['total']) ?></b></li><?php endforeach; ?>
                            <?php if ($analytics['devices'] === []): ?><li class="list-group-item px-0 text-muted">Belum ada data.</li><?php endif; ?>
                        </ul>
                    </div>
                    <div class="col-sm-6">
                        <span class="small text-muted">Browser</span>
                        <ul class="list-group list-group-flush mt-2">
                            <?php foreach ($analytics['browsers'] as $row): ?><li class="list-group-item d-flex justify-content-between px-0"><span><?= esc($row['label']) ?></span><b><?= $number((int) $row['total']) ?></b></li><?php endforeach; ?>
                            <?php if ($analytics['browsers'] === []): ?><li class="list-group-item px-0 text-muted">Belum ada data.</li><?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div><h6 class="fw-bold mb-1">Audit Metadata SEO</h6><p class="small text-muted mb-0"><?= $number($audit['published']) ?> konten terbit diperiksa.</p></div>
                    <span class="badge text-bg-<?= $audit['issues'] === 0 ? 'success' : 'warning' ?>"><?= $number($audit['issues']) ?> item perlu diperbaiki</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Konten</th><th>Masalah</th></tr></thead>
                        <tbody>
                        <?php if ($audit['items'] === []): ?><tr><td colspan="2" class="text-center text-success py-4"><i class="bi bi-check-circle me-1"></i>Metadata SEO semua konten sudah lengkap.</td></tr><?php endif; ?>
                        <?php foreach (array_slice($audit['items'], 0, 12) as $item): ?>
                            <tr>
                                <td><a href="<?= esc($item['url']) ?>" target="_blank"><?= esc($item['title']) ?></a><br><small class="text-muted"><?= esc($item['type']) ?></small></td>
                                <td><?php foreach ($item['issues'] as $issue): ?><span class="badge text-bg-warning-subtle text-warning-emphasis me-1 mb-1"><?= esc($issue) ?></span><?php endforeach; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Status SEO Teknis</h6>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0" href="<?= esc($audit['sitemap']) ?>" target="_blank"><span><i class="bi bi-check-circle text-success me-2"></i>Sitemap XML</span><span class="badge text-bg-success">Aktif</span></a>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-0" href="<?= esc($audit['robots']) ?>" target="_blank"><span><i class="bi bi-check-circle text-success me-2"></i>Robots.txt</span><span class="badge text-bg-success">Aktif</span></a>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><i class="bi bi-check-circle text-success me-2"></i>Canonical &amp; Open Graph</span><span class="badge text-bg-success">Aktif</span></div>
                    <div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><i class="bi bi-check-circle text-success me-2"></i>Schema Organisasi</span><span class="badge text-bg-<?= $settings['seo_schema_enabled'] === '1' ? 'success' : 'secondary' ?>"><?= $settings['seo_schema_enabled'] === '1' ? 'Aktif' : 'Nonaktif' ?></span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div><h6 class="fw-bold mb-1">Pengaturan SEO Global</h6><p class="small text-muted mb-0">Digunakan sebagai nilai bawaan seluruh halaman website.</p></div>
        </div>
        <form method="post" action="<?= base_url('admin/seo-analitik') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="seoSiteTitle" class="form-label">Judul situs</label>
                    <input id="seoSiteTitle" name="seo_site_title" maxlength="70" class="form-control" value="<?= esc(old('seo_site_title', $settings['seo_site_title'])) ?>">
                </div>
                <div class="col-md-6">
                    <label for="seoKeywords" class="form-label">Kata kunci situs</label>
                    <input id="seoKeywords" name="seo_keywords" maxlength="255" class="form-control" value="<?= esc(old('seo_keywords', $settings['seo_keywords'])) ?>">
                </div>
                <div class="col-12">
                    <label for="seoSiteDescription" class="form-label">Deskripsi situs</label>
                    <textarea id="seoSiteDescription" name="seo_site_description" maxlength="170" rows="3" class="form-control"><?= esc(old('seo_site_description', $settings['seo_site_description'])) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label for="seoGoogleVerification" class="form-label">Google Search Console verification</label>
                    <input id="seoGoogleVerification" name="seo_google_verification" maxlength="255" class="form-control" value="<?= esc(old('seo_google_verification', $settings['seo_google_verification'])) ?>" placeholder="Kode meta verification">
                </div>
                <div class="col-md-6">
                    <label for="seoBingVerification" class="form-label">Bing Webmaster verification</label>
                    <input id="seoBingVerification" name="seo_bing_verification" maxlength="255" class="form-control" value="<?= esc(old('seo_bing_verification', $settings['seo_bing_verification'])) ?>" placeholder="Kode meta verification">
                </div>
                <div class="col-md-6">
                    <label for="seoOgImage" class="form-label">Gambar Open Graph default</label>
                    <input id="seoOgImage" name="seo_og_image" type="url" maxlength="500" class="form-control" value="<?= esc(old('seo_og_image', $settings['seo_og_image'])) ?>" placeholder="https://.../og-image.jpg">
                </div>
                <div class="col-md-3">
                    <label for="seoRobots" class="form-label">Direktif robots</label>
                    <select id="seoRobots" name="seo_robots" class="form-select">
                        <?php foreach (['index,follow' => 'Index & Follow', 'noindex,follow' => 'Noindex & Follow', 'index,nofollow' => 'Index & Nofollow', 'noindex,nofollow' => 'Noindex & Nofollow'] as $value => $label): ?>
                            <option value="<?= esc($value) ?>" <?= old('seo_robots', $settings['seo_robots']) === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label d-block">Schema Organisasi</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="seo_schema_enabled" value="1" id="seoSchemaEnabled" <?= old('seo_schema_enabled', $settings['seo_schema_enabled']) === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="seoSchemaEnabled">Aktifkan JSON-LD</label>
                    </div>
                </div>
            </div>
            <?php if (can('seo.edit')): ?><button class="btn btn-primary mt-4"><i class="bi bi-save"></i> Simpan Pengaturan SEO</button><?php endif; ?>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var data = <?= json_encode($analytics, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    Chart.defaults.color = '#8a94b0';
    Chart.defaults.font.family = 'Roboto, sans-serif';
    new Chart(document.getElementById('seoTrafficChart'), {
        type: 'line',
        data: {
            labels: data.daily.map(function (row) { return row.day; }),
            datasets: [
                { label: 'Tayangan', data: data.daily.map(function (row) { return row.pageviews; }), borderColor: '#3355d4', backgroundColor: 'rgba(51,85,212,.08)', fill: true, tension: .35 },
                { label: 'Pengunjung', data: data.daily.map(function (row) { return row.users; }), borderColor: '#e8832a', tension: .35 }
            ]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    var colors = ['#3355d4', '#e8832a', '#24a36f', '#8a55d4', '#d84f68', '#7d899d'];
    var sources = data.sources;
    var sourceCanvas = document.getElementById('seoSourceChart');
    if (sources.length === 0) {
        sourceCanvas.parentNode.innerHTML = '<div class="h-100 d-flex align-items-center justify-content-center text-muted">Belum ada data</div>';
        return;
    }
    new Chart(sourceCanvas, {
        type: 'doughnut',
        data: { labels: sources.map(function (row) { return row.label; }), datasets: [{ data: sources.map(function (row) { return row.total; }), backgroundColor: colors, borderWidth: 0 }] },
        options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } }
    });
    document.getElementById('seoSourceLegend').innerHTML = sources.map(function (row, index) {
        return '<div class="d-flex justify-content-between small mb-1"><span><i style="display:inline-block;width:.75rem;height:.75rem;border-radius:50%;background:' + colors[index % colors.length] + ';margin-right:.4rem"></i>' + row.label + '</span><b>' + row.total + '</b></div>';
    }).join('');
})();
</script>
<?= $this->endSection() ?>
