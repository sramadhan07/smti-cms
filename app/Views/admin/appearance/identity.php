<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<div class="card shadow-sm border-0" style="max-width:760px">
    <div class="card-body p-4">
        <p class="text-muted">Pengaturan ini digunakan pada logo, footer, dan warna utama website.</p>
        <form action="<?= base_url('admin/appearance/identity') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="schoolName" class="form-label">Nama sekolah pada logo</label>
                    <input id="schoolName" name="school_name" class="form-control" maxlength="100" value="<?= esc(old('school_name', $identity['school_name'])) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="locationName" class="form-label">Lokasi / subjudul</label>
                    <input id="locationName" name="location_name" class="form-control" maxlength="80" value="<?= esc(old('location_name', $identity['location_name'])) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="logoMark" class="form-label">Teks logo</label>
                    <input id="logoMark" name="logo_mark" class="form-control" maxlength="12" value="<?= esc(old('logo_mark', $identity['logo_mark'])) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="logoUrl" class="form-label">Logo utama <span class="text-muted">(opsional)</span></label>
                    <input id="logoUrl" name="logo_image_url" class="form-control" maxlength="500" placeholder="/uploads/media/logo.webp" value="<?= esc(old('logo_image_url', $identity['logo_image_url'])) ?>">
                    <div class="form-text">Kosongkan untuk memakai logo bawaan sekolah.</div>
                    <a href="<?= base_url('admin/media') ?>" target="_blank" rel="noopener noreferrer" class="small">Buka Media Library</a>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="logoSecondaryUrl" class="form-label">Logo kedua <span class="text-muted">(opsional)</span></label>
                    <input id="logoSecondaryUrl" name="logo_secondary_image_url" class="form-control" maxlength="500" placeholder="/uploads/media/logo-kemenperin.png" value="<?= esc(old('logo_secondary_image_url', $identity['logo_secondary_image_url'])) ?>">
                    <div class="form-text">Ditampilkan berdampingan dengan logo utama; kosongkan untuk logo bawaan Kemenperin.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="primaryColor" class="form-label">Warna utama</label>
                    <input id="primaryColor" name="primary_color" type="color" class="form-control form-control-color" value="<?= esc(old('primary_color', $identity['primary_color'])) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="accentColor" class="form-label">Warna aksen</label>
                    <input id="accentColor" name="accent_color" type="color" class="form-control form-control-color" value="<?= esc(old('accent_color', $identity['accent_color'])) ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Identitas Visual</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
