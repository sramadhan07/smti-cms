<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php $isEdit = $slide !== null; ?>
<div class="card shadow-sm border-0" style="max-width:900px">
    <div class="card-body p-4">
        <p class="text-muted small">Semua isian boleh dikosongkan. Bagian yang kosong tidak ditampilkan di beranda.</p>
        <form action="<?= $isEdit ? base_url('admin/appearance/slides/' . (int) $slide['id'] . '/update') : base_url('admin/appearance/slides/store') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="slideBadge">Label kecil</label>
                    <input id="slideBadge" name="badge" class="form-control" maxlength="100" value="<?= esc(old('badge', $slide['badge'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideOrder">Urutan tampil</label>
                    <input id="slideOrder" type="number" min="0" name="sort_order" class="form-control" value="<?= esc(old('sort_order', $slide['sort_order'] ?? '0')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideTitle1">Judul baris pertama</label>
                    <input id="slideTitle1" name="title_line1" class="form-control" maxlength="150" value="<?= esc(old('title_line1', $slide['title_line1'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideTitle2">Judul baris kedua</label>
                    <input id="slideTitle2" name="title_line2" class="form-control" maxlength="150" value="<?= esc(old('title_line2', $slide['title_line2'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="slideDescription">Deskripsi</label>
                    <textarea id="slideDescription" name="description" rows="3" maxlength="2000" class="form-control"><?= esc(old('description', $slide['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="slideImage">URL gambar latar</label>
                    <input id="slideImage" name="image_url" class="form-control" maxlength="500" placeholder="/uploads/media/nama-file.webp atau https://..." value="<?= esc(old('image_url', $slide['image_url'] ?? '')) ?>">
                    <div class="form-text">Pilih gambar dari Media Library dan salin URL-nya. Path lokal yang diterima harus berada di /uploads/media/.</div>
                    <a href="<?= base_url('admin/media') ?>" target="_blank" rel="noopener noreferrer" class="small">Buka Media Library</a>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideButton1Text">Teks tombol utama <span class="text-muted">(opsional)</span></label>
                    <input id="slideButton1Text" name="button1_text" class="form-control" maxlength="80" value="<?= esc(old('button1_text', $slide['button1_text'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideButton1Url">Tautan tombol utama</label>
                    <input id="slideButton1Url" name="button1_url" class="form-control" maxlength="500" placeholder="/program atau https://..." value="<?= esc(old('button1_url', $slide['button1_url'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideButton2Text">Teks tombol kedua <span class="text-muted">(opsional)</span></label>
                    <input id="slideButton2Text" name="button2_text" class="form-control" maxlength="80" value="<?= esc(old('button2_text', $slide['button2_text'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideButton2Url">Tautan tombol kedua</label>
                    <input id="slideButton2Url" name="button2_url" class="form-control" maxlength="500" placeholder="/berita atau https://..." value="<?= esc(old('button2_url', $slide['button2_url'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="slideStatus">Status</label>
                    <?php $status = old('status', $slide['status'] ?? 'draft'); ?>
                    <select id="slideStatus" name="status" class="form-select">
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <?php if (can('appearance.publish')): ?><option value="publish" <?= $status === 'publish' ? 'selected' : '' ?>>Publikasikan</option><?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-primary" type="submit">Simpan Slide</button>
                <a class="btn btn-light" href="<?= base_url('admin/appearance/slides') ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
