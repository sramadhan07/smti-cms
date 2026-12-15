<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php
$R      = $cfg['route'];
$edit   = $row !== null;
$val    = static fn ($k, $d = '') => old($k, $row[$k] ?? $d);
$pubVal = ! empty($row['published_at']) ? date('Y-m-d\TH:i', strtotime($row['published_at'])) : '';
$selectedTagIds = old('tag_ids', $selectedTagIds ?? []);
$selectedTagIds = is_array($selectedTagIds) ? array_map('intval', $selectedTagIds) : [];
?>
<form action="<?= $edit ? base_url("admin/$R/{$row['id']}/update") : base_url("admin/$R/store") ?>" method="post" enctype="multipart/form-data" id="frm">
    <?= csrf_field() ?>
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
        <h5 class="sec mb-0"><?= esc($title) ?></h5>
        <?php if ($edit): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url("admin/$R/{$row['id']}/revisions") ?>"><i class="bi bi-clock-history"></i> Riwayat Revisi</a>
        <?php endif; ?>
    </div>
    <div class="row g-3 fade-in">
        <div class="col-lg-8">
            <div class="card p-4 mb-3">
                <input type="text" name="title" id="title" class="form-control form-control-lg fw-bold mb-3" placeholder="Judul di sini" value="<?= esc($val('title')) ?>" required maxlength="200">
                <div class="input-group input-group-sm mb-3">
                    <span class="input-group-text">Permalink: /<?= $cfg['isPage'] ? '' : 'berita/' ?></span>
                    <input type="text" name="slug" id="slug" class="form-control" value="<?= esc($val('slug')) ?>" placeholder="otomatis dari judul">
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-muted">Konten</span>
                    <div class="d-flex align-items-center gap-2">
                        <span id="autosave-status" class="small text-muted" role="status"><?= $edit ? 'Auto-save aktif · setiap 30 detik' : 'Simpan draf pertama untuk mengaktifkan auto-save' ?></span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Mode Editor">
                            <button type="button" id="btn-visual" class="btn btn-primary active">Visual</button>
                            <button type="button" id="btn-html" class="btn btn-outline-secondary">HTML</button>
                        </div>
                    </div>
                </div>

                <div id="ed-visual-wrap">
                    <div id="ed" style="min-height:340px"></div>
                </div>

                <div id="ed-html-wrap" class="d-none">
                    <textarea id="html-code" rows="16" class="form-control" style="font-family:monospace;font-size:.9rem;background:#0f172a;color:#e2e8f0" placeholder="<p>Tulis kode HTML di sini...</p>"></textarea>
                </div>

                <textarea name="content" id="content" hidden><?= esc($val('content')) ?></textarea>
            </div>

            <?php if (! $cfg['isPage']): ?>
                <div class="card p-4 mb-3">
                    <label class="form-label fw-semibold">Ringkasan (Excerpt)</label>
                    <textarea name="excerpt" id="excerpt" rows="3" class="form-control" maxlength="300"><?= esc($val('excerpt')) ?></textarea>
                </div>
            <?php endif; ?>

            <div class="card p-4">
                <div class="small text-muted mb-2">Pratinjau hasil pencarian Google</div>
                <div id="gp-t" style="color:#1a0dab;font-size:1.15rem"></div>
                <div id="gp-u" style="color:#188038;font-size:.85rem"></div>
                <div id="gp-d" class="text-muted small"></div>
            </div>

            <div class="card p-4 mt-3">
                <h6 class="fw-bold mb-3">Pengaturan SEO</h6>
                <label for="seoTitle" class="form-label small">Judul SEO <span class="text-muted">(maks. 70 karakter)</span></label>
                <input id="seoTitle" name="seo_title" maxlength="70" class="form-control mb-3" value="<?= esc($val('seo_title')) ?>" placeholder="Gunakan judul utama atau kosongkan untuk otomatis">
                <label for="seoDescription" class="form-label small">Deskripsi SEO <span class="text-muted">(maks. 170 karakter)</span></label>
                <textarea id="seoDescription" name="seo_description" maxlength="170" rows="3" class="form-control mb-3" placeholder="Ringkasan yang menarik untuk hasil pencarian"><?= esc($val('seo_description')) ?></textarea>
                <label for="seoKeywords" class="form-label small">Kata kunci</label>
                <input id="seoKeywords" name="seo_keywords" maxlength="255" class="form-control mb-3" value="<?= esc($val('seo_keywords')) ?>" placeholder="kata kunci 1, kata kunci 2">
                <label for="canonicalUrl" class="form-label small">URL kanonik</label>
                <input id="canonicalUrl" name="canonical_url" type="url" maxlength="500" class="form-control mb-3" value="<?= esc($val('canonical_url')) ?>" placeholder="<?= esc(base_url()) ?>">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="robotsIndex" name="robots_index" value="0" <?= (int) $val('robots_index', 1) === 0 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="robotsIndex">Jangan indeks halaman ini (noindex)</label>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 mb-3">
                <h6 class="fw-bold mb-3">Publikasi</h6>
                <?php if ($edit): $sn = ['publish' => 'Terbit', 'draft' => 'Draf', 'review' => 'Menunggu Review', 'trash' => 'Sampah']; ?>
                    <div class="mb-3 small">Status: <span class="badge text-bg-primary"><?= $sn[$row['status']] ?? $row['status'] ?></span></div>
                <?php endif; ?>
                <label class="form-label small">Jadwal / tanggal terbit</label>
                <input type="datetime-local" name="published_at" class="form-control mb-3" value="<?= esc($pubVal) ?>">
                <div class="d-flex gap-2">
                    <button type="submit" name="status" value="draft" class="btn btn-outline-secondary flex-fill">Simpan Draf</button>
                    <?php if (can($R . '.publish')): ?>
                        <button type="submit" name="status" value="publish" class="btn btn-primary flex-fill"><?= ($edit && $row['status'] === 'publish') ? 'Perbarui' : 'Terbitkan' ?></button>
                    <?php else: ?>
                        <button type="submit" name="status" value="review" class="btn btn-primary flex-fill">Kirim Review</button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (! $cfg['isPage']): ?>
                <div class="card p-4 mb-3">
                    <label for="thumbnail" class="form-label fw-semibold">Gambar Thumbnail</label>
                    <input type="file" name="thumbnail" id="thumbnail" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG, atau WebP. Maksimal 5 MB.</div>
                    <input type="hidden" name="thumbnail_media_id" id="thumbnail-media-id" value="<?= esc(old('thumbnail_media_id') ?? '') ?>">
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2 align-self-start" id="choose-thumbnail">
                        <i class="bi bi-images"></i> Pilih dari Media Library
                    </button>
                    <img
                        id="thumbnail-preview"
                        class="img-fluid rounded mt-3"
                        style="max-height:220px;object-fit:cover"
                        src="<?= ! empty($row['thumbnail']) ? esc(base_url('uploads/' . $row['thumbnail'])) : '' ?>"
                        alt="Pratinjau thumbnail"
                        <?= empty($row['thumbnail']) ? 'hidden' : '' ?>>
                </div>
                <div class="card p-4">
                    <h6 class="fw-bold mb-3">Kategori</h6>
                    <select name="category_id" class="form-select">
                        <option value="">&mdash; Tanpa kategori &mdash;</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int) $val('category_id', 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <a href="<?= base_url('admin/categories') ?>" class="small mt-2">Kelola kategori</a>
                </div>
                <div class="card p-4 mt-3">
                    <h6 class="fw-bold mb-1">Tag</h6>
                    <p class="small text-muted mb-3">Pilih kata kunci yang relevan untuk berita ini.</p>
                    <input type="hidden" name="tag_ids_present" value="1">
                    <?php if ($tags): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($tags as $tag): ?>
                                <label class="form-check form-check-inline border rounded px-3 py-2 m-0">
                                    <input class="form-check-input me-2" type="checkbox" name="tag_ids[]" value="<?= (int) $tag['id'] ?>" <?= in_array((int) $tag['id'], $selectedTagIds, true) ? 'checked' : '' ?>>
                                    <span class="form-check-label"><?= esc($tag['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="small text-muted mb-2">Belum ada tag yang dibuat.</p>
                    <?php endif; ?>
                    <a href="<?= base_url('admin/tags') ?>" class="small mt-3 align-self-start">Kelola tag</a>
                </div>
            <?php else: ?>
                <div class="card p-4">
                    <h6 class="fw-bold mb-3">Atribut Halaman</h6>
                    <label class="form-label small">Halaman induk</label>
                    <select name="parent_id" class="form-select mb-3">
                        <option value="">&mdash; Tanpa induk &mdash;</option>
                        <?php foreach ($parents as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= (int) $val('parent_id', 0) === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label small">Template</label>
                    <select name="template" class="form-select mb-3">
                        <?php foreach (['default' => 'Default', 'full' => 'Lebar Penuh', 'profil' => 'Profil'] as $k => $l): ?>
                            <option value="<?= $k ?>" <?= $val('template', 'default') === $k ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label small">Urutan tampil</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= (int) $val('sort_order', 0) ?>">
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="modal fade" id="mediaPickerModal" tabindex="-1" aria-labelledby="mediaPickerTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediaPickerTitle">Pilih gambar dari Media Library</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label for="mediaPickerSearch" class="visually-hidden">Cari gambar</label>
                <input type="search" id="mediaPickerSearch" class="form-control mb-3" placeholder="Cari nama atau alt text">
                <div id="mediaPickerError" class="alert alert-danger d-none" role="alert"></div>
                <div id="mediaPickerGrid" class="row g-2"></div>
                <p id="mediaPickerEmpty" class="text-center text-muted py-4 d-none">Tidak ada gambar yang cocok.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
<script>
(function () {
    var q = new Quill('#ed', {
        theme: 'snow',
        placeholder: 'Mulai menulis...',
        modules: {
            toolbar: {
                container: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['blockquote', 'link', 'image'],
                    ['clean']
                ],
                handlers: {
                    image: function () { openMediaPicker('editor'); }
                }
            }
        }
    });

    var ta = document.getElementById('content'),
        t = document.getElementById('title'),
        s = document.getElementById('slug'),
        ex = document.getElementById('excerpt'),
        seoTitle = document.getElementById('seoTitle'),
        seoDescription = document.getElementById('seoDescription'),
        thumbnailInput = document.getElementById('thumbnail'),
        thumbnailMediaId = document.getElementById('thumbnail-media-id'),
        thumbnailPreview = document.getElementById('thumbnail-preview'),
        chooseThumbnail = document.getElementById('choose-thumbnail'),
        pickerModalElement = document.getElementById('mediaPickerModal'),
        pickerSearch = document.getElementById('mediaPickerSearch'),
        pickerGrid = document.getElementById('mediaPickerGrid'),
        pickerEmpty = document.getElementById('mediaPickerEmpty'),
        pickerError = document.getElementById('mediaPickerError'),
        pickerModal = new bootstrap.Modal(pickerModalElement),
        pickerTarget = null,
        pickerRange = null,
        btnVisual = document.getElementById('btn-visual'),
        btnHtml = document.getElementById('btn-html'),
        visualWrap = document.getElementById('ed-visual-wrap'),
        htmlWrap = document.getElementById('ed-html-wrap'),
        htmlCode = document.getElementById('html-code'),
        isHtmlMode = false;

    function renderMediaItems(items) {
        pickerGrid.replaceChildren();
        items.forEach(function (item) {
            var column = document.createElement('div');
            column.className = 'col-6 col-md-4';
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-light border w-100 h-100 p-2 text-start';
            button.dataset.mediaId = item.id;
            button.dataset.fileName = item.file_name;
            button.dataset.altText = item.alt_text || item.original_name || '';
            var image = document.createElement('img');
            image.src = <?= json_encode(base_url('uploads/media/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + encodeURIComponent(String(item.file_name).split('/').pop());
            image.alt = item.alt_text || '';
            image.loading = 'lazy';
            image.className = 'w-100 rounded mb-2';
            image.style.height = '130px';
            image.style.objectFit = 'cover';
            var name = document.createElement('span');
            name.className = 'small d-block text-truncate';
            name.textContent = item.original_name || item.file_name;
            button.append(image, name);
            column.append(button);
            pickerGrid.append(column);
        });
        pickerEmpty.classList.toggle('d-none', items.length > 0);
    }

    async function loadMediaItems(query) {
        pickerError.classList.add('d-none');
        pickerEmpty.classList.add('d-none');
        pickerGrid.innerHTML = '<div class="col-12 text-center text-muted py-4">Memuat gambar...</div>';
        try {
            var response = await fetch(<?= json_encode(base_url('admin/media/picker'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '?q=' + encodeURIComponent(query), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Daftar Media Library tidak dapat dimuat.');
            var data = await response.json();
            if (!data || !Array.isArray(data.items)) throw new Error('Respons Media Library tidak valid.');
            renderMediaItems(data.items);
        } catch (error) {
            pickerGrid.replaceChildren();
            pickerError.textContent = error.message || 'Terjadi kesalahan saat memuat gambar.';
            pickerError.classList.remove('d-none');
        }
    }

    function openMediaPicker(target) {
        pickerTarget = target;
        pickerRange = target === 'editor' ? (q.getSelection() || { index: Math.max(0, q.getLength() - 1) }) : null;
        pickerSearch.value = '';
        pickerModal.show();
        loadMediaItems('');
    }

    pickerGrid.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-media-id]');
        if (!button) return;
        var fileName = String(button.dataset.fileName || '').split('/').pop();
        var imageUrl = <?= json_encode(base_url('uploads/media/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + encodeURIComponent(fileName);
        if (pickerTarget === 'thumbnail') {
            thumbnailInput.value = '';
            thumbnailMediaId.value = button.dataset.mediaId;
            thumbnailPreview.src = imageUrl;
            thumbnailPreview.hidden = false;
        } else if (pickerTarget === 'editor') {
            var range = pickerRange || { index: Math.max(0, q.getLength() - 1) };
            q.insertEmbed(range.index, 'image', imageUrl, 'user');
            var insertedLeaf = q.getLeaf(range.index)[0];
            if (insertedLeaf && insertedLeaf.domNode instanceof HTMLImageElement) {
                insertedLeaf.domNode.alt = button.dataset.altText || '';
            }
            q.setSelection(range.index + 1, 0, 'silent');
        }
        pickerModal.hide();
    });

    var pickerSearchTimer;
    pickerSearch.addEventListener('input', function () {
        window.clearTimeout(pickerSearchTimer);
        pickerSearchTimer = window.setTimeout(function () {
            loadMediaItems(pickerSearch.value.trim());
        }, 250);
    });

    if (chooseThumbnail) {
        chooseThumbnail.addEventListener('click', function () { openMediaPicker('thumbnail'); });
    }

    if (thumbnailInput && thumbnailPreview) {
        thumbnailInput.addEventListener('change', function () {
            var file = thumbnailInput.files && thumbnailInput.files[0];
            if (file) {
                thumbnailMediaId.value = '';
                thumbnailPreview.src = URL.createObjectURL(file);
                thumbnailPreview.hidden = false;
            }
        });
    }

    function getQuillHtml() {
        return q.getText().trim() === '' && !q.root.querySelector('img') ? '' : q.root.innerHTML;
    }

    function setQuillHtml(html) {
        if (!html || html.trim() === '') {
            q.setText('');
        } else {
            q.clipboard.dangerouslyPasteHTML(html);
        }
    }

    if (ta.value) {
        setQuillHtml(ta.value);
        htmlCode.value = ta.value;
    }

    btnVisual.addEventListener('click', function () {
        if (!isHtmlMode) return;
        setQuillHtml(htmlCode.value);
        isHtmlMode = false;

        htmlWrap.classList.add('d-none');
        visualWrap.classList.remove('d-none');
        btnVisual.classList.add('btn-primary', 'active');
        btnVisual.classList.remove('btn-outline-secondary');
        btnHtml.classList.add('btn-outline-secondary');
        btnHtml.classList.remove('btn-primary', 'active');
        prev();
    });

    btnHtml.addEventListener('click', function () {
        if (isHtmlMode) return;
        htmlCode.value = getQuillHtml();
        isHtmlMode = true;

        visualWrap.classList.add('d-none');
        htmlWrap.classList.remove('d-none');
        btnHtml.classList.add('btn-primary', 'active');
        btnHtml.classList.remove('btn-outline-secondary');
        btnVisual.classList.add('btn-outline-secondary');
        btnVisual.classList.remove('btn-primary', 'active');
        htmlCode.focus();
    });

    var form = document.getElementById('frm'),
        autosaveUrl = <?= json_encode($edit ? base_url("admin/$R/{$row['id']}/autosave") : null) ?>,
        autosaveStatus = document.getElementById('autosave-status'),
        dirty = false,
        saving = false;

    form.addEventListener('submit', function () {
        ta.value = isHtmlMode ? htmlCode.value : getQuillHtml();
    });

    if (autosaveUrl) {
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        window.setInterval(async function () {
            if (!dirty || saving) return;
            ta.value = isHtmlMode ? htmlCode.value : getQuillHtml();
            saving = true;
            autosaveStatus.textContent = 'Menyimpan draf...';
            try {
                var response = await fetch(autosaveUrl, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                var result = await response.json();
                if (!response.ok || !result.ok) {
                    autosaveStatus.textContent = result.message || 'Auto-save gagal. Coba simpan draf secara manual.';
                    return;
                }
                dirty = false;
                autosaveStatus.textContent = result.message + ' ' + result.savedAt;
            } catch (error) {
                autosaveStatus.textContent = 'Auto-save gagal. Periksa koneksi, lalu simpan draf secara manual.';
            } finally {
                saving = false;
            }
        }, 30000);
    }

    var manual = s.value !== '';
    s.addEventListener('input', function () { manual = true; prev(); });
    function slugify(v) { return v.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, ''); }
    function prev() {
        if (!manual) s.value = slugify(t.value);
        document.getElementById('gp-t').textContent = seoTitle.value || t.value || 'Judul halaman';
        document.getElementById('gp-u').textContent = location.origin + '/' + <?= json_encode($cfg['isPage'] ? '' : 'berita/') ?> + (s.value || 'slug');
        if (seoDescription.value) {
            document.getElementById('gp-d').textContent = seoDescription.value;
        } else if (ex) {
            document.getElementById('gp-d').textContent = ex.value || '';
        } else if (isHtmlMode) {
            var tmp = document.createElement('div');
            tmp.innerHTML = htmlCode.value;
            document.getElementById('gp-d').textContent = (tmp.textContent || '').trim().slice(0, 150);
        } else {
            document.getElementById('gp-d').textContent = q.getText().trim().slice(0, 150);
        }
    }
    t.addEventListener('input', prev);
    seoTitle.addEventListener('input', prev);
    seoDescription.addEventListener('input', prev);
    if (ex) ex.addEventListener('input', prev);
    htmlCode.addEventListener('input', function () { if (!ex && isHtmlMode) prev(); });
    q.on('text-change', function () { if (!ex && !isHtmlMode) prev(); });
    prev();
})();
</script>
<?= $this->endSection() ?>