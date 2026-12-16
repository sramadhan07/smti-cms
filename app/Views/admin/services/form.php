<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isEdit = $item !== null;
$val = static fn (string $key, string $default = '') => old($key, $item[$key] ?? $default);
?>
<div class="card shadow-sm border-0" style="max-width:760px">
    <div class="card-body p-4">
        <h5 class="sec mb-3"><?= esc($title) ?></h5>
        <form method="post" action="<?= $isEdit ? base_url('admin/services/' . (int) $item['id'] . '/update') : base_url('admin/services/store') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="serviceTitle" class="form-label">Nama layanan</label>
                <input id="serviceTitle" name="title" maxlength="100" class="form-control" value="<?= esc($val('title')) ?>" required>
            </div>
            <div class="mb-3">
                <label for="serviceDescription" class="form-label">Deskripsi singkat</label>
                <textarea id="serviceDescription" name="description" maxlength="255" rows="3" class="form-control" required><?= esc($val('description')) ?></textarea>
            </div>
            <div class="mb-3">
                <label for="serviceUrl" class="form-label">Tautan layanan</label>
                <input id="serviceUrl" name="url" type="url" maxlength="500" class="form-control" value="<?= esc($val('url')) ?>" placeholder="https://" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="serviceIcon" class="form-label">Ikon atau gambar</label>
                    <input id="serviceIcon" name="icon" maxlength="500" class="form-control" value="<?= esc($val('icon', 'bi-grid')) ?>" placeholder="bi-person-check atau assets/images/logo.svg" required>
                    <div class="form-text">Gunakan kelas Bootstrap Icons, URL PNG/SVG, atau path gambar dalam folder <code>public/assets</code>.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="serviceColor" class="form-label">Warna kartu</label>
                    <div class="d-flex gap-2">
                        <input id="serviceColorPicker" type="color" class="form-control form-control-color" value="<?= esc($val('color', '#0066B2')) ?>">
                        <input id="serviceColor" name="color" maxlength="7" class="form-control" value="<?= esc($val('color', '#0066B2')) ?>" required>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="serviceOrder" class="form-label">Nomor urut</label>
                    <input id="serviceOrder" name="sort_order" type="number" min="0" class="form-control" value="<?= esc($val('sort_order', '0')) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="serviceStatus" class="form-label">Status</label>
                    <select id="serviceStatus" name="status" class="form-select">
                        <option value="draft" <?= $val('status', 'publish') === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <?php if (can('services.publish')): ?><option value="publish" <?= $val('status', 'publish') === 'publish' ? 'selected' : '' ?>>Publikasikan</option><?php endif; ?>
                    </select>
                </div>
            </div>
            <button class="btn btn-primary">Simpan Layanan</button>
            <a href="<?= base_url('admin/services') ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
<script>
document.getElementById('serviceColorPicker').addEventListener('input', function () {
    document.getElementById('serviceColor').value = this.value.toUpperCase();
});
</script>
<?= $this->endSection() ?>
