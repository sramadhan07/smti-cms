<?php

namespace App\Controllers\Frontend;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class News extends BaseController
{
    public function index()
    {
        helper('site');

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $cat = trim((string) $this->request->getGet('kategori'));
        $tag = trim((string) $this->request->getGet('tag'));
        $q   = trim((string) $this->request->getGet('q'));
        $hasViewCount = $db->fieldExists('view_count', 'posts');

        $cats = $db->query(
            "SELECT c.name, c.slug, COUNT(p.id) total FROM categories c JOIN posts p ON p.category_id = c.id AND p.status = 'publish' AND p.published_at <= ? GROUP BY c.id ORDER BY c.name",
            [$now]
        )->getResultArray();
        $categorySlugs = array_column($cats, 'slug');
        if ($cat !== '' && ! in_array($cat, $categorySlugs, true)) {
            $cat = '';
        }
        $tags = $db->query(
            "SELECT t.id, t.name, t.slug, COUNT(DISTINCT p.id) AS total
             FROM tags t
             JOIN post_tags pt ON pt.tag_id = t.id
             JOIN posts p ON p.id = pt.post_id AND p.status = 'publish' AND p.published_at <= ?
             GROUP BY t.id
             ORDER BY t.name",
            [$now]
        )->getResultArray();
        $tagId = null;
        foreach ($tags as $availableTag) {
            if ($availableTag['slug'] === $tag) {
                $tagId = (int) $availableTag['id'];
                break;
            }
        }
        if ($tag !== '' && $tagId === null) {
            $tag = '';
        }

        $buildPostsQuery = static function () use ($db, $now, $hasViewCount) {
            $query = $db->table('posts p')
                ->select('p.id, p.title, p.slug, p.excerpt, p.content, p.published_at, p.thumbnail, c.name AS category, c.slug AS category_slug')
                ->join('categories c', 'c.id = p.category_id', 'left')
                ->where('p.status', 'publish')
                ->where('p.published_at <=', $now);

            if ($hasViewCount) {
                $query->select('p.view_count');
            } else {
                $query->select('0 AS view_count', false);
            }

            return $query;
        };

        $featuredNews = $buildPostsQuery()
            ->orderBy('p.published_at', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit(4)
            ->get()
            ->getResultArray();
        $featuredIds = array_column($featuredNews, 'id');

        $popularQuery = $buildPostsQuery();
        if ($hasViewCount) {
            $popularQuery->orderBy('p.view_count', 'DESC');
        }
        $mostRead = $popularQuery
            ->orderBy('p.published_at', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $buildFilteredQuery = static function () use ($buildPostsQuery, $cat, $tagId, $q) {
            $query = $buildPostsQuery();
            if ($cat !== '') {
                $query->where('c.slug', $cat);
            }
            if ($tagId !== null) {
                $query->join('post_tags pt', 'pt.post_id = p.id')
                    ->where('pt.tag_id', $tagId);
            }
            if ($q !== '') {
                $query->like('p.title', $q);
            }

            return $query;
        };

        $matchingFeaturedIds = [];
        if ($featuredIds !== []) {
            $matchingFeaturedIds = array_column(
                $buildFilteredQuery()->select('p.id')->whereIn('p.id', $featuredIds)->get()->getResultArray(),
                'id'
            );
        }

        $buildGridQuery = static function () use ($buildFilteredQuery, $matchingFeaturedIds) {
            $query = $buildFilteredQuery();
            if ($matchingFeaturedIds !== []) {
                $query->whereNotIn('p.id', $matchingFeaturedIds);
            }

            return $query;
        };

        $explorePerPage = 8;
        $rows = $buildGridQuery()
            ->orderBy('p.published_at', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($explorePerPage)
            ->get()
            ->getResultArray();
        $archiveTotal = $buildFilteredQuery()->countAllResults();
        $archivePerPage = 8;
        $archivePages = max(1, (int) ceil($archiveTotal / $archivePerPage));
        $archivePage = min($archivePages, max(1, (int) $this->request->getGet('page')));
        $archiveRows = $buildFilteredQuery()
            ->orderBy('p.published_at', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($archivePerPage, ($archivePage - 1) * $archivePerPage)
            ->get()
            ->getResultArray();
        $weather = $this->getWeather();
        $prayerSchedule = $this->getPrayerSchedule();

        return view('frontend/news_index', [
            'title' => 'Berita & Artikel',
            'rows' => $rows,
            'archiveRows' => $archiveRows,
            'archiveTotal' => $archiveTotal,
            'archivePages' => $archivePages,
            'archivePage' => $archivePage,
            'cats' => $cats,
            'cat' => $cat,
            'tags' => $tags,
            'tag' => $tag,
            'q' => $q,
            'featuredNews' => $featuredNews,
            'mostRead' => $mostRead,
            'hasViewCount' => $hasViewCount,
            'weather' => $weather,
            'prayerSchedule' => $prayerSchedule,
        ]);
    }

    private function getWeather(): ?array
    {
        $cache = service('cache');
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        $cacheKey = 'weather-banda-aceh-' . $now->format('Y-m-d-H');
        $cachedWeather = $cache->get($cacheKey);

        if (is_array($cachedWeather)) {
            return $cachedWeather;
        }

        $url = 'https://api.open-meteo.com/v1/forecast?latitude=5.5483&longitude=95.3238'
            . '&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code'
            . '&timezone=Asia%2FJakarta';

        try {
            $response = service('curlrequest', [
                'connect_timeout' => 2,
                'timeout' => 4,
                'http_errors' => false,
            ])->get($url, ['headers' => ['Accept' => 'application/json']]);
        } catch (\Throwable $e) {
            log_message('warning', 'Weather request failed: {message}', ['message' => $e->getMessage()]);

            return null;
        }

        if ($response->getStatusCode() !== 200) {
            log_message('warning', 'Weather API returned HTTP {status}.', ['status' => $response->getStatusCode()]);

            return null;
        }

        $payload = json_decode($response->getBody(), true);
        $current = $payload['current'] ?? null;
        if (
            ! is_array($current)
            || ! is_numeric($current['temperature_2m'] ?? null)
            || ! is_numeric($current['weather_code'] ?? null)
        ) {
            log_message('warning', 'Weather API returned an invalid response for Banda Aceh.');

            return null;
        }

        $weatherCode = (int) $current['weather_code'];
        $condition = match (true) {
            $weatherCode === 0 => 'Cerah',
            $weatherCode <= 3 => 'Cerah berawan',
            in_array($weatherCode, [45, 48], true) => 'Berkabut',
            $weatherCode >= 51 && $weatherCode <= 57 => 'Gerimis',
            $weatherCode >= 61 && $weatherCode <= 67 => 'Hujan',
            $weatherCode >= 71 && $weatherCode <= 77 => 'Salju',
            $weatherCode >= 80 && $weatherCode <= 82 => 'Hujan lokal',
            in_array($weatherCode, [85, 86], true) => 'Hujan salju',
            $weatherCode >= 95 => 'Hujan petir',
            default => 'Kondisi cuaca',
        };
        $icon = match (true) {
            $weatherCode === 0 => '☀',
            $weatherCode <= 3 => '☁',
            in_array($weatherCode, [45, 48], true) => '☁',
            $weatherCode >= 95 => '⛈',
            $weatherCode >= 51 => '☂',
            default => '☁',
        };

        $weather = [
            'temperature' => (int) round((float) $current['temperature_2m']),
            'condition' => $condition,
            'icon' => $icon,
            'updatedAt' => is_string($current['time'] ?? null) ? substr($current['time'], 11, 5) : null,
        ];

        if (! $cache->save($cacheKey, $weather, 1800)) {
            log_message('warning', 'Weather cache could not be saved for Banda Aceh.');
        }

        return $weather;
    }

    private function getPrayerSchedule(): ?array
    {
        $timezone = new \DateTimeZone('Asia/Jakarta');
        $now = new \DateTimeImmutable('now', $timezone);
        $cacheKey = 'prayer-times-banda-aceh-' . $now->format('Y-m-d');
        $cache = service('cache');
        $cachedSchedule = $cache->get($cacheKey);

        if (is_array($cachedSchedule)) {
            return $cachedSchedule;
        }

        $date = $now->format('d-m-Y');
        $url = 'https://api.aladhan.com/v1/timings/' . $date
            . '?latitude=5.5483&longitude=95.3238&method=20&school=0&timezonestring=Asia%2FJakarta';

        try {
            $response = service('curlrequest', [
                'connect_timeout' => 2,
                'timeout' => 4,
                'http_errors' => false,
            ])->get($url, ['headers' => ['Accept' => 'application/json']]);
        } catch (\Throwable $e) {
            log_message('warning', 'Prayer schedule request failed: {message}', ['message' => $e->getMessage()]);

            return null;
        }

        if ($response->getStatusCode() !== 200) {
            log_message('warning', 'Prayer schedule API returned HTTP {status}.', ['status' => $response->getStatusCode()]);

            return null;
        }

        $payload = json_decode($response->getBody(), true);
        if (
            ! is_array($payload)
            || ($payload['code'] ?? null) !== 200
            || ($payload['data']['date']['gregorian']['date'] ?? null) !== $date
            || ! isset($payload['data']['timings'])
            || ! is_array($payload['data']['timings'])
        ) {
            log_message('warning', 'Prayer schedule API returned an invalid response for {date}.', ['date' => $date]);

            return null;
        }

        $apiNames = [
            'Subuh' => 'Fajr',
            'Dzuhur' => 'Dhuhr',
            'Ashar' => 'Asr',
            'Maghrib' => 'Maghrib',
            'Isya' => 'Isha',
        ];
        $times = [];

        foreach ($apiNames as $label => $apiName) {
            $rawTime = $payload['data']['timings'][$apiName] ?? null;
            if (! is_string($rawTime) || ! preg_match('/\b\d{2}:\d{2}\b/', $rawTime, $matches)) {
                log_message('warning', 'Prayer schedule API is missing the {prayer} time for {date}.', [
                    'prayer' => $apiName,
                    'date' => $date,
                ]);

                return null;
            }

            $times[] = ['name' => $label, 'time' => $matches[0]];
        }

        $schedule = [
            'date' => $now->format('Y-m-d'),
            'times' => $times,
        ];
        $secondsUntilTomorrow = $now->modify('tomorrow')->setTime(0, 0)->getTimestamp() - $now->getTimestamp();
        if (! $cache->save($cacheKey, $schedule, max(60, $secondsUntilTomorrow))) {
            log_message('warning', 'Prayer schedule cache could not be saved for {date}.', ['date' => $date]);
        }

        return $schedule;
    }

    public function show(string $slug)
    {
        helper('site');

        $db   = db_connect();
        $now  = date('Y-m-d H:i:s');
        $post = $db->table('posts p')->select('p.*, c.name AS category, u.name AS author')
            ->join('categories c', 'c.id = p.category_id', 'left')->join('users u', 'u.id = p.author_id', 'left')
            ->where('p.slug', $slug)->where('p.status', 'publish')->where('p.published_at <=', $now)->get()->getRowArray();

        if (! $post) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($db->fieldExists('view_count', 'posts')) {
            $db->table('posts')
                ->set('view_count', 'view_count + 1', false)
                ->where('id', $post['id'])
                ->update();
        }
        $tags = $db->table('tags t')
            ->select('t.name, t.slug')
            ->join('post_tags pt', 'pt.tag_id = t.id')
            ->where('pt.post_id', $post['id'])
            ->orderBy('t.name')
            ->get()
            ->getResultArray();

        $related = $db->table('posts')->select('title, slug, excerpt, content, published_at, thumbnail')
            ->where('status', 'publish')->where('published_at <=', $now)->where('id !=', $post['id'])
            ->orderBy('published_at', 'DESC')->limit(3)->get()->getResultArray();

        return view('frontend/news_show', [
            'title' => $post['title'], 'desc' => mb_strimwidth(trim(preg_replace('/\s+/', ' ', $post['excerpt'] ?: strip_tags((string) $post['content']))), 0, 160, '…'),
            'seoTitle' => $post['seo_title'] ?? null,
            'seoDescription' => $post['seo_description'] ?? null,
            'seoKeywords' => $post['seo_keywords'] ?? null,
            'canonicalUrl' => $post['canonical_url'] ?? null,
            'robotsIndex' => (int) ($post['robots_index'] ?? 1) === 1 ? null : 'noindex,follow',
            'post' => $post, 'tags' => $tags, 'related' => $related, 'mins' => max(1, (int) ceil(str_word_count(strip_tags((string) $post['content'])) / 200)),
        ]);
    }
}
