<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class SchoolServices extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $items = $db->tableExists('school_services')
            ? $db->table('school_services')->orderBy('sort_order')->orderBy('id')->get()->getResultArray()
            : [];

        return view('admin/services/index', [
            'title' => 'Card Layanan',
            'items' => $items,
            'migrationRequired' => ! $db->tableExists('school_services'),
        ]);
    }

    public function create()
    {
        return view('admin/services/form', [
            'title' => 'Tambah Card Layanan',
            'item' => null,
        ]);
    }

    public function store()
    {
        if (! $this->validateService()) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if (! $this->publishAllowed()) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan card layanan.');
        }
        if (db_connect()->table('school_services')->countAllResults() >= 8) {
            return redirect()->back()->withInput()->with('error', 'Maksimal 8 card layanan dapat dibuat agar tata letak tetap 2 baris × 4 kolom.');
        }

        $data = $this->serviceData();
        $data['created_at'] = date('Y-m-d H:i:s');
        if (! db_connect()->table('school_services')->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Card layanan gagal disimpan.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'service_created', 'services', 'Menambahkan card layanan: ' . $data['title']);

        return redirect()->to(base_url('admin/services'))->with('success', 'Card layanan berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $item = db_connect()->table('school_services')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('admin/services/form', [
            'title' => 'Ubah Card Layanan',
            'item' => $item,
        ]);
    }

    public function update(int $id)
    {
        $db = db_connect();
        if (! $db->table('school_services')->where('id', $id)->countAllResults()) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $this->validateService()) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if (! $this->publishAllowed()) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan card layanan.');
        }

        $data = $this->serviceData();
        $data['updated_at'] = date('Y-m-d H:i:s');
        if (! $db->table('school_services')->where('id', $id)->update($data)) {
            return redirect()->back()->withInput()->with('error', 'Card layanan gagal diperbarui.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'service_updated', 'services', 'Memperbarui card layanan: ' . $data['title']);

        return redirect()->to(base_url('admin/services'))->with('success', 'Card layanan berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $item = $db->table('school_services')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return redirect()->to(base_url('admin/services'))->with('error', 'Card layanan tidak ditemukan.');
        }
        if (! $db->table('school_services')->where('id', $id)->delete()) {
            return redirect()->to(base_url('admin/services'))->with('error', 'Card layanan gagal dihapus.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'service_deleted', 'services', 'Menghapus card layanan: ' . $item['title']);

        return redirect()->to(base_url('admin/services'))->with('success', 'Card layanan berhasil dihapus.');
    }

    private function validateService(): bool
    {
        if (! $this->validate([
            'title' => 'required|max_length[100]',
            'description' => 'required|max_length[255]',
            'url' => 'required|max_length[500]|valid_url',
            'icon' => 'required|max_length[500]',
            'color' => 'required|max_length[7]|regex_match[/^#[0-9A-Fa-f]{6}$/]',
            'sort_order' => 'permit_empty|integer|greater_than_equal_to[0]',
            'status' => 'required|in_list[draft,publish]',
        ])) {
            return false;
        }

        if (! $this->isValidServiceIcon(trim((string) $this->request->getPost('icon')))) {
            $this->validator->setError('icon', 'Ikon harus berupa kelas Bootstrap Icons, URL PNG/SVG, atau path gambar di folder assets.');

            return false;
        }

        return true;
    }

    private function isValidServiceIcon(string $icon): bool
    {
        if (preg_match('/^bi-[a-z0-9-]+$/', $icon) === 1) {
            return true;
        }

        $path = parse_url($icon, PHP_URL_PATH);
        if (! is_string($path) || preg_match('/\.(png|svg)$/i', $path) !== 1) {
            return false;
        }

        $scheme = parse_url($icon, PHP_URL_SCHEME);
        if ($scheme !== null) {
            return in_array(strtolower((string) $scheme), ['http', 'https'], true)
                && filter_var($icon, FILTER_VALIDATE_URL) !== false;
        }

        $relativePath = ltrim($path, '/');

        return str_starts_with($relativePath, 'assets/')
            && ! in_array('..', explode('/', $relativePath), true);
    }

    private function serviceData(): array
    {
        return [
            'title' => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'url' => trim((string) $this->request->getPost('url')),
            'icon' => trim((string) $this->request->getPost('icon')),
            'color' => strtoupper(trim((string) $this->request->getPost('color'))),
            'sort_order' => max(0, (int) $this->request->getPost('sort_order')),
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validationMessage(): string
    {
        $errors = $this->validator->getErrors();

        return $errors === [] ? 'Periksa kembali data card layanan.' : (string) reset($errors);
    }

    private function publishAllowed(): bool
    {
        return $this->request->getPost('status') !== 'publish' || can('services.publish');
    }
}
