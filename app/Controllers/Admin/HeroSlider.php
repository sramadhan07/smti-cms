<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class HeroSlider extends BaseController
{
    public function index()
    {
        $slides = db_connect()->table('hero_slides')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->getResultArray();

        return view('admin/appearance/slides', ['title' => 'Hero Slider', 'slides' => $slides]);
    }

    public function create()
    {
        return view('admin/appearance/slide_form', ['title' => 'Tambah Slide', 'slide' => null]);
    }

    public function edit(int $id)
    {
        $slide = db_connect()->table('hero_slides')->where('id', $id)->get()->getRowArray();
        if (! $slide) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('admin/appearance/slide_form', ['title' => 'Ubah Slide', 'slide' => $slide]);
    }

    public function store()
    {
        if (! $this->validateSlide()) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if ($this->request->getPost('status') === 'publish' && ! can('appearance.publish')) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan slide.');
        }

        $data = $this->slideData();
        $data['created_at'] = date('Y-m-d H:i:s');
        if (! db_connect()->table('hero_slides')->insert($data)) {
            return redirect()->back()->withInput()->with('error', 'Slide tidak dapat disimpan.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'hero_slide_created', 'appearance', 'Menambahkan slide: ' . $data['title_line1']);

        return redirect()->to('/admin/appearance/slides')->with('success', 'Slide berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $db = db_connect();
        $slide = $db->table('hero_slides')->where('id', $id)->get()->getRowArray();
        if (! $slide) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $this->validateSlide()) {
            return redirect()->back()->withInput()->with('error', $this->validationMessage());
        }
        if ($this->request->getPost('status') === 'publish' && ! can('appearance.publish')) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak memiliki izin untuk memublikasikan slide.');
        }

        $data = $this->slideData();
        $data['updated_at'] = date('Y-m-d H:i:s');
        if (! $db->table('hero_slides')->where('id', $id)->update($data)) {
            return redirect()->back()->withInput()->with('error', 'Perubahan slide tidak dapat disimpan.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'hero_slide_updated', 'appearance', 'Memperbarui slide: ' . $data['title_line1']);

        return redirect()->to('/admin/appearance/slides')->with('success', 'Perubahan slide berhasil disimpan.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $slide = $db->table('hero_slides')->where('id', $id)->get()->getRowArray();
        if (! $slide) {
            return redirect()->to('/admin/appearance/slides')->with('error', 'Slide tidak ditemukan.');
        }
        if (! $db->table('hero_slides')->where('id', $id)->delete()) {
            return redirect()->back()->with('error', 'Slide tidak dapat dihapus.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'hero_slide_deleted', 'appearance', 'Menghapus slide: ' . $slide['title_line1']);

        return redirect()->to('/admin/appearance/slides')->with('success', 'Slide berhasil dihapus.');
    }

    private function validateSlide(): bool
    {
        $rules = [
            'badge' => 'permit_empty|max_length[100]',
            'title_line1' => 'permit_empty|max_length[150]',
            'title_line2' => 'permit_empty|max_length[150]',
            'description' => 'permit_empty|max_length[2000]',
            'button1_text' => 'permit_empty|max_length[80]',
            'button1_url' => 'permit_empty|max_length[500]',
            'button2_text' => 'permit_empty|max_length[80]',
            'button2_url' => 'permit_empty|max_length[500]',
            'image_url' => 'permit_empty|max_length[500]',
            'sort_order' => 'permit_empty|integer|greater_than_equal_to[0]',
            'status' => 'required|in_list[draft,publish]',
        ];
        if (! $this->validate($rules)) {
            return false;
        }

        $imageUrl = trim((string) $this->request->getPost('image_url'));
        if ($imageUrl !== '' && ! $this->isSafeUrl($imageUrl, true)) {
            $this->validator->setError('image_url', 'Gunakan URL HTTPS atau path gambar dari /uploads/media/.');

            return false;
        }
        foreach (['button1_url', 'button2_url'] as $field) {
            $url = trim((string) $this->request->getPost($field));
            if ($url !== '' && ! $this->isSafeUrl($url)) {
                $this->validator->setError($field, 'Tautan harus berupa alamat HTTPS atau path internal yang valid.');

                return false;
            }
        }

        return true;
    }

    private function isSafeUrl(string $url, bool $image = false): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\'"<>\\\\()]/', $url)) {
            return false;
        }
        if ($image && preg_match('#^/uploads/media/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $url)) {
            return true;
        }
        if (! $image && (preg_match('#^/(?!/)[A-Za-z0-9/_?=&%.-]*$#', $url) || preg_match('/^#[A-Za-z0-9_-]+$/', $url))) {
            return true;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ! empty($parts['host'])
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }

    private function slideData(): array
    {
        $value = fn (string $field): string => trim((string) $this->request->getPost($field));
        $buttonUrl = static fn (string $url): ?string => $url === '' ? null : $url;

        return [
            'badge' => $value('badge'),
            'title_line1' => $value('title_line1'),
            'title_line2' => $value('title_line2'),
            'description' => $value('description'),
            'button1_text' => $value('button1_text') ?: null,
            'button1_url' => $buttonUrl($value('button1_url')),
            'button2_text' => $value('button2_text') ?: null,
            'button2_url' => $buttonUrl($value('button2_url')),
            'image_url' => $value('image_url'),
            'sort_order' => max(0, (int) $this->request->getPost('sort_order')),
            'status' => $value('status'),
        ];
    }

    private function validationMessage(): string
    {
        $errors = $this->validator->getErrors();

        return $errors === [] ? 'Periksa kembali data slide.' : (string) reset($errors);
    }
}
