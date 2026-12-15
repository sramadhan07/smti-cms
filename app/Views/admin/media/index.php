<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">Media Library</h5>
        <p class="text-muted small mb-0">Kelola gambar dan dokumen yang digunakan di website.</p>
    </div>
</div>

<div class="card p-3 p-md-4 mb-3">
    <form action="<?= base_url('admin/media/upload') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label for="mediaFiles" class="form-label fw-semibold">Unggah file</label>
        <input id="mediaFiles" type="file" name="media[]" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf" multiple required>
        <div class="form-text">Gambar JPG, PNG, WebP maksimal 10 MB per file; PDF maksimal 20 MB. JPG/PNG akan dikonversi ke WebP bila server mendukungnya.</div>
        <button class="btn btn-primary btn-sm mt-3" type="submit"><i class="bi bi-cloud-arrow-up"></i> Unggah ke Pustaka</button>
    </form>
</div>

<form method="get" class="d-flex gap-2 mb-3">
    <input type="search" name="q" value="<?= esc($q) ?>" class="form-control" placeholder="Cari nama file, alt text, atau keterangan" aria-label="Cari media">
    <button class="btn btn-outline-primary" type="submit">Cari</button>
</form>

<?php if (! $items): ?>
    <div class="card p-4 text-center text-muted">Belum ada file media yang cocok.</div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small text-muted">Menampilkan <?= count($items) ?> media pada halaman ini</span>
        <span class="small text-muted">Halaman <?= $pager->getCurrentPage() ?> dari <?= $pager->getPageCount() ?></span>
    </div>
    <div class="row g-2 media-library-grid">
        <?php foreach ($items as $item): ?>
        <div class="col-6 col-md-3">
            <article class="card h-100 overflow-hidden media-library-card">
                <button type="button"
                        class="media-library-preview border-0 p-0 bg-body-secondary"
                        data-id="<?= (int) $item['id'] ?>"
                        data-name="<?= esc($item['original_name']) ?>"
                        data-type="<?= esc($item['mime_type']) ?>"
                        data-size="<?= number_format(((int) $item['file_size']) / 1024, 0, ',', '.') ?> KB"
                        data-date="<?= esc($item['created_at']) ?>"
                        data-url="<?= esc(base_url('uploads/media/' . rawurlencode($item['file_name']))) ?>"
                        data-alt="<?= esc($item['alt_text']) ?>"
                        data-caption="<?= esc($item['caption'] ?? '') ?>"
                        data-update="<?= esc(base_url("admin/media/{$item['id']}/update")) ?>"
                        data-delete="<?= esc(base_url("admin/media/{$item['id']}/delete")) ?>"
                        data-image="<?= str_starts_with($item['mime_type'], 'image/') ? '1' : '0' ?>"
                        aria-label="Lihat detail <?= esc($item['original_name']) ?>">
                    <?php if (str_starts_with($item['mime_type'], 'image/')): ?>
                        <img src="<?= base_url('uploads/media/' . rawurlencode($item['file_name'])) ?>" alt="<?= esc($item['alt_text']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="text-center text-danger">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <span class="d-block small">PDF</span>
                        </span>
                    <?php endif; ?>
                </button>
                <div class="card-body p-2">
                    <div class="fw-semibold small text-truncate" title="<?= esc($item['original_name']) ?>"><?= esc($item['original_name']) ?></div>
                    <div class="text-muted media-library-meta"><?= esc(strtoupper($item['mime_type'])) ?> · <?= number_format(((int) $item['file_size']) / 1024, 0, ',', '.') ?> KB</div>
                </div>
            </article>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4 d-flex justify-content-center"><?= $pager->links() ?></div>
<?php endif; ?>

<div class="modal fade" id="mediaDetailModal" tabindex="-1" aria-labelledby="mediaDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-truncate" id="mediaDetailTitle">Detail Media</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="media-detail-preview bg-body-secondary rounded-3">
                            <img id="mediaDetailImage" class="d-none" alt="">
                            <a id="mediaDetailDocument" class="d-none text-center text-decoration-none" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-file-earmark-pdf text-danger"></i>
                                <span class="d-block mt-2">Buka dokumen</span>
                            </a>
                        </div>
                        <div class="small text-muted mt-2" id="mediaDetailInfo"></div>
                    </div>
                    <div class="col-lg-5">
                        <form id="mediaDetailForm" method="post">
                            <?= csrf_field() ?>
                            <label class="form-label" for="mediaDetailAlt">Alt text</label>
                            <input id="mediaDetailAlt" name="alt_text" class="form-control mb-3" maxlength="255">
                            <label class="form-label" for="mediaDetailCaption">Keterangan</label>
                            <textarea id="mediaDetailCaption" name="caption" class="form-control mb-3" rows="5" maxlength="5000"></textarea>
                            <button class="btn btn-primary" type="submit">Simpan metadata</button>
                        </form>
                        <div class="input-group mt-3">
                            <input id="mediaDetailUrl" class="form-control" readonly aria-label="URL media">
                            <button id="copyMediaDetailUrl" class="btn btn-outline-secondary" type="button">Salin URL</button>
                        </div>
                        <form id="mediaDeleteForm" method="post" class="mt-3" onsubmit="return confirm('Hapus file media ini? File yang digunakan konten tidak dapat dihapus.')">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash"></i> Hapus file</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
var mediaDetailModal = new bootstrap.Modal(document.getElementById('mediaDetailModal'));
document.querySelectorAll('.media-library-preview').forEach(function (button) {
    button.addEventListener('click', function () {
        var image = document.getElementById('mediaDetailImage');
        var documentLink = document.getElementById('mediaDetailDocument');
        var isImage = button.dataset.image === '1';
        document.getElementById('mediaDetailTitle').textContent = button.dataset.name;
        document.getElementById('mediaDetailInfo').textContent = button.dataset.type.toUpperCase() + ' · ' + button.dataset.size + ' · ' + button.dataset.date;
        document.getElementById('mediaDetailAlt').value = button.dataset.alt;
        document.getElementById('mediaDetailCaption').value = button.dataset.caption;
        document.getElementById('mediaDetailUrl').value = button.dataset.url;
        document.getElementById('mediaDetailForm').action = button.dataset.update;
        document.getElementById('mediaDeleteForm').action = button.dataset.delete;
        image.classList.toggle('d-none', !isImage);
        documentLink.classList.toggle('d-none', isImage);
        if (isImage) {
            image.src = button.dataset.url;
            image.alt = button.dataset.alt || button.dataset.name;
        } else {
            documentLink.href = button.dataset.url;
        }
        mediaDetailModal.show();
    });
});

document.getElementById('copyMediaDetailUrl').addEventListener('click', async function () {
    var input = document.getElementById('mediaDetailUrl');
    var button = this;
    try {
        await navigator.clipboard.writeText(input.value);
        button.textContent = 'Tersalin';
    } catch (error) {
        input.select();
        button.textContent = document.execCommand('copy') ? 'Tersalin' : 'Salin manual';
    }
});
</script>
<?= $this->endSection() ?>
