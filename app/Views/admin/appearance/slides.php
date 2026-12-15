<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">Hero Slider</h5>
        <p class="text-muted small mb-0">Atur slide utama yang tampil pada bagian atas beranda.</p>
    </div>
    <?php if (can('appearance.create')): ?>
        <a href="<?= base_url('admin/appearance/slides/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Slide</a>
    <?php endif; ?>
</div>

<?php if (! $slides): ?>
    <div class="card p-4 text-center text-muted">Belum ada slide. Beranda tetap menggunakan slide bawaan hingga slide dipublikasikan.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($slides as $slide): ?>
            <?php $imagePreview = str_starts_with($slide['image_url'], '/uploads/media/') ? base_url(ltrim($slide['image_url'], '/')) : $slide['image_url']; ?>
            <div class="col-12 col-xl-6">
                <article class="card h-100 overflow-hidden">
                    <div class="d-flex align-items-end p-3 text-white" style="min-height:180px;background:linear-gradient(90deg,rgba(0,0,0,.7),rgba(0,0,0,.1)),url('<?= esc($imagePreview) ?>') center/cover">
                        <div>
                            <span class="badge text-bg-light"><?= esc($slide['badge']) ?></span>
                            <h3 class="h5 mt-2 mb-0"><?= esc(trim($slide['title_line1'] . ' ' . $slide['title_line2']) ?: '(Tanpa judul)') ?></h3>
                        </div>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <span class="badge text-bg-<?= $slide['status'] === 'publish' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($slide['status'])) ?></span>
                            <span class="small text-muted ms-2">Urutan <?= (int) $slide['sort_order'] ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <?php if (can('appearance.edit')): ?><a href="<?= base_url('admin/appearance/slides/' . (int) $slide['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Ubah</a><?php endif; ?>
                            <?php if (can('appearance.delete')): ?>
                                <form action="<?= base_url('admin/appearance/slides/' . (int) $slide['id'] . '/delete') ?>" method="post" onsubmit="return confirm('Hapus slide ini?')">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
