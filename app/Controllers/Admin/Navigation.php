<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Navigation extends BaseController
{
    public function index()
    {
        if (! $this->navigationTableExists()) {
            return view('admin/appearance/navigation', [
                'title' => 'Menu Navigasi',
                'items' => [],
                'migrationRequired' => true,
            ]);
        }

        $rows = db_connect()->table('navigation_items n')
            ->select('n.*, p.label AS parent_label')
            ->join('navigation_items p', 'p.id = n.parent_id', 'left')
            ->orderBy('n.sort_order')
            ->orderBy('n.id')
            ->get()
            ->getResultArray();

        $items = [];
        foreach ($rows as $row) {
            if ($row['parent_id'] === null) {
                $row['children'] = [];
                $items[(int) $row['id']] = $row;
            }
        }
        foreach ($rows as $row) {
            if ($row['parent_id'] !== null && isset($items[(int) $row['parent_id']])) {
                $items[(int) $row['parent_id']]['children'][] = $row;
            }
        }

        return view('admin/appearance/navigation', [
            'title' => 'Menu Navigasi',
            'items' => array_values($items),
            'migrationRequired' => false,
        ]);
    }

    public function create()
    {
        if (! $this->navigationTableExists()) {
            return redirect()->to('/admin/navigation')->with('error', 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        return view('admin/appearance/navigation_form', [
            'title' => 'Tambah Menu',
            'item' => null,
            'parentOptions' => $this->parentOptions(),
        ]);
    }

    public function edit(int $id)
    {
        if (! $this->navigationTableExists()) {
            return redirect()->to('/admin/navigation')->with('error', 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $item = db_connect()->table('navigation_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('admin/appearance/navigation_form', [
            'title' => 'Ubah Menu',
            'item' => $item,
            'parentOptions' => $this->parentOptions($id),
        ]);
    }

    public function store()
    {
        if (! $this->navigationTableExists()) {
            return redirect()->to('/admin/navigation')->with('error', 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        if (! $this->validateItem()) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if (! $this->publishAllowed()) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan menu.');
        }

        $data = $this->itemData();
        $data['created_at'] = date('Y-m-d H:i:s');
        if (! db_connect()->table('navigation_items')->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Menu tidak dapat disimpan.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'navigation_item_created', 'navigation', 'Menambahkan menu: ' . $data['label']);

        return redirect()->to('/admin/navigation')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        if (! $this->navigationTableExists()) {
            return redirect()->to('/admin/navigation')->with('error', 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $db = db_connect();
        $item = $db->table('navigation_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $this->validateItem($id)) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if (! $this->publishAllowed()) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan menu.');
        }

        $data = $this->itemData();
        $data['updated_at'] = date('Y-m-d H:i:s');
        if (! $db->table('navigation_items')->where('id', $id)->update($data)) {
            return redirect()->back()->withInput()->with('error', 'Perubahan menu tidak dapat disimpan.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'navigation_item_updated', 'navigation', 'Memperbarui menu: ' . $data['label']);

        return redirect()->to('/admin/navigation')->with('success', 'Menu berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (! $this->navigationTableExists()) {
            return redirect()->to('/admin/navigation')->with('error', 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $db = db_connect();
        $item = $db->table('navigation_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return redirect()->to('/admin/navigation')->with('error', 'Menu tidak ditemukan.');
        }

        $children = $db->table('navigation_items')->where('parent_id', $id)->countAllResults();
        $db->transBegin();
        if ($children > 0 && ! $db->table('navigation_items')->where('parent_id', $id)->delete()) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Submenu tidak dapat dihapus.');
        }
        if (! $db->table('navigation_items')->where('id', $id)->delete() || ! $db->transStatus()) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Menu tidak dapat dihapus.');
        }
        $db->transCommit();

        (new ActivityLogModel())->record(
            (int) session('userId'),
            'navigation_item_deleted',
            'navigation',
            'Menghapus menu: ' . $item['label'] . ($children > 0 ? ' beserta ' . $children . ' submenu' : '')
        );

        return redirect()->to('/admin/navigation')->with('success', 'Menu berhasil dihapus.');
    }

    private function validateItem(?int $id = null): bool
    {
        if (! $this->validate([
            'label' => 'required|max_length[100]',
            'url' => 'required|max_length[500]',
            'parent_id' => 'permit_empty|integer|greater_than_equal_to[0]',
            'sort_order' => 'permit_empty|integer|greater_than_equal_to[0]',
            'status' => 'required|in_list[draft,publish]',
        ])) {
            return false;
        }

        $url = trim((string) $this->request->getPost('url'));
        if (! $this->isSafeUrl($url)) {
            $this->validator->setError('url', 'Gunakan path internal, tautan HTTPS, atau anchor seperti #kontak.');

            return false;
        }

        $parentId = (int) $this->request->getPost('parent_id');
        if ($parentId > 0) {
            $parent = db_connect()->table('navigation_items')
                ->where('id', $parentId)
                ->where('parent_id', null)
                ->get()
                ->getRowArray();
            if (! $parent || $parentId === $id) {
                $this->validator->setError('parent_id', 'Pilih menu induk tingkat atas yang tersedia.');

                return false;
            }
            if ($id !== null && db_connect()->table('navigation_items')->where('parent_id', $id)->countAllResults() > 0) {
                $this->validator->setError('parent_id', 'Menu yang memiliki submenu tidak dapat dijadikan submenu.');

                return false;
            }
        }

        return true;
    }

    private function parentOptions(?int $excludeId = null): array
    {
        $query = db_connect()->table('navigation_items')
            ->where('parent_id', null)
            ->orderBy('sort_order')
            ->orderBy('label');
        if ($excludeId !== null) {
            $query->where('id !=', $excludeId);
        }

        return $query->get()->getResultArray();
    }

    private function isSafeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\'"<>\\\\()]/', $url)) {
            return false;
        }
        if (preg_match('#^/(?!/)[A-Za-z0-9/_?=&%.-]*$#', $url) || preg_match('/^#(?:[A-Za-z0-9_-]+)?$/', $url)) {
            return true;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ! empty($parts['host'])
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }

    private function publishAllowed(): bool
    {
        return $this->request->getPost('status') !== 'publish' || can('navigation.publish');
    }

    private function itemData(): array
    {
        return [
            'label' => trim((string) $this->request->getPost('label')),
            'url' => trim((string) $this->request->getPost('url')),
            'parent_id' => (int) $this->request->getPost('parent_id') > 0 ? (int) $this->request->getPost('parent_id') : null,
            'target_blank' => $this->request->getPost('target_blank') === '1' ? 1 : 0,
            'sort_order' => max(0, (int) $this->request->getPost('sort_order')),
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validationMessage(): string
    {
        $errors = $this->validator->getErrors();

        return $errors === [] ? 'Periksa kembali data menu.' : (string) reset($errors);
    }

    private function navigationTableExists(): bool
    {
        return db_connect()->tableExists('navigation_items');
    }
}
