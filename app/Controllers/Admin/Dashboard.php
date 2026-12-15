<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db = db_connect();

        // Aktivitas per hari, 28 hari terakhir
        $rows = $db->query('SELECT DATE(created_at) d, COUNT(*) c FROM activity_logs WHERE created_at >= ? GROUP BY d',
            [date('Y-m-d', strtotime('-27 days')) . ' 00:00:00'])->getResultArray();
        $perDay = array_column($rows, 'c', 'd');

        $labels = $cur = $prev = [];
        for ($i = 13; $i >= 0; $i--) {
            $labels[] = date('d M', strtotime("-$i days"));
            $cur[]    = (int) ($perDay[date('Y-m-d', strtotime("-$i days"))] ?? 0);
            $prev[]   = (int) ($perDay[date('Y-m-d', strtotime('-' . ($i + 14) . ' days'))] ?? 0);
        }

        $today     = (int) ($perDay[date('Y-m-d')] ?? 0);
        $yesterday = (int) ($perDay[date('Y-m-d', strtotime('-1 day'))] ?? 0);

        $loginNow  = $db->table('activity_logs')->where('action', 'login')->where('created_at >=', date('Y-m-d 00:00:00', strtotime('-6 days')))->countAllResults();
        $loginPrev = $db->table('activity_logs')->where('action', 'login')
            ->where('created_at >=', date('Y-m-d 00:00:00', strtotime('-13 days')))
            ->where('created_at <', date('Y-m-d 00:00:00', strtotime('-6 days')))->countAllResults();

        $editors = (int) $db->query("SELECT COUNT(DISTINCT ur.user_id) c FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE r.slug = 'editor'")->getRow()->c;
        $active  = $db->table('users')->where('status', 'active')->countAllResults();

        $postsPub = $db->table('posts')->where('status', 'publish')->countAllResults();
        $pagesPub = $db->table('pages')->where('status', 'publish')->countAllResults();

        $delta = static fn (int $a, int $b): ?int => $b > 0 ? (int) round(($a - $b) / $b * 100) : null;

        $status = $db->query('SELECT status s, COUNT(*) c FROM users GROUP BY status')->getResultArray();
        $mods   = $db->query("SELECT COALESCE(module,'lainnya') m, COUNT(*) c FROM activity_logs WHERE created_at >= ? GROUP BY m ORDER BY c DESC LIMIT 5",
            [date('Y-m-d', strtotime('-30 days'))])->getResultArray();

        $recent = $db->query('SELECT l.*, u.name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 8')->getResultArray();

        return view('admin/dashboard', [
            'title'  => 'Dashboard',
            'stats'  => [
                ['icon' => 'people',             'cls' => 'c-blue', 'num' => $editors,   'lbl' => 'Pengelola / Editor',  'd' => null],
                ['icon' => 'activity',           'cls' => 'c-ye',   'num' => $today,     'lbl' => 'Aktivitas Hari Ini',  'd' => $delta($today, $yesterday)],
                ['icon' => 'newspaper',          'cls' => 'c-or',   'num' => $postsPub,  'lbl' => 'Berita Terbit',       'd' => null],
                ['icon' => 'file-earmark-text',  'cls' => 'c-gr',   'num' => $pagesPub,  'lbl' => 'Halaman Terbit',      'd' => null],
            ],
            'chart'  => ['labels' => $labels, 'cur' => $cur, 'prev' => $prev, 'total' => array_sum($cur), 'prevTotal' => array_sum($prev),
                         'status' => $status, 'mods' => $mods],
            'recent' => $recent,
            'reportPeriod' => [
                'from' => date('Y-m-01'),
                'to' => date('Y-m-d'),
            ],
        ]);
    }
}
