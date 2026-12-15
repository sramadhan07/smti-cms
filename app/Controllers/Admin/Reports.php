<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;

/**
 * Laporan website (Word & PDF):
 *  - pengelolaan : laporan pengelolaan website lengkap
 *  - kip         : laporan Keterbukaan Informasi Publik (UU No. 14 Tahun 2008)
 */
class Reports extends BaseController
{
    private const TYPES = [
        'pengelolaan' => 'Laporan Pengelolaan dan Statistik Website',
        'kip'         => 'Laporan Keterbukaan Informasi Publik',
    ];

    public function index()
    {
        return view('admin/reports/index', [
            'title' => 'Laporan Website',
            'types' => self::TYPES,
            'pdf'   => class_exists(\Dompdf\Dompdf::class),
            'from'  => date('Y-m-01'),
            'to'    => date('Y-m-d'),
        ]);
    }

    public function download()
    {
        $type   = (string) $this->request->getPost('jenis');
        $format = (string) $this->request->getPost('format');
        $from   = (string) $this->request->getPost('dari');
        $to     = (string) $this->request->getPost('sampai');

        if (! isset(self::TYPES[$type]) || ! in_array($format, ['pdf', 'word'], true)) {
            return redirect()->to(base_url('admin/laporan'))->with('error', 'Pilihan laporan tidak valid.');
        }
        $re = '/^\d{4}-\d{2}-\d{2}$/';
        if (! preg_match($re, $from) || ! preg_match($re, $to) || $from > $to) {
            return redirect()->to(base_url('admin/laporan'))->with('error', 'Periode tanggal tidak valid.');
        }

        helper('site');
        $data  = $this->collect($from, $to);
        $data['manual'] = $this->collectManualInput();
        $data['manual']['stats'] = $this->collectWebsiteAnalytics($from, $to);
        $data['manual']['identity']['comparison_period'] = $this->comparisonPeriod($from, $to);
        $title = self::TYPES[$type];
        $body  = view('admin/reports/' . $type, $data);
        $name  = 'laporan-' . $type . '-' . date('Ymd-His');

        (new ActivityLogModel())->record((int) session('userId'), 'report_generated', 'reports', "Membuat $title ($format) periode $from s/d $to");

        if ($format === 'word') {
            return $this->response
                ->setHeader('Content-Type', 'application/msword; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '.doc"')
                ->setBody($this->wrap($title, $body, true));
        }

        if (class_exists(\Dompdf\Dompdf::class)) {
            $opt = new \Dompdf\Options();
            $opt->set('defaultFont', 'DejaVu Sans');
            $opt->set('isRemoteEnabled', false);
            $pdf = new \Dompdf\Dompdf($opt);
            $pdf->loadHtml($this->wrap($title, $body, false), 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            $canvas = $pdf->getCanvas();
            $canvas->page_text(500, 815, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', null, 8, [0.4, 0.4, 0.4]);

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '.pdf"')
                ->setBody($pdf->output());
        }

        // Cadangan bila Dompdf belum terpasang: halaman cetak (Simpan sebagai PDF di browser)
        return $this->response->setBody(
            str_replace('</body>', '<script>window.onload=function(){window.print()}</script></body>', $this->wrap($title, $body, false))
        );
    }

    private function wrap(string $title, string $body, bool $word): string
    {
        $ns = $word ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"' : '';
        $wd = $word ? '<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->' : '';

        return '<!DOCTYPE html><html' . $ns . '><head><meta charset="utf-8"><title>' . esc($title) . '</title>' . $wd . '<style>
            @page{size:A4;margin:2cm 2cm 2.2cm 2cm}
            body{font-family:"DejaVu Sans",Arial,sans-serif;font-size:10.5pt;color:#222;line-height:1.45}
            h1{font-size:16pt;text-align:center;margin:0 0 2px} h2{font-size:12pt;margin:18px 0 6px;color:#003366;border-bottom:1px solid #003366;padding-bottom:2px}
            h3{font-size:10.5pt;margin:10px 0 4px} .center{text-align:center} .muted{color:#666;font-size:9pt}
            table{border-collapse:collapse;width:100%;margin:6px 0 10px} th,td{border:1px solid #888;padding:4px 6px;font-size:9.5pt;vertical-align:top}
            th{background:#e8eef5;text-align:left} td.n,th.n{text-align:right;width:70px}
            .kop{border-bottom:3px double #000;padding-bottom:6px;margin-bottom:12px}
            .ttd{width:100%;margin-top:30px} .ttd td{border:0;width:50%;text-align:center}
        </style></head><body>' . $body . '</body></html>';
    }

    private function count(string $table, array $where = [], ?string $dateCol = null, ?array $range = null): int
    {
        $db = db_connect();
        if (! $db->tableExists($table)) {
            return 0;
        }
        $b = $db->table($table);
        foreach ($where as $k => $v) {
            $b->where($k, $v);
        }
        if ($dateCol && $range) {
            $b->where("$dateCol >=", $range[0])->where("$dateCol <=", $range[1]);
        }

        return (int) $b->countAllResults();
    }

    private function collect(string $from, string $to): array
    {
        $db    = db_connect();
        $range = [$from . ' 00:00:00', $to . ' 23:59:59'];

        $identity = ['school_name' => 'SMK SMTI', 'location_name' => 'BANDA ACEH'];
        if ($db->tableExists('settings')) {
            foreach ($db->table('settings')->select('setting_key, setting_value')->whereIn('setting_key', array_keys($identity))->get()->getResultArray() as $r) {
                if (trim((string) $r['setting_value']) !== '') {
                    $identity[$r['setting_key']] = $r['setting_value'];
                }
            }
        }

        $q = static fn (string $sql, array $p = []) => $db->query($sql, $p)->getResultArray();

        $postsByCat = $q("SELECT COALESCE(c.name,'Tanpa kategori') name, COUNT(*) total FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE p.trashed_at IS NULL AND p.status = 'publish' GROUP BY name ORDER BY total DESC");
        $topPosts   = $db->fieldExists('view_count', 'posts')
            ? $q("SELECT title, view_count, published_at FROM posts WHERE status='publish' AND trashed_at IS NULL ORDER BY view_count DESC LIMIT 5")
            : [];

        return [
            'identity' => $identity,
            'from'     => $from,
            'to'       => $to,
            'printed'  => date('Y-m-d H:i:s'),
            'author'   => (string) (session('name') ?? session('username') ?? 'Administrator'),
            'url'      => rtrim(base_url(), '/'),
            'stat'     => [
                'posts_publish' => $this->count('posts', ['status' => 'publish', 'trashed_at' => null]),
                'posts_draft'   => $this->count('posts', ['status' => 'draft', 'trashed_at' => null]),
                'posts_trash'   => (int) $db->query('SELECT COUNT(*) c FROM posts WHERE trashed_at IS NOT NULL')->getRow()->c,
                'posts_new'     => $this->count('posts', [], 'created_at', $range),
                'posts_updated' => (int) $db->query(
                    'SELECT COUNT(*) c FROM posts WHERE updated_at BETWEEN ? AND ? AND (created_at IS NULL OR updated_at > created_at)',
                    $range
                )->getRow()->c,
                'pages_publish' => $this->count('pages', ['status' => 'publish', 'trashed_at' => null]),
                'pages_draft'   => $this->count('pages', ['status' => 'draft', 'trashed_at' => null]),
                'pages_new'     => $this->count('pages', [], 'created_at', $range),
                'pages_updated' => (int) $db->query(
                    'SELECT COUNT(*) c FROM pages WHERE updated_at BETWEEN ? AND ? AND (created_at IS NULL OR updated_at > created_at)',
                    $range
                )->getRow()->c,
                'categories'    => $this->count('categories'),
                'tags'          => $this->count('tags'),
                'media'         => $this->count('media_assets'),
                'media_new'     => $this->count('media_assets', [], 'created_at', $range),
                'albums'        => $this->count('gallery_albums'),
                'slides'        => $this->count('hero_slides'),
                'menu'          => $this->count('navigation_items'),
                'staff'         => $this->count('staff_directory'),
                'msg_total'     => $this->count('messages'),
                'msg_period'    => $this->count('messages', [], 'created_at', $range),
                'msg_new'       => $this->count('messages', ['status' => 'new']),
                'users'         => $this->count('users'),
                'users_active'  => $this->count('users', ['status' => 'active']),
                'logins'        => $this->count('activity_logs', ['action' => 'login'], 'created_at', $range),
                'activities'    => $this->count('activity_logs', [], 'created_at', $range),
            ],
            'postsByCat' => $postsByCat,
            'topPosts'   => $topPosts,
            'users'      => $q("SELECT u.name, u.username, u.status, u.last_login, GROUP_CONCAT(r.name SEPARATOR ', ') roles FROM users u LEFT JOIN user_roles ur ON ur.user_id = u.id LEFT JOIN roles r ON r.id = ur.role_id GROUP BY u.id ORDER BY u.name"),
            'byModule'   => $q('SELECT COALESCE(module,\'lainnya\') module, COUNT(*) total FROM activity_logs WHERE created_at BETWEEN ? AND ? GROUP BY module ORDER BY total DESC', $range),
            'byUser'     => $q('SELECT COALESCE(u.name,\'Sistem\') name, COUNT(*) total FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.created_at BETWEEN ? AND ? GROUP BY name ORDER BY total DESC LIMIT 10', $range),
            'logs'       => $q('SELECT l.created_at, l.action, l.module, l.description, u.name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.created_at BETWEEN ? AND ? ORDER BY l.id DESC LIMIT 40', $range),
            'newPosts'   => $q('SELECT title, status, created_at FROM posts WHERE trashed_at IS NULL AND created_at BETWEEN ? AND ? ORDER BY created_at DESC LIMIT 50', $range),
            // Daftar informasi publik (untuk KIP)
            'pubPages'   => $q("SELECT title, slug, COALESCE(published_at, created_at) tgl FROM pages WHERE status='publish' AND trashed_at IS NULL ORDER BY title"),
            'pubPosts'   => $q("SELECT title, slug, COALESCE(published_at, created_at) tgl FROM posts WHERE status='publish' AND trashed_at IS NULL ORDER BY published_at DESC LIMIT 100"),
        ];
    }

    private function collectWebsiteAnalytics(string $from, string $to): array
    {
        $db = db_connect();
        $empty = [
            'users' => '',
            'new_users' => '',
            'returning_users' => '',
            'sessions' => '',
            'pageviews' => '',
            'pages_per_session' => '',
            'avg_duration' => '',
            'engagement_rate' => '',
        ];

        if (! $db->tableExists('website_analytics')) {
            return [
                'current' => $empty,
                'previous' => $empty,
                'top_pages' => [],
                'traffic' => [],
                'devices' => '',
                'browsers' => '',
                'regions' => '',
                'service_clicks' => '',
                'document_downloads' => '',
                'ppid_requests' => '',
                'complaints' => '',
            ];
        }

        $currentRange = [$from . ' 00:00:00', $to . ' 23:59:59'];
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);
        $previousRange = [$previousFrom->format('Y-m-d 00:00:00'), $previousTo->format('Y-m-d 23:59:59')];

        $summary = static function (array $range) use ($db): array {
            $row = $db->table('website_analytics')
                ->select('COUNT(*) AS pageviews, COUNT(DISTINCT visitor_hash) AS users, COUNT(DISTINCT session_hash) AS sessions')
                ->where('viewed_at >=', $range[0])
                ->where('viewed_at <=', $range[1])
                ->get()
                ->getRowArray();

            $pageviews = (int) ($row['pageviews'] ?? 0);
            $sessions = (int) ($row['sessions'] ?? 0);

            return [
                'users' => (int) ($row['users'] ?? 0),
                'sessions' => $sessions,
                'pageviews' => $pageviews,
                'pages_per_session' => $sessions > 0 ? round($pageviews / $sessions, 2) : '',
                'avg_duration' => '',
                'engagement_rate' => '',
            ];
        };

        $current = $summary($currentRange);
        $previous = $summary($previousRange);

        $currentVisitors = $db->table('website_analytics')
            ->select('visitor_hash')
            ->where('viewed_at >=', $currentRange[0])
            ->where('viewed_at <=', $currentRange[1])
            ->groupBy('visitor_hash')
            ->get()
            ->getResultArray();
        $currentHashes = array_column($currentVisitors, 'visitor_hash');
        $newUsers = 0;
        $returningUsers = 0;

        if ($currentHashes !== []) {
            $firstSeen = $db->table('website_analytics')
                ->select('visitor_hash, MIN(viewed_at) AS first_seen')
                ->whereIn('visitor_hash', $currentHashes)
                ->groupBy('visitor_hash')
                ->get()
                ->getResultArray();
            foreach ($firstSeen as $visitor) {
                if ($visitor['first_seen'] >= $currentRange[0]) {
                    $newUsers++;
                } else {
                    $returningUsers++;
                }
            }
        }
        $current['new_users'] = $newUsers;
        $current['returning_users'] = $returningUsers;

        $previousVisitors = $db->table('website_analytics')
            ->select('visitor_hash')
            ->where('viewed_at >=', $previousRange[0])
            ->where('viewed_at <=', $previousRange[1])
            ->groupBy('visitor_hash')
            ->get()
            ->getResultArray();
        $previousHashes = array_column($previousVisitors, 'visitor_hash');
        $previousNew = 0;
        $previousReturning = 0;
        if ($previousHashes !== []) {
            $previousFirstSeen = $db->table('website_analytics')
                ->select('visitor_hash, MIN(viewed_at) AS first_seen')
                ->whereIn('visitor_hash', $previousHashes)
                ->groupBy('visitor_hash')
                ->get()
                ->getResultArray();
            foreach ($previousFirstSeen as $visitor) {
                if ($visitor['first_seen'] >= $previousRange[0]) {
                    $previousNew++;
                } else {
                    $previousReturning++;
                }
            }
        }
        $previous['new_users'] = $previousNew;
        $previous['returning_users'] = $previousReturning;

        $topPages = $db->table('website_analytics')
            ->select('path, COUNT(*) AS views')
            ->where('viewed_at >=', $currentRange[0])
            ->where('viewed_at <=', $currentRange[1])
            ->groupBy('path')
            ->orderBy('views', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();
        $topPages = array_map(static function (array $row) use ($db): array {
            $path = (string) $row['path'];
            $segments = array_values(array_filter(explode('/', trim($path, '/'))));
            $title = null;

            if ($segments === []) {
                $title = 'Beranda';
            } elseif (count($segments) === 2 && $segments[0] === 'berita') {
                $title = $db->table('posts')->select('title')->where('slug', $segments[1])->get()->getRow('title');
            } elseif (count($segments) === 2 && $segments[0] === 'galeri') {
                $title = $db->table('gallery_albums')->select('title')->where('slug', $segments[1])->get()->getRow('title');
            } elseif (count($segments) === 1) {
                $title = $db->table('pages')->select('title')->where('slug', $segments[0])->get()->getRow('title');
            }

            if (! is_string($title) || trim($title) === '') {
                $label = trim(urldecode(basename($path)), '-_');
                $title = $label !== '' ? ucwords(str_replace(['-', '_'], ' ', $label)) : 'Halaman website';
            }

            return [
                'title' => $title,
                'url' => rtrim(base_url(), '/') . $path,
                'views' => (int) $row['views'],
                'category' => 'Halaman website',
            ];
        }, $topPages);

        $trafficRows = $db->table('website_analytics')
            ->select('traffic_source, COUNT(DISTINCT session_hash) AS sessions')
            ->where('viewed_at >=', $currentRange[0])
            ->where('viewed_at <=', $currentRange[1])
            ->groupBy('traffic_source')
            ->get()
            ->getResultArray();
        $trafficTotals = array_column($trafficRows, 'sessions', 'traffic_source');
        $trafficSessionTotal = array_sum(array_intersect_key(
            $trafficTotals,
            array_flip(['Organic Search', 'Direct', 'Organic Social', 'Referral'])
        ));
        $traffic = [];
        foreach (['Organic Search', 'Direct', 'Organic Social', 'Referral'] as $source) {
            $sessions = (int) ($trafficTotals[$source] ?? 0);
            $traffic[] = [
                'source' => $source,
                'sessions' => $sessions,
                'percentage' => $trafficSessionTotal > 0 ? round(($sessions / $trafficSessionTotal) * 100, 2) : '',
            ];
        }

        $deviceSummary = $db->table('website_analytics')
            ->select('device, COUNT(DISTINCT visitor_hash) AS visitors')
            ->where('viewed_at >=', $currentRange[0])
            ->where('viewed_at <=', $currentRange[1])
            ->groupBy('device')
            ->orderBy('visitors', 'DESC')
            ->get()
            ->getResultArray();
        $browserSummary = $db->table('website_analytics')
            ->select('browser, COUNT(DISTINCT visitor_hash) AS visitors')
            ->where('viewed_at >=', $currentRange[0])
            ->where('viewed_at <=', $currentRange[1])
            ->groupBy('browser')
            ->orderBy('visitors', 'DESC')
            ->get()
            ->getResultArray();

        $formatSummary = static fn (array $rows, string $key): string => implode(', ', array_map(
            static function (array $row) use ($key): string {
                return (string) $row[$key] . ' (' . (int) $row['visitors'] . ')';
            },
            $rows
        ));

        return [
            'current' => $current,
            'previous' => $previous,
            'top_pages' => $topPages,
            'traffic' => $traffic,
            'devices' => $formatSummary($deviceSummary, 'device'),
            'browsers' => $formatSummary($browserSummary, 'browser'),
            'regions' => '',
            'service_clicks' => '',
            'document_downloads' => '',
            'ppid_requests' => '',
            'complaints' => '',
        ];
    }

    private function previousRange(string $from, string $to): array
    {
        $start = new \DateTimeImmutable($from);
        $end = new \DateTimeImmutable($to);
        $periodDays = (int) $start->diff($end)->days + 1;
        $previousTo = $start->modify('-1 day');
        $previousFrom = $previousTo->modify('-' . ($periodDays - 1) . ' days');

        return [$previousFrom, $previousTo];
    }

    private function comparisonPeriod(string $from, string $to): string
    {
        [$previousFrom, $previousTo] = $this->previousRange($from, $to);

        return $previousFrom->format('d-m-Y') . ' s/d ' . $previousTo->format('d-m-Y');
    }

    private function collectManualInput(): array
    {
        $text = static function (mixed $value): string {
            return is_scalar($value) ? trim((string) $value) : '';
        };

        $rows = static function (mixed $value): array {
            if (! is_array($value)) {
                return [];
            }

            return array_values(array_filter($value, static function ($row): bool {
                return is_array($row) && array_filter($row, static fn ($item) => is_scalar($item) && trim((string) $item) !== '') !== [];
            }));
        };

        $identity = $this->request->getPost('identity');
        $compliance = $this->request->getPost('compliance');
        $technical = $this->request->getPost('technical');

        $identity = is_array($identity) ? $identity : [];
        $compliance = is_array($compliance) ? $compliance : [];
        $technical = is_array($technical) ? $technical : [];

        return [
            'identity' => [
                'institution' => $text($identity['institution'] ?? ''),
                'website' => $text($identity['website'] ?? ''),
                'comparison_period' => $text($identity['comparison_period'] ?? ''),
                'data_source' => 'Statistik internal website CMS',
                'preparer_name' => $text($identity['preparer_name'] ?? ''),
                'preparer_nip' => $text($identity['preparer_nip'] ?? ''),
                'preparer_position' => $text($identity['preparer_position'] ?? ''),
                'approver_name' => $text($identity['approver_name'] ?? ''),
                'approver_nip' => $text($identity['approver_nip'] ?? ''),
                'approver_position' => $text($identity['approver_position'] ?? ''),
            ],
            'stats' => [],
            'compliance' => [
                'domain_status' => $text($compliance['domain_status'] ?? ''),
                'domain_evidence' => $text($compliance['domain_evidence'] ?? ''),
                'pse_status' => $text($compliance['pse_status'] ?? ''),
                'pse_number' => $text($compliance['pse_number'] ?? ''),
                'periodic_info' => $text($compliance['periodic_info'] ?? ''),
                'immediate_info' => $text($compliance['immediate_info'] ?? ''),
                'available_info' => $text($compliance['available_info'] ?? ''),
                'ppid_url' => $text($compliance['ppid_url'] ?? ''),
            ],
            'technical' => [
                'uptime' => $text($technical['uptime'] ?? ''),
                'downtime' => $text($technical['downtime'] ?? ''),
                'backup_schedule' => $text($technical['backup_schedule'] ?? ''),
                'backup_location' => $text($technical['backup_location'] ?? ''),
                'backup_test' => $text($technical['backup_test'] ?? ''),
                'cms_version' => $text($technical['cms_version'] ?? ''),
                'php_version' => $text($technical['php_version'] ?? ''),
                'database_version' => $text($technical['database_version'] ?? ''),
                'ssl_expiry' => $text($technical['ssl_expiry'] ?? ''),
                'access_review' => $text($technical['access_review'] ?? ''),
                'security_incidents' => $text($technical['security_incidents'] ?? ''),
                'issues' => $rows($technical['issues'] ?? null),
                'attachments' => $text($technical['attachments'] ?? ''),
            ],
        ];
    }
}
