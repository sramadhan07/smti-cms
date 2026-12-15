<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php foreach (['error' => 'danger', 'success' => 'success'] as $k => $c): if (session()->getFlashdata($k)): ?>
    <div class="alert alert-<?= $c ?>"><?= esc(session()->getFlashdata($k)) ?></div>
<?php endif; endforeach; ?>

<div class="card shadow-sm border-0" style="max-width:720px">
    <div class="card-body">
        <h5 class="mb-1">Buat Laporan Website</h5>
        <p class="text-muted small">Pilih jenis laporan, periode, dan format unduhan.</p>

        <form method="get" action="<?= base_url('admin/laporan/unduh') ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold">Jenis Laporan</label>
                <?php $i = 0; foreach ($types as $key => $label): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="jenis" id="j<?= $key ?>" value="<?= $key ?>" <?= $i++ === 0 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="j<?= $key ?>"><?= esc($label) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><label class="form-label fw-semibold">Dari Tanggal</label><input type="date" name="dari" value="<?= esc($from) ?>" class="form-control" required></div>
                <div class="col-sm-6"><label class="form-label fw-semibold">Sampai Tanggal</label><input type="date" name="sampai" value="<?= esc($to) ?>" class="form-control" required></div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Format</label>
                <div class="form-check"><input class="form-check-input" type="radio" name="format" id="fpdf" value="pdf" checked><label class="form-check-label" for="fpdf"><i class="bi bi-file-earmark-pdf text-danger"></i> PDF</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="format" id="fword" value="word"><label class="form-check-label" for="fword"><i class="bi bi-file-earmark-word text-primary"></i> Microsoft Word (.doc)</label></div>
                <?php if (! $pdf): ?>
                    <div class="form-text text-warning">Library PDF belum terpasang di server. PDF akan terbuka sebagai halaman cetak — pilih "Simpan sebagai PDF". Jalankan <code>composer install</code> untuk unduhan PDF langsung.</div>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary"><i class="bi bi-download"></i> Buat &amp; Unduh Laporan</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
