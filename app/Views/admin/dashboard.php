<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php $sl = ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'suspended' => 'Ditangguhkan']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="sec">Ringkasan</h5>
    <a href="<?= base_url('admin') ?>" class="text-decoration-none"><i class="bi bi-arrow-repeat"></i> Muat Ulang</a>
</div>

<div class="row g-3 mb-4 fade-in">
    <?php foreach ($stats as $s): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat">
                <?php if ($s['d'] !== null): ?>
                    <span class="bdg <?= $s['d'] >= 0 ? 'up' : 'dn' ?>"><?= abs($s['d']) ?>% <i class="bi bi-chevron-<?= $s['d'] >= 0 ? 'up' : 'down' ?>"></i></span>
                <?php endif; ?>
                <i class="bi bi-<?= $s['icon'] ?> <?= $s['cls'] ?>"></i>
                <div class="num" data-n="<?= (int) $s['num'] ?>">0</div>
                <div class="lbl"><?= esc($s['lbl']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (can('settings.view')): ?>
<div class="card mb-4 border-0 shadow-sm">
    <div class="card-body d-flex flex-column flex-lg-row align-items-lg-center gap-3">
        <div class="d-flex align-items-center gap-3 flex-grow-1">
            <span class="rounded-3 bg-primary-subtle text-primary p-3"><i class="bi bi-file-earmark-bar-graph fs-3"></i></span>
            <div>
                <h5 class="mb-1">Laporan Komprehensif Website</h5>
                <p class="text-muted small mb-0">Buat laporan lengkap berdasarkan data CMS dan statistik website, lalu cetak ke Microsoft Word atau PDF.</p>
            </div>
        </div>
        <form method="post" action="<?= base_url('admin/laporan/cetak') ?>" class="d-flex flex-column flex-sm-row align-items-sm-end gap-2">
            <?= csrf_field() ?>
            <div>
                <label class="form-label small mb-1" for="reportFrom">Dari</label>
                <input class="form-control" id="reportFrom" type="date" name="dari" value="<?= esc($reportPeriod['from']) ?>" required>
            </div>
            <div>
                <label class="form-label small mb-1" for="reportTo">Sampai</label>
                <input class="form-control" id="reportTo" type="date" name="sampai" value="<?= esc($reportPeriod['to']) ?>" required>
            </div>
            <div>
                <label class="form-label small mb-1" for="reportFormat">Format</label>
                <select class="form-select" id="reportFormat" name="format" required>
                    <option value="pdf">PDF</option>
                    <option value="word">Microsoft Word (.doc)</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-printer"></i> Cetak Laporan</button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-xl-6">
        <h5 class="sec mb-3">Laporan Aktivitas</h5>
        <div class="card p-3" style="height:360px">
            <div class="d-flex gap-4 mb-2">
                <div><span class="fs-5 fw-bold" style="color:var(--blue)"><?= (int) $chart['total'] ?></span><br><small class="text-muted">14 hari ini</small></div>
                <div><span class="fs-5 fw-bold text-muted"><?= (int) $chart['prevTotal'] ?></span><br><small class="text-muted">14 hari sebelumnya</small></div>
            </div>
            <div style="position:relative;flex:1;min-height:0"><canvas id="cLine"></canvas></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <h5 class="sec mb-3">Status Akun</h5>
        <div class="card p-3" style="height:360px">
            <div style="position:relative;height:230px"><canvas id="cPie"></canvas></div>
            <div id="legPie" class="mt-3"></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <h5 class="sec mb-3">Aktivitas per Modul</h5>
        <div class="card p-3" style="height:360px">
            <div style="position:relative;height:230px"><canvas id="cDon"></canvas></div>
            <div id="legDon" class="mt-3"></div>
        </div>
    </div>
</div>

<?php if (can('posts.create')): ?>
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <h5 class="sec mb-3">Quick Draft</h5>
        <div class="card p-3">
            <form action="<?= base_url('admin/posts/quick-draft') ?>" method="post">
                <?= csrf_field() ?>
                <input type="text" name="title" class="form-control mb-2" placeholder="Judul" maxlength="200" required>
                <textarea name="content" rows="3" class="form-control mb-2" placeholder="Apa yang ada di pikiran Anda?"></textarea>
                <button class="btn btn-primary btn-sm"><i class="bi bi-lightning-charge"></i> Simpan Draf</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <h5 class="sec mb-3">Pintasan</h5>
        <div class="card p-3 d-flex flex-row flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= base_url('admin/posts/create') ?>"><i class="bi bi-newspaper"></i> Tulis Berita</a>
            <?php if (can('pages.create')): ?><a class="btn btn-outline-primary" href="<?= base_url('admin/pages/create') ?>"><i class="bi bi-file-earmark-plus"></i> Tambah Halaman</a><?php endif; ?>
            <a class="btn btn-outline-primary" href="<?= base_url('admin/categories') ?>"><i class="bi bi-tags"></i> Kategori</a>
            <a class="btn btn-outline-primary" href="<?= base_url() ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> Lihat Website</a>
        </div>
    </div>
</div>
<?php endif; ?>

<h5 class="sec mb-3">Aktivitas Terbaru</h5>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php if (! $recent): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr><?php endif; ?>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td class="text-muted"><?= esc($r['created_at']) ?></td>
                    <td><?= esc($r['name'] ?? '-') ?></td>
                    <td><span class="badge text-bg-primary"><?= esc($r['action']) ?></span></td>
                    <td><?= esc($r['description']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    var D = <?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        SL = <?= json_encode($sl) ?>,
        col = ['#3355d4', '#e8832a', '#e8b92a', '#8cb800', '#c62828'],
        grid = 'rgba(123,134,163,.2)';
    Chart.defaults.color = '#8a94b0';
    Chart.defaults.font.family = 'Roboto, sans-serif';

    // Hitung naik
    document.querySelectorAll('[data-n]').forEach(function (el) {
        var end = +el.dataset.n, t0 = performance.now();
        (function f(t) { var k = Math.min((t - t0) / 1200, 1);
            el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('id-ID');
            if (k < 1) requestAnimationFrame(f); })(t0);
    });

    new Chart(document.getElementById('cLine'), {
        type: 'line',
        data: { labels: D.labels, datasets: [
            { label: '14 hari ini', data: D.cur, borderColor: '#3355d4', tension: .4, borderWidth: 2.5, pointRadius: 0, fill: true, backgroundColor: 'rgba(51,85,212,.08)' },
            { label: 'Sebelumnya', data: D.prev, borderColor: '#9aa4bf', borderDash: [3, 4], tension: .4, borderWidth: 1.5, pointRadius: 0 }
        ] },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: grid, borderDash: [3, 4] } }, x: { grid: { display: false } } } }
    });

    function ring(id, legId, labels, data, cutout) {
        var tot = data.reduce(function (a, b) { return a + b; }, 0), box = document.getElementById(id).parentNode;
        if (!tot) { box.innerHTML = '<div class="h-100 d-flex align-items-center justify-content-center text-muted">Belum ada data</div>'; return; }
        new Chart(document.getElementById(id), { type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: col, borderColor: 'transparent', borderWidth: 0 }] },
            options: { cutout: cutout, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
        document.getElementById(legId).innerHTML = labels.map(function (l, i) {
            return '<div class="leg"><span><i style="background:' + col[i] + '"></i>' + l + '</span><b>' + Math.round(data[i] / tot * 100) + '%</b></div>';
        }).join('');
    }
    ring('cPie', 'legPie', D.status.map(function (x) { return SL[x.s] || x.s; }), D.status.map(function (x) { return +x.c; }), '0%');
    ring('cDon', 'legDon', D.mods.map(function (x) { return x.m; }), D.mods.map(function (x) { return +x.c; }), '78%');
})();
</script>
<?= $this->endSection() ?>
