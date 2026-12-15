<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php $isEdit = $item !== null; ?>
<div class="card shadow-sm border-0" style="max-width:760px">
    <div class="card-body p-4">
        <form action="<?= $isEdit ? base_url('admin/navigation/' . (int) $item['id'] . '/update') : base_url('admin/navigation/store') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label for="menuParent" class="form-label">Menu induk</label>
                <?php $parentId = (string) old('parent_id', $item['parent_id'] ?? '0'); ?>
                <select id="menuParent" name="parent_id" class="form-select">
                    <option value="0" <?= $parentId === '0' || $parentId === '' ? 'selected' : '' ?>>Menu utama (tanpa induk)</option>
                    <?php foreach ($parentOptions as $parent): ?>
                        <option value="<?= (int) $parent['id'] ?>" <?= $parentId === (string) $parent['id'] ? 'selected' : '' ?>>Submenu dari <?= esc($parent['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label for="menuLabel" class="form-label">Teks menu</label>
                <input id="menuLabel" name="label" class="form-control" maxlength="100" value="<?= esc(old('label', $item['label'] ?? '')) ?>" required>
            </div>
            <div class="mb-3">
                <label for="menuUrl" class="form-label">Tautan</label>
                <input id="menuUrl" name="url" class="form-control" maxlength="500" placeholder="/profil, #kontak, atau https://..." value="<?= esc(old('url', $item['url'] ?? '')) ?>" required>
                <div class="form-text">Gunakan path internal, anchor, atau URL HTTPS.</div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="menuOrder" class="form-label">Nomor urut</label>
                    <input id="menuOrder" type="number" min="0" name="sort_order" class="form-control" value="<?= esc(old('sort_order', $item['sort_order'] ?? '0')) ?>">
                    <div class="form-text">Menu induk diurutkan antarinduk; submenu diurutkan dalam induknya.</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="menuStatus" class="form-label">Status</label>
                    <?php $status = old('status', $item['status'] ?? 'draft'); ?>
                    <select id="menuStatus" name="status" class="form-select">
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <?php if (can('navigation.publish')): ?><option value="publish" <?= $status === 'publish' ? 'selected' : '' ?>>Publikasikan</option><?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="form-check mb-4">
                <?php $targetBlank = (string) old('target_blank', $item['target_blank'] ?? '0') === '1'; ?>
                <input class="form-check-input" type="checkbox" name="target_blank" value="1" id="targetBlank" <?= $targetBlank ? 'checked' : '' ?>>
                <label class="form-check-label" for="targetBlank">Buka tautan di tab baru</label>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Menu</button>
            <a href="<?= base_url('admin/navigation') ?>" class="btn btn-light">Batal</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
