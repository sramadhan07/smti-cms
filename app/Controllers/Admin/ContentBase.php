<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use CodeIgniter\Model;

/**
 * Basis modul konten ala WordPress. Dipakai Berita & Artikel (posts) dan Halaman (pages).
 */
abstract class ContentBase extends BaseController
{
    protected string $table;
    protected string $route;
    protected string $label;

    private const ALLOWED_TAGS = '<p><br><b><strong><i><em><u><s><ul><ol><li><h2><h3><h4><blockquote><a><img><pre><code><span>';

    protected function isPage(): bool
    {
        return $this->table === 'pages';
    }

    protected function cfg(): array
    {
        return ['route' => $this->route, 'label' => $this->label, 'isPage' => $this->isPage()];
    }

    public function index()
    {
        $db = db_connect();
        $t  = $this->table;

        // Sampah dihapus permanen setelah 30 hari
        $db->table($t)->where('status', 'trash')->where('trashed_at <', date('Y-m-d H:i:s', strtotime('-30 days')))->delete();

        $status = (string) ($this->request->getGet('status') ?: 'all');
        if (! in_array($status, ['all', 'publish', 'draft', 'review', 'trash'], true)) {
            $status = 'all';
        }
        $q      = trim((string) $this->request->getGet('q'));

        $m = (new Model())->setTable($t);
        $m->select("$t.*, u.name AS author")->join('users u', "u.id = $t.author_id", 'left');
        if ($this->isPage()) {
            $m->select('pp.title AS parent_title')->join('pages pp', "pp.id = $t.parent_id", 'left');
        } else {
            $m->select('c.name AS category')->join('categories c', "c.id = $t.category_id", 'left');
        }
        $status === 'all' ? $m->where("$t.status !=", 'trash') : $m->where("$t.status", $status);
        if ($q !== '') {
            $m->like("$t.title", $q);
        }

        return view('admin/content/index', [
            'title'  => $this->label,
            'cfg'    => $this->cfg(),
            'rows'   => $m->orderBy("$t.id", 'DESC')->paginate(10),
            'pager'  => $m->pager,
            'counts' => array_column($db->query("SELECT status s, COUNT(*) c FROM $t GROUP BY status")->getResultArray(), 'c', 's'),
            'status' => $status,
            'q'      => $q,
            'categories' => $this->isPage() ? [] : $db->table('categories')->orderBy('name')->get()->getResultArray(),
        ]);
    }

    public function quickUpdate(int $id)
    {
        $db = db_connect();
        $row = $db->table($this->table)->where('id', $id)->where('status !=', 'trash')->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/admin/' . $this->route)->with('error', 'Konten tidak ditemukan.');
        }

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '' || mb_strlen($title) > 200) {
            return redirect()->back()->withInput()->with('error', 'Judul wajib diisi dan maksimal 200 karakter.');
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['draft', 'review', 'publish'], true)) {
            return redirect()->back()->with('error', 'Status konten tidak valid.');
        }
        if ($status === 'publish' && ! can($this->route . '.publish') && $row['status'] !== 'publish') {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk menerbitkan konten.');
        }

        $publishedAt = $this->parsePublishedAt((string) $this->request->getPost('published_at'));
        if ($publishedAt === false) {
            return redirect()->back()->withInput()->with('error', 'Tanggal publikasi tidak valid.');
        }
        if ($status === 'publish' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $data = [
            'title' => $title,
            'slug' => $this->uniqueSlug((string) $this->request->getPost('slug') ?: $title, $id),
            'status' => $status,
            'published_at' => $publishedAt,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if (! $this->isPage()) {
            $categoryId = (int) $this->request->getPost('category_id');
            if ($categoryId > 0 && $db->table('categories')->where('id', $categoryId)->countAllResults() === 0) {
                return redirect()->back()->withInput()->with('error', 'Kategori yang dipilih tidak tersedia.');
            }
            $data['category_id'] = $categoryId > 0 ? $categoryId : null;
        }

        $db->table($this->table)->where('id', $id)->update($data);
        (new ActivityLogModel())->record((int) session('userId'), 'content_quick_updated', $this->route, 'Quick Edit: ' . $title);

        return redirect()->back()->with('success', 'Konten berhasil diperbarui.');
    }

    public function autosave(int $id)
    {
        $db = db_connect();
        $row = $db->table($this->table)->where('id', $id)->where('status !=', 'trash')->get()->getRowArray();
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Konten tidak ditemukan.']);
        }

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '' || mb_strlen($title) > 200) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Isi judul sebelum auto-save.']);
        }

        $snapshot = [
            'title' => $title,
            'slug' => trim((string) $this->request->getPost('slug')),
            'content' => strip_tags((string) $this->request->getPost('content'), self::ALLOWED_TAGS),
        ];
        $autosaveData = [
            'title' => $title,
            'slug' => $this->uniqueSlug($snapshot['slug'] !== '' ? $snapshot['slug'] : $title, $id),
            'content' => $snapshot['content'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $snapshot['slug'] = $autosaveData['slug'];
        if (! $this->isPage()) {
            $snapshot['excerpt'] = trim((string) $this->request->getPost('excerpt'));
            $snapshot['category_id'] = max(0, (int) $this->request->getPost('category_id'));
            if ($snapshot['category_id'] > 0 && $db->table('categories')->where('id', $snapshot['category_id'])->countAllResults() === 0) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Kategori tidak tersedia; auto-save dibatalkan.']);
            }
            $autosaveData['excerpt'] = $snapshot['excerpt'];
            $autosaveData['category_id'] = $snapshot['category_id'] > 0 ? $snapshot['category_id'] : null;
        }

        if ($row['status'] !== 'publish') {
            $db->table($this->table)->where('id', $id)->update($autosaveData);
        }

        $revisions = $db->table('content_revisions');
        $revisions->insert([
            'content_type' => $this->table,
            'content_id' => $id,
            'user_id' => (int) session('userId'),
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $revisionIds = array_column(
            $db->table('content_revisions')
                ->select('id')
                ->where('content_type', $this->table)
                ->where('content_id', $id)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray(),
            'id'
        );
        $oldRevisionIds = array_slice($revisionIds, 5);
        if ($oldRevisionIds !== []) {
            $db->table('content_revisions')->whereIn('id', $oldRevisionIds)->delete();
        }

        $message = $row['status'] === 'publish'
            ? 'Revisi tersimpan otomatis; konten terbit tidak diubah.'
            : 'Draf tersimpan otomatis.';

        return $this->response->setJSON(['ok' => true, 'message' => $message, 'savedAt' => date('H:i:s')]);
    }

    public function revisions(int $id)
    {
        $db = db_connect();
        $row = $db->table($this->table)->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/admin/' . $this->route)->with('error', 'Konten tidak ditemukan.');
        }

        $revisions = $db->table('content_revisions r')
            ->select('r.id, r.snapshot, r.created_at, u.name AS editor')
            ->join('users u', 'u.id = r.user_id', 'left')
            ->where('r.content_type', $this->table)
            ->where('r.content_id', $id)
            ->orderBy('r.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
        foreach ($revisions as &$revision) {
            $revision['snapshot'] = json_decode($revision['snapshot'], true) ?: [];
        }
        unset($revision);

        return view('admin/content/revisions', [
            'title' => 'Riwayat Revisi: ' . $row['title'],
            'cfg' => $this->cfg(),
            'row' => $row,
            'revisions' => $revisions,
        ]);
    }

    public function restoreRevision(int $id, int $revisionId)
    {
        $db = db_connect();
        $row = $db->table($this->table)->where('id', $id)->where('status !=', 'trash')->get()->getRowArray();
        $revision = $db->table('content_revisions')
            ->where('id', $revisionId)
            ->where('content_type', $this->table)
            ->where('content_id', $id)
            ->get()
            ->getRowArray();
        if (! $row || ! $revision) {
            return redirect()->to('/admin/' . $this->route)->with('error', 'Konten atau revisi tidak ditemukan.');
        }

        $snapshot = json_decode($revision['snapshot'], true);
        if (! is_array($snapshot) || trim((string) ($snapshot['title'] ?? '')) === '') {
            return redirect()->back()->with('error', 'Data revisi tidak valid dan tidak dapat dipulihkan.');
        }

        $data = [
            'title' => mb_substr(trim($snapshot['title']), 0, 200),
            'slug' => $this->uniqueSlug((string) ($snapshot['slug'] ?? $snapshot['title']), $id),
            'content' => strip_tags((string) ($snapshot['content'] ?? ''), self::ALLOWED_TAGS),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (! $this->isPage()) {
            $categoryId = (int) ($snapshot['category_id'] ?? 0);
            if ($categoryId > 0 && $db->table('categories')->where('id', $categoryId)->countAllResults() === 0) {
                $categoryId = 0;
            }
            $data['excerpt'] = (string) ($snapshot['excerpt'] ?? '');
            $data['category_id'] = $categoryId > 0 ? $categoryId : null;
        }

        $db->table($this->table)->where('id', $id)->update($data);
        (new ActivityLogModel())->record((int) session('userId'), 'content_revision_restored', $this->route, 'Memulihkan revisi konten ID ' . $id);

        return redirect()->to("/admin/{$this->route}/$id/edit")->with('success', 'Revisi berhasil dipulihkan.');
    }

    public function bulk()
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('ids')),
            static fn (int $id): bool => $id > 0
        )));
        $action = (string) $this->request->getPost('bulk_action');
        if ($ids === [] || ! in_array($action, ['draft', 'publish', 'trash', 'restore'], true)) {
            return redirect()->back()->with('error', 'Pilih konten dan aksi massal yang valid.');
        }

        $requiredPermission = match ($action) {
            'publish' => $this->route . '.publish',
            'trash', 'restore' => $this->route . '.delete',
            default => $this->route . '.edit',
        };
        if (! can($requiredPermission)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk aksi massal tersebut.');
        }

        $db = db_connect();
        $query = $db->table($this->table)->whereIn('id', $ids);
        if ($action === 'restore') {
            $query->where('status', 'trash')->update(['status' => 'draft', 'trashed_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        } elseif ($action === 'trash') {
            $query->where('status !=', 'trash')->update(['status' => 'trash', 'trashed_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        } elseif ($action === 'publish') {
            $query->where('status !=', 'trash')->update(['status' => 'publish', 'published_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $query->where('status !=', 'trash')->update(['status' => 'draft', 'published_at' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        (new ActivityLogModel())->record((int) session('userId'), 'content_bulk_updated', $this->route, 'Aksi massal ' . $action . ' untuk ' . count($ids) . ' konten');

        return redirect()->back()->with('success', 'Aksi massal berhasil diterapkan.');
    }

    public function create()
    {
        return $this->form(null, 'Tambah ' . $this->label);
    }

    public function edit(int $id)
    {
        $row = db_connect()->table($this->table)->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to('/admin/' . $this->route)->with('error', 'Data tidak ditemukan.');
        }

        return $this->form($row, 'Edit ' . $this->label);
    }

    private function form(?array $row, string $title)
    {
        $db = db_connect();
        $tags = $this->isPage() ? [] : $db->table('tags')->orderBy('name')->get()->getResultArray();
        $selectedTagIds = [];
        if (! $this->isPage() && $row !== null) {
            $selectedTagIds = array_map(
                'intval',
                array_column(
                    $db->table('post_tags')->select('tag_id')->where('post_id', $row['id'])->get()->getResultArray(),
                    'tag_id'
                )
            );
        }

        return view('admin/content/form', [
            'title'      => $title,
            'cfg'        => $this->cfg(),
            'row'        => $row,
            'tags'       => $tags,
            'selectedTagIds' => $selectedTagIds,
            'categories' => $this->isPage() ? [] : $db->table('categories')->orderBy('name')->get()->getResultArray(),
            'parents'    => $this->isPage() ? $db->table('pages')->where('status !=', 'trash')->where('id !=', $row['id'] ?? 0)->orderBy('title')->get()->getResultArray() : [],
        ]);
    }

    public function store()
    {
        if (! $this->validateContentRequest()) {
            return redirect()->back()->withInput()->with('error', $this->validationErrorMessage('Judul wajib diisi (maks. 200 karakter).'));
        }
        $tagIds = $this->submittedTagIds();
        if ($tagIds === false) {
            return redirect()->back()->withInput()->with('error', 'Pilihan tag tidak valid. Muat ulang halaman lalu pilih tag yang tersedia.');
        }

        $db   = db_connect();
        $data = $this->collect(null) + ['author_id' => (int) session('userId'), 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')];
        $uploadedThumbnail = null;
        try {
            $uploadedThumbnail = $this->storeThumbnailUpload();
            $thumbnail = $uploadedThumbnail ?? $this->selectedMediaThumbnail();
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        if ($thumbnail !== null) {
            $data['thumbnail'] = $thumbnail;
        }
        $db->transBegin();
        if (! $db->table($this->table)->insert($data)) {
            $db->transRollback();
            $this->removeStoredThumbnail($uploadedThumbnail);

            return redirect()->back()->withInput()->with('error', 'Berita tidak dapat disimpan.');
        }
        $id = $db->insertID();
        if (! $this->syncPostTags((int) $id, $tagIds) || ! $db->transStatus()) {
            $db->transRollback();
            $this->removeStoredThumbnail($uploadedThumbnail);

            return redirect()->back()->withInput()->with('error', 'Berita gagal disimpan bersama pilihan tag.');
        }
        $db->transCommit();

        (new ActivityLogModel())->record((int) session('userId'), 'content_created', $this->route, 'Membuat: ' . $data['title']);

        return redirect()->to("/admin/{$this->route}/$id/edit")->with('success', 'Tersimpan.');
    }

    public function update(int $id)
    {
        if (! $this->validateContentRequest()) {
            return redirect()->back()->withInput()->with('error', $this->validationErrorMessage('Judul wajib diisi (maks. 200 karakter).'));
        }
        $tagIds = $this->submittedTagIds();
        if ($tagIds === false) {
            return redirect()->back()->withInput()->with('error', 'Pilihan tag tidak valid. Muat ulang halaman lalu pilih tag yang tersedia.');
        }

        $data = $this->collect($id) + ['updated_at' => date('Y-m-d H:i:s'), 'trashed_at' => null];
        $uploadedThumbnail = null;
        try {
            $uploadedThumbnail = $this->storeThumbnailUpload();
            $thumbnail = $uploadedThumbnail ?? $this->selectedMediaThumbnail();
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        if ($thumbnail !== null) {
            $data['thumbnail'] = $thumbnail;
        }
        $db = db_connect();
        $db->transBegin();
        if (! $db->table($this->table)->where('id', $id)->update($data)) {
            $db->transRollback();
            $this->removeStoredThumbnail($uploadedThumbnail);

            return redirect()->back()->withInput()->with('error', 'Perubahan berita tidak dapat disimpan.');
        }
        if (! $this->syncPostTags($id, $tagIds) || ! $db->transStatus()) {
            $db->transRollback();
            $this->removeStoredThumbnail($uploadedThumbnail);

            return redirect()->back()->withInput()->with('error', 'Perubahan berita gagal disimpan bersama pilihan tag.');
        }
        $db->transCommit();

        (new ActivityLogModel())->record((int) session('userId'), 'content_updated', $this->route, 'Mengubah: ' . $data['title']);

        return redirect()->to("/admin/{$this->route}/$id/edit")->with('success', 'Perubahan disimpan.');
    }

    public function trash(int $id)
    {
        db_connect()->table($this->table)->where('id', $id)->update(['status' => 'trash', 'trashed_at' => date('Y-m-d H:i:s')]);
        (new ActivityLogModel())->record((int) session('userId'), 'content_trashed', $this->route, "Memindahkan ID $id ke sampah");

        return redirect()->back()->with('success', 'Dipindahkan ke Sampah (dihapus permanen setelah 30 hari).');
    }

    public function restore(int $id)
    {
        db_connect()->table($this->table)->where('id', $id)->update(['status' => 'draft', 'trashed_at' => null]);

        return redirect()->back()->with('success', 'Dipulihkan sebagai Draf.');
    }

    public function destroy(int $id)
    {
        db_connect()->table($this->table)->where('id', $id)->where('status', 'trash')->delete();
        (new ActivityLogModel())->record((int) session('userId'), 'content_deleted', $this->route, "Menghapus permanen ID $id");

        return redirect()->back()->with('success', 'Dihapus permanen.');
    }

    protected function collect(?int $id): array
    {
        $r      = $this->request;
        $status = $r->getPost('status');
        if (! in_array($status, ['draft', 'review', 'publish'], true)) {
            $status = 'draft';
        }
        if ($status === 'publish' && ! can($this->route . '.publish')) {
            $status = 'review';
        }

        $title = trim((string) $r->getPost('title'));
        $pub   = $r->getPost('published_at');
        $pubAt = $pub ? date('Y-m-d H:i:s', strtotime((string) $pub)) : null;
        if ($status === 'publish' && ! $pubAt) {
            $pubAt = date('Y-m-d H:i:s');
        }

        $d = [
            'title'        => $title,
            'slug'         => $this->uniqueSlug((string) ($r->getPost('slug') ?: $title), $id),
            'content'      => strip_tags((string) $r->getPost('content'), self::ALLOWED_TAGS),
            'seo_title'    => trim((string) $r->getPost('seo_title')) ?: null,
            'seo_description' => trim((string) $r->getPost('seo_description')) ?: null,
            'seo_keywords' => trim((string) $r->getPost('seo_keywords')) ?: null,
            'canonical_url' => trim((string) $r->getPost('canonical_url')) ?: null,
            'robots_index' => $r->getPost('robots_index') === '0' ? 0 : 1,
            'status'       => $status,
            'published_at' => $pubAt,
        ];

        if ($this->isPage()) {
            $parent        = (int) $r->getPost('parent_id');
            $d['parent_id'] = ($parent > 0 && $parent !== $id) ? $parent : null;
            $d['template']  = in_array($r->getPost('template'), ['default', 'full', 'profil'], true) ? $r->getPost('template') : 'default';
            $d['sort_order'] = (int) $r->getPost('sort_order');
        } else {
            $d['excerpt']     = trim((string) $r->getPost('excerpt'));
            $cat              = (int) $r->getPost('category_id');
            $d['category_id'] = $cat > 0 ? $cat : null;
        }

        return $d;
    }

    private function validateContentRequest(): bool
    {
        $rules = [
            'title' => 'required|max_length[200]',
            'seo_title' => 'permit_empty|max_length[70]',
            'seo_description' => 'permit_empty|max_length[170]',
            'seo_keywords' => 'permit_empty|max_length[255]',
            'canonical_url' => 'permit_empty|max_length[500]|valid_url',
            'robots_index' => 'permit_empty|in_list[0,1]',
        ];
        $file = $this->isPage() ? null : $this->request->getFile('thumbnail');

        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['thumbnail'] = [
                'label' => 'Thumbnail',
                'rules' => 'uploaded[thumbnail]|is_image[thumbnail]|mime_in[thumbnail,image/jpeg,image/png,image/webp]|max_size[thumbnail,5120]',
                'errors' => [
                    'uploaded' => 'Pilih file gambar thumbnail.',
                    'is_image' => 'File thumbnail harus berupa gambar yang valid.',
                    'mime_in'  => 'Format thumbnail harus JPG, PNG, atau WebP.',
                    'max_size' => 'Ukuran thumbnail maksimal 5 MB.',
                ],
            ];
        }

        return $this->validate($rules);
    }

    private function validationErrorMessage(string $fallback): string
    {
        $errors = $this->validator->getErrors();

        return $errors === [] ? $fallback : (string) reset($errors);
    }

    private function storeThumbnailUpload(): ?string
    {
        if ($this->isPage()) {
            return null;
        }

        $file = $this->request->getFile('thumbnail');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        $mime = $file->getMimeType();
        if (! isset($extensions[$mime])) {
            throw new \RuntimeException('Format thumbnail tidak didukung.');
        }

        $uploadPath = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            throw new \RuntimeException('Folder upload thumbnail tidak dapat dibuat.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $file->move($uploadPath, $filename);

        return $filename;
    }

    private function selectedMediaThumbnail(): ?string
    {
        if ($this->isPage()) {
            return null;
        }

        $mediaId = trim((string) $this->request->getPost('thumbnail_media_id'));
        if ($mediaId === '') {
            return null;
        }
        if (! ctype_digit($mediaId) || (int) $mediaId < 1) {
            throw new \RuntimeException('Pilihan gambar thumbnail tidak valid.');
        }

        $media = db_connect()->table('media_assets')
            ->select('file_name')
            ->where('id', (int) $mediaId)
            ->like('mime_type', 'image/')
            ->get()
            ->getRowArray();
        if (! $media) {
            throw new \RuntimeException('Gambar dari Media Library tidak ditemukan atau formatnya tidak didukung.');
        }

        return 'media/' . basename((string) $media['file_name']);
    }

    private function submittedTagIds(): array|false|null
    {
        if ($this->isPage() || $this->request->getPost('tag_ids_present') !== '1') {
            return null;
        }

        $submitted = $this->request->getPost('tag_ids') ?? [];
        if (! is_array($submitted)) {
            return false;
        }

        $ids = [];
        foreach ($submitted as $value) {
            if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1) {
                return false;
            }
            $ids[] = (int) $value;
        }
        $ids = array_values(array_unique($ids));

        if ($ids !== [] && db_connect()->table('tags')->whereIn('id', $ids)->countAllResults() !== count($ids)) {
            return false;
        }

        return $ids;
    }

    private function syncPostTags(int $postId, array|false|null $tagIds): bool
    {
        if ($this->isPage() || $tagIds === null) {
            return true;
        }

        $db = db_connect();
        if (! $db->table('post_tags')->where('post_id', $postId)->delete()) {
            return false;
        }
        if ($tagIds === []) {
            return true;
        }

        $rows = array_map(
            static fn (int $tagId): array => ['post_id' => $postId, 'tag_id' => $tagId],
            $tagIds
        );

        return (bool) $db->table('post_tags')->insertBatch($rows);
    }

    private function removeStoredThumbnail(?string $filename): void
    {
        if ($filename === null) {
            return;
        }

        $path = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . basename($filename);
        if (is_file($path) && ! unlink($path)) {
            log_message('warning', 'Failed to remove newly uploaded thumbnail after content save rollback.');
        }
    }

    protected function uniqueSlug(string $raw, ?int $id): string
    {
        helper('url');
        $base = url_title($raw, '-', true) ?: 'konten';
        $slug = $base;
        $i    = 2;
        while (db_connect()->table($this->table)->where('slug', $slug)->where('id !=', $id ?? 0)->countAllResults() > 0) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    private function parsePublishedAt(string $value): string|null|false
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return false;
        }

        return $date->format('Y-m-d H:i:s');
    }
}
