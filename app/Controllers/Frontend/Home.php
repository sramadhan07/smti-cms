<?php

namespace App\Controllers\Frontend;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        helper('site');

        $featuredNews = [];
        $gridNews = [];
        $announcementNews = [];
        $newsPage = 1;
        $newsPages = 1;
        $newsTotal = 0;
        $perPage = 6;
        $sliders = null;
        $services = [];

        try {
            $db = db_connect();
            if ($db->tableExists('hero_slides')) {
                $publishedSlides = $db->table('hero_slides')
                    ->where('status', 'publish')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->limit(8)
                    ->get()
                    ->getResultArray();
                if ($publishedSlides !== []) {
                    $sliders = array_map(static function (array $slide): array {
                        $imageUrl = (string) $slide['image_url'];
                        if (str_starts_with($imageUrl, '/uploads/media/')) {
                            $imageUrl = base_url(ltrim($imageUrl, '/'));
                        }

                        return [
                            'badge' => $slide['badge'],
                            't1' => $slide['title_line1'],
                            't2' => $slide['title_line2'],
                            'desc' => $slide['description'],
                            'b1_t' => $slide['button1_text'] ?? '',
                            'b1_u' => $slide['button1_url'] ?? '',
                            'b2_t' => $slide['button2_text'] ?? '',
                            'b2_u' => $slide['button2_url'] ?? '',
                            'img' => $imageUrl,
                        ];
                    }, $publishedSlides);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Homepage hero slides query failed: {0}', [$e->getMessage()]);
        }

        try {
            $db = db_connect();
            if ($db->tableExists('school_services')) {
                $services = $db->table('school_services')
                    ->where('status', 'publish')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->limit(8)
                    ->get()
                    ->getResultArray();
            }

            // Keep the public homepage available even before the content migrations
            // have been run on a fresh installation.
            if ($db->tableExists('posts')) {
                $fields = $db->getFieldNames('posts');
                $categoryFields = $db->tableExists('categories')
                    ? $db->getFieldNames('categories')
                    : [];
                $hasCategories = $db->tableExists('categories')
                    && in_array('category_id', $fields, true)
                    && in_array('id', $categoryFields, true)
                    && in_array('name', $categoryFields, true);
                $hasCategorySlug = $hasCategories && in_array('slug', $categoryFields, true);

                $announcementCategoryIds = [];
                if ($hasCategories && (in_array('slug', $categoryFields, true) || in_array('name', $categoryFields, true))) {
                    $categoryQuery = $db->table('categories')->select('id')->groupStart();
                    if (in_array('slug', $categoryFields, true)) {
                        $categoryQuery->where('slug', 'pengumuman');
                    }
                    if (in_array('name', $categoryFields, true)) {
                        if (in_array('slug', $categoryFields, true)) {
                            $categoryQuery->orWhere('name', 'Pengumuman');
                        } else {
                            $categoryQuery->where('name', 'Pengumuman');
                        }
                    }
                    $announcementCategoryIds = array_map(
                        'intval',
                        array_column($categoryQuery->groupEnd()->get()->getResultArray(), 'id')
                    );
                }
                $hasAnnouncementCategory = in_array('category_id', $fields, true)
                    && $announcementCategoryIds !== [];

                $buildQuery = static function (bool $announcementsOnly = false) use ($db, $fields, $hasAnnouncementCategory, $announcementCategoryIds) {
                    $query = $db->table('posts p');
                    if (in_array('status', $fields, true)) {
                        $query->where('p.status', 'publish');
                    }
                    if (in_array('published_at', $fields, true)) {
                        $query->where('p.published_at <=', date('Y-m-d H:i:s'));
                    }
                    if ($hasAnnouncementCategory) {
                        if ($announcementsOnly) {
                            $query->whereIn('p.category_id', $announcementCategoryIds);
                        } else {
                            $query->groupStart()
                                ->whereNotIn('p.category_id', $announcementCategoryIds)
                                ->orWhere('p.category_id', null)
                                ->groupEnd();
                        }
                    }

                    return $query;
                };

                $newsTotal = max(0, $buildQuery()->countAllResults() - 2);
                $newsPages = max(1, (int) ceil($newsTotal / $perPage));
                $newsPage = min(
                    $newsPages,
                    max(1, (int) $this->request->getGet('news_page'))
                );

                $select = [];
                foreach (['title', 'slug', 'excerpt', 'content', 'published_at'] as $field) {
                    $select[] = in_array($field, $fields, true) ? 'p.' . $field : 'NULL AS ' . $field;
                }
                $select[] = $hasCategories ? 'c.name AS category' : 'NULL AS category';
                $select[] = $hasCategorySlug ? 'c.slug AS category_slug' : 'NULL AS category_slug';
                $select[] = in_array('thumbnail', $fields, true) ? 'p.thumbnail' : 'NULL AS thumbnail';

                $buildContentQuery = static function (bool $announcementsOnly = false) use ($buildQuery, $hasCategories, $select, $fields) {
                    $query = $buildQuery($announcementsOnly)->select(implode(', ', $select));
                    if ($hasCategories) {
                        $query->join('categories c', 'c.id = p.category_id', 'left');
                    }
                    if (in_array('published_at', $fields, true)) {
                        $query->orderBy('p.published_at', 'DESC');
                    }
                    if (in_array('id', $fields, true)) {
                        $query->orderBy('p.id', 'DESC');
                    }

                    return $query;
                };

                if ($hasAnnouncementCategory) {
                    $announcementNews = $buildContentQuery(true)->limit(3)->get()->getResultArray();
                }
                $featuredNews = $buildContentQuery()->limit(2)->get()->getResultArray();
                $gridNews = $buildContentQuery()
                    ->limit($perPage, 2 + (($newsPage - 1) * $perPage))
                    ->get()
                    ->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Home news query failed: {0}', [$e->getMessage()]);
            $featuredNews = [];
            $gridNews = [];
            $announcementNews = [];
            $newsPage = 1;
            $newsPages = 1;
            $newsTotal = 0;
        }

        return view('frontend/home', [
            'title' => 'SMK SMTI Banda Aceh',
            'home' => true,
            'preloader' => true,
            'featuredNews' => $featuredNews,
            'gridNews' => $gridNews,
            'announcementNews' => $announcementNews,
            'newsPage' => $newsPage,
            'newsPages' => $newsPages,
            'newsTotal' => $newsTotal,
            'perPage' => $perPage,
            'sliders' => $sliders,
            'services' => $services,
        ]);
    }
}
