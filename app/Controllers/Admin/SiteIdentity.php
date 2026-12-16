<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

class SiteIdentity extends BaseController
{
    private const DEFAULTS = [
        'school_name' => 'SMK SMTI',
        'location_name' => 'BANDA ACEH',
        'logo_mark' => 'SMTI',
        'logo_image_url' => '/uploads/media/df3a0ddc952cda533b618b72621fb176.webp',
        'logo_secondary_image_url' => '/uploads/media/808b7b81505197fc4f62a3203344ef1f.webp',
        'primary_color' => '#003366',
        'accent_color' => '#009b4d',
    ];

    public function index()
    {
        return view('admin/appearance/identity', [
            'title' => 'Identitas Visual',
            'identity' => $this->identity(),
        ]);
    }

    public function update()
    {
        if (! db_connect()->tableExists('settings')) {
            return redirect()->back()->withInput()->with('error', 'Tabel pengaturan belum tersedia. Jalankan migrasi database terlebih dahulu.');
        }

        $identity = [];
        foreach (['school_name' => 100, 'location_name' => 80, 'logo_mark' => 12] as $key => $maxLength) {
            $value = trim((string) $this->request->getPost($key));
            if ($value === '' || mb_strlen($value) > $maxLength) {
                return redirect()->back()->withInput()->with('error', 'Nama sekolah, lokasi, dan teks logo harus diisi sesuai batas karakter.');
            }
            $identity[$key] = $value;
        }

        foreach (['logo_image_url', 'logo_secondary_image_url'] as $key) {
            $logoUrl = trim((string) $this->request->getPost($key));
            if (mb_strlen($logoUrl) > 500 || ($logoUrl !== '' && ! $this->isSafeImageUrl($logoUrl))) {
                return redirect()->back()->withInput()->with('error', 'Logo harus berupa URL HTTPS atau path gambar di /uploads/media/.');
            }
            $identity[$key] = $logoUrl;
        }

        foreach (['primary_color', 'accent_color'] as $key) {
            $value = trim((string) $this->request->getPost($key));
            if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
                return redirect()->back()->withInput()->with('error', 'Warna harus menggunakan format HEX, misalnya #003366.');
            }
            $identity[$key] = strtoupper($value);
        }

        $db = db_connect();
        $db->transBegin();
        foreach ($identity as $key => $value) {
            $exists = $db->table('settings')->select('id')->where('setting_key', $key)->get()->getRowArray();
            $data = [
                'setting_group' => 'identity',
                'setting_key' => $key,
                'setting_value' => $value,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            $saved = $exists
                ? $db->table('settings')->where('setting_key', $key)->update($data)
                : $db->table('settings')->insert($data);
            if (! $saved || ! $db->transStatus()) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Pengaturan identitas visual gagal disimpan.');
            }
        }
        $db->transCommit();

        (new ActivityLogModel())->record((int) session('userId'), 'site_identity_updated', 'appearance', 'Memperbarui identitas visual website');

        return redirect()->to('/admin/appearance/identity')->with('success', 'Identitas visual berhasil diperbarui.');
    }

    private function identity(): array
    {
        $identity = self::DEFAULTS;
        $db = db_connect();
        if ($db->tableExists('settings')) {
            $rows = $db->table('settings')
                ->select('setting_key, setting_value')
                ->whereIn('setting_key', array_keys(self::DEFAULTS))
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $identity[$row['setting_key']] = (string) $row['setting_value'];
            }
        }
        foreach (['logo_image_url', 'logo_secondary_image_url'] as $key) {
            if ($identity[$key] === '') {
                $identity[$key] = self::DEFAULTS[$key];
            }
        }

        return $identity;
    }

    private function isSafeImageUrl(string $url): bool
    {
        if (preg_match('/[\x00-\x20\'"<>\\\\()]/', $url)) {
            return false;
        }
        if (preg_match('#^/uploads/media/[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $url)) {
            return true;
        }
        $parts = parse_url($url);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ! empty($parts['host'])
            && ! isset($parts['user'], $parts['pass']);
    }
}
