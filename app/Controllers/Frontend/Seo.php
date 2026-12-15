<?php

namespace App\Controllers\Frontend;

use App\Controllers\BaseController;

class Seo extends BaseController
{
    public function sitemap()
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $urls = [
            ['loc' => base_url(), 'lastmod' => date('Y-m-d')],
            ['loc' => base_url('berita'), 'lastmod' => date('Y-m-d')],
            ['loc' => base_url('galeri'), 'lastmod' => date('Y-m-d')],
        ];

        if ($db->tableExists('pages')) {
            $query = $db->table('pages')->select('slug, updated_at, published_at')
                ->where('status', 'publish')->where('published_at <=', $now);
            if ($db->fieldExists('robots_index', 'pages')) {
                $query->where('robots_index', 1);
            }
            $rows = $query->get()->getResultArray();
            foreach ($rows as $row) {
                $urls[] = ['loc' => base_url($row['slug']), 'lastmod' => substr((string) ($row['updated_at'] ?: $row['published_at']), 0, 10)];
            }
        }
        if ($db->tableExists('posts')) {
            $query = $db->table('posts')->select('slug, updated_at, published_at')
                ->where('status', 'publish')->where('published_at <=', $now);
            if ($db->fieldExists('robots_index', 'posts')) {
                $query->where('robots_index', 1);
            }
            $rows = $query->get()->getResultArray();
            foreach ($rows as $row) {
                $urls[] = ['loc' => base_url('berita/' . $row['slug']), 'lastmod' => substr((string) ($row['updated_at'] ?: $row['published_at']), 0, 10)];
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $xml .= '  <url><loc>' . esc($url['loc']) . '</loc><lastmod>' . esc($url['lastmod']) . '</lastmod></url>' . "\n";
        }
        $xml .= '</urlset>';

        return $this->response->setHeader('Content-Type', 'application/xml; charset=UTF-8')->setBody($xml);
    }

    public function robots()
    {
        $settings = $this->seoSettings();
        $content = "User-agent: *\n"
            . ($settings['seo_robots'] === 'noindex,nofollow' ? "Disallow: /\n" : "Allow: /\n")
            . "Sitemap: " . base_url('sitemap.xml') . "\n";

        return $this->response->setHeader('Content-Type', 'text/plain; charset=UTF-8')->setBody($content);
    }

    private function seoSettings(): array
    {
        $settings = ['seo_robots' => 'index,follow'];
        $db = db_connect();
        if ($db->tableExists('settings')) {
            $row = $db->table('settings')->select('setting_value')->where('setting_key', 'seo_robots')->get()->getRowArray();
            if ($row) {
                $settings['seo_robots'] = (string) $row['setting_value'];
            }
        }

        return $settings;
    }
}
