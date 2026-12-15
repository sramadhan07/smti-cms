<?php

if (! function_exists('tgl_id')) {
    function tgl_id(?string $dt): string
    {
        if (! $dt) {
            return '';
        }
        $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime($dt);

        return date('j', $t) . ' ' . $b[(int) date('n', $t)] . ' ' . date('Y', $t);
    }
}

if (! function_exists('ringkas')) {
    function ringkas(array $row, int $n = 130): string
    {
        $s = trim((string) ($row['excerpt'] ?? ''));
        if ($s === '') {
            $s = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($row['content'] ?? ''))));
        }

        return mb_strimwidth($s, 0, $n, '…');
    }
}

if (! function_exists('navigation_tree')) {
    function navigation_tree(array $rows): array
    {
        $parents = [];
        $children = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($row['parent_id'] === null) {
                $parents[] = $row;
            } else {
                $children[(int) $row['parent_id']][] = $row;
            }
        }

        $sort = static function (array $a, array $b): int {
            return ((int) ($a['sort_order'] ?? 0) <=> (int) ($b['sort_order'] ?? 0))
                ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        };

        usort($parents, $sort);
        foreach ($children as &$items) {
            usort($items, $sort);
        }
        unset($items);

        foreach ($parents as &$parent) {
            $parent['children'] = $children[(int) $parent['id']] ?? [];
        }
        unset($parent);

        return $parents;
    }
}

// Menyaring HTML konten: hanya atribut href/src/alt, tanpa javascript: dan on*=
if (! function_exists('clean_html')) {
    function clean_html(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $d = new DOMDocument();
        libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        foreach ((new DOMXPath($d))->query('//*') as $el) {
            foreach (iterator_to_array($el->attributes) as $a) {
                $n = strtolower($a->name);
                $v = preg_replace('/[\x00-\x20]+/', '', $a->value);
                $bad = preg_match('/^(javascript|vbscript|data):/i', $v) && ! preg_match('#^data:image/(png|jpe?g|gif|webp)#i', $v);
                if (! in_array($n, ['href', 'src', 'alt'], true) || $bad) {
                    $el->removeAttribute($a->name);
                }
            }
            if ($el->nodeName === 'a' && $el->hasAttribute('href')) {
                $el->setAttribute('rel', 'noopener nofollow');
            }
        }

        $out = '';
        $box = $d->getElementsByTagName('div')->item(0);
        foreach ($box->childNodes as $c) {
            $out .= $d->saveHTML($c);
        }

        return $out;
    }
}
