<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

class SeoAnalytics extends BaseController
{
    private const SETTINGS = [
        'seo_site_title',
        'seo_site_description',
        'seo_keywords',
        'seo_google_verification',
        'seo_bing_verification',
        'seo_robots',
        'seo_og_image',
        'seo_schema_enabled',
    ];

    public function index()
    {
        $from = (string) $this->request->getGet('dari');
        $to = (string) $this->request->getGet('sampai');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            $from = date('Y-m-d', strtotime('-29 days'));
            $to = date('Y-m-d');
        }

        return view('admin/seo/index', [
            'title' => 'SEO & Analitik',
            'from' => $from,
            'to' => $to,
            'settings' => $this->seoSettings(),
            'analytics' => $this->analytics($from, $to),
            'audit' => $this->audit(),
        ]);
    }

    public function update()
    {
        if (! $this->validate([
            'seo_site_title' => 'permit_empty|max_length[70]',
            'seo_site_description' => 'permit_empty|max_length[170]',
            'seo_keywords' => 'permit_empty|max_length[255]',
            'seo_google_verification' => 'permit_empty|max_length[255]',
            'seo_bing_verification' => 'permit_empty|max_length[255]',
            'seo_robots' => 'required',
            'seo_og_image' => 'permit_empty|max_length[500]',
            'seo_schema_enabled' => 'permit_empty|in_list[0,1]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Pengaturan SEO tidak valid.');
        }

        $robots = (string) $this->request->getPost('seo_robots');
        if (! in_array($robots, ['index,follow', 'noindex,follow', 'index,nofollow', 'noindex,nofollow'], true)) {
            return redirect()->back()->withInput()->with('error', 'Direktif robots tidak valid.');
        }

        $db = db_connect();
        if (! $db->tableExists('settings')) {
            return redirect()->back()->with('error', 'Tabel pengaturan belum tersedia.');
        }

        $values = [
            'seo_site_title' => trim((string) $this->request->getPost('seo_site_title')),
            'seo_site_description' => trim((string) $this->request->getPost('seo_site_description')),
            'seo_keywords' => trim((string) $this->request->getPost('seo_keywords')),
            'seo_google_verification' => trim((string) $this->request->getPost('seo_google_verification')),
            'seo_bing_verification' => trim((string) $this->request->getPost('seo_bing_verification')),
            'seo_robots' => $robots,
            'seo_og_image' => trim((string) $this->request->getPost('seo_og_image')),
            'seo_schema_enabled' => $this->request->getPost('seo_schema_enabled') === '1' ? '1' : '0',
        ];

        $db->transBegin();
        foreach ($values as $key => $value) {
            $exists = $db->table('settings')->where('setting_key', $key)->countAllResults() > 0;
            $data = [
                'setting_group' => 'seo',
                'setting_key' => $key,
                'setting_value' => $value,
                'updated_at' => date('Y-m-d H:i:s'),
            ];
            $saved = $exists
                ? $db->table('settings')->where('setting_key', $key)->update($data)
                : $db->table('settings')->insert($data);
            if (! $saved || ! $db->transStatus()) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Pengaturan SEO gagal disimpan.');
            }
        }
        $db->transCommit();

        (new ActivityLogModel())->record((int) session('userId'), 'seo_settings_updated', 'seo', 'Memperbarui pengaturan SEO');

        return redirect()->to(base_url('admin/seo-analitik'))->with('success', 'Pengaturan SEO berhasil disimpan.');
    }

    private function seoSettings(): array
    {
        $defaults = [
            'seo_site_title' => 'SMK SMTI Banda Aceh',
            'seo_site_description' => 'SMK SMTI Banda Aceh membekali siswa dengan kompetensi teknologi industri dan pengalaman praktik nyata.',
            'seo_keywords' => 'SMK SMTI Banda Aceh, sekolah industri, teknologi industri',
            'seo_google_verification' => '',
            'seo_bing_verification' => '',
            'seo_robots' => 'index,follow',
            'seo_og_image' => '',
            'seo_schema_enabled' => '1',
        ];
        $db = db_connect();
        if (! $db->tableExists('settings')) {
            return $defaults;
        }

        $rows = $db->table('settings')->select('setting_key, setting_value')
            ->whereIn('setting_key', self::SETTINGS)->get()->getResultArray();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = (string) $row['setting_value'];
        }

        return $defaults;
    }

    private function analytics(string $from, string $to): array
    {
        $db = db_connect();
        $empty = [
            'users' => 0,
            'sessions' => 0,
            'pageviews' => 0,
            'new_users' => 0,
            'returning_users' => 0,
        ];
        if (! $db->tableExists('website_analytics')) {
            return [
                'current' => $empty,
                'previous' => $empty,
                'sources' => [],
                'devices' => [],
                'browsers' => [],
                'top_pages' => [],
                'daily' => [],
                'available' => false,
            ];
        }

        $start = new \DateTimeImmutable($from);
        $end = new \DateTimeImmutable($to);
        $days = (int) $start->diff($end)->days + 1;
        $previousTo = $start->modify('-1 day');
        $previousFrom = $previousTo->modify('-' . ($days - 1) . ' days');
        $ranges = [
            'current' => [$from . ' 00:00:00', $to . ' 23:59:59'],
            'previous' => [$previousFrom->format('Y-m-d 00:00:00'), $previousTo->format('Y-m-d 23:59:59')],
        ];

        $summary = static function (array $range) use ($db): array {
            $row = $db->table('website_analytics')
                ->select('COUNT(*) AS pageviews, COUNT(DISTINCT visitor_hash) AS users, COUNT(DISTINCT session_hash) AS sessions')
                ->where('viewed_at >=', $range[0])->where('viewed_at <=', $range[1])
                ->get()->getRowArray();

            return [
                'users' => (int) ($row['users'] ?? 0),
                'sessions' => (int) ($row['sessions'] ?? 0),
                'pageviews' => (int) ($row['pageviews'] ?? 0),
                'new_users' => 0,
                'returning_users' => 0,
            ];
        };

        $current = $summary($ranges['current']);
        $previous = $summary($ranges['previous']);
        $visitors = $db->table('website_analytics')
            ->select('visitor_hash, MIN(viewed_at) AS first_seen')
            ->where('viewed_at >=', $ranges['current'][0])->where('viewed_at <=', $ranges['current'][1])
            ->groupBy('visitor_hash')->get()->getResultArray();
        foreach ($visitors as $visitor) {
            if ($visitor['first_seen'] >= $ranges['current'][0]) {
                $current['new_users']++;
            } else {
                $current['returning_users']++;
            }
        }

        $grouped = static fn (string $field): array => $db->table('website_analytics')
            ->select("$field AS label, COUNT(DISTINCT session_hash) AS total")
            ->where('viewed_at >=', $ranges['current'][0])->where('viewed_at <=', $ranges['current'][1])
            ->groupBy($field)->orderBy('total', 'DESC')->get()->getResultArray();

        $topPages = $db->table('website_analytics')
            ->select('path, COUNT(*) AS pageviews, COUNT(DISTINCT visitor_hash) AS users')
            ->where('viewed_at >=', $ranges['current'][0])->where('viewed_at <=', $ranges['current'][1])
            ->groupBy('path')->orderBy('pageviews', 'DESC')->limit(10)->get()->getResultArray();

        $dailyRows = $db->table('website_analytics')
            ->select('DATE(viewed_at) AS day, COUNT(*) AS pageviews, COUNT(DISTINCT visitor_hash) AS users')
            ->where('viewed_at >=', $ranges['current'][0])->where('viewed_at <=', $ranges['current'][1])
            ->groupBy('day')->orderBy('day')->get()->getResultArray();
        $daily = [];
        $cursor = $start;
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m-d');
            $row = array_values(array_filter($dailyRows, static fn (array $item): bool => $item['day'] === $key))[0] ?? null;
            $daily[] = ['day' => $key, 'pageviews' => (int) ($row['pageviews'] ?? 0), 'users' => (int) ($row['users'] ?? 0)];
            $cursor = $cursor->modify('+1 day');
        }

        return [
            'current' => $current,
            'previous' => $previous,
            'sources' => $grouped('traffic_source'),
            'devices' => $grouped('device'),
            'browsers' => $grouped('browser'),
            'top_pages' => $topPages,
            'daily' => $daily,
            'available' => true,
        ];
    }

    private function audit(): array
    {
        $db = db_connect();
        $items = [];
        foreach (['pages' => 'Halaman', 'posts' => 'Berita'] as $table => $label) {
            if (! $db->tableExists($table)) {
                continue;
            }
            $fields = $db->getFieldNames($table);
            $query = $db->table($table)->select('id, title, slug')
                ->where('status', 'publish');
            foreach (['seo_title', 'seo_description', 'canonical_url', 'robots_index'] as $field) {
                if (in_array($field, $fields, true)) {
                    $query->select($field);
                }
            }
            if (in_array('trashed_at', $fields, true)) {
                $query->where('trashed_at', null);
            }
            $rows = $query->get()->getResultArray();
            foreach ($rows as $row) {
                $issues = [];
                $seoTitle = trim((string) ($row['seo_title'] ?? ''));
                $seoDescription = trim((string) ($row['seo_description'] ?? ''));
                if ($seoTitle === '') {
                    $issues[] = 'Judul SEO belum diisi';
                } elseif (mb_strlen($seoTitle) > 70) {
                    $issues[] = 'Judul SEO lebih dari 70 karakter';
                }
                if ($seoDescription === '') {
                    $issues[] = 'Deskripsi SEO belum diisi';
                } elseif (mb_strlen($seoDescription) > 170) {
                    $issues[] = 'Deskripsi SEO lebih dari 170 karakter';
                }
                if ((int) ($row['robots_index'] ?? 1) !== 1) {
                    $issues[] = 'Halaman disetel noindex';
                }
                if ($issues !== []) {
                    $items[] = [
                        'type' => $label,
                        'title' => (string) $row['title'],
                        'url' => $table === 'posts' ? base_url('berita/' . $row['slug']) : base_url($row['slug']),
                        'issues' => $issues,
                    ];
                }
            }
        }

        $published = $db->tableExists('pages') ? $db->table('pages')->where('status', 'publish')->countAllResults() : 0;
        $published += $db->tableExists('posts') ? $db->table('posts')->where('status', 'publish')->countAllResults() : 0;

        return [
            'items' => $items,
            'published' => $published,
            'issues' => count($items),
            'sitemap' => base_url('sitemap.xml'),
            'robots' => base_url('robots.txt'),
        ];
    }
}
