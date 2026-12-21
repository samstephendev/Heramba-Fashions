<?php
/**
 * Catalogue helpers — sizes, colours and storefront menu sections.
 * Shared by the admin product form, the product page and the collection filters.
 */

declare(strict_types=1);

if (!function_exists('catalog_size_presets')) {

    /**
     * Standard size labels offered as tick-boxes when adding variants.
     * Labels typed by hand are kept as they are; these are just the usual ones.
     */
    function catalog_size_presets(): array
    {
        return [
            '0-3M', '3-6M', '6-12M', '12-18M', '18-24M',
            '1-2Y', '2-3Y', '3-4Y', '4-5Y', '5-6Y', '6-7Y', '7-8Y',
            '8-9Y', '9-10Y', '10-11Y', '11-12Y', '12-13Y', '13-14Y',
        ];
    }

    /** Sort key for a size label: its starting age in months ("3-4Y" → 36, "6-12M" → 6). */
    function catalog_size_sort_key(string $label): float
    {
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:-\s*\d+(?:\.\d+)?)?\s*(m|mo|mon|months?|y|yr|yrs|years?)?/i', $label, $m)) {
            $n    = (float) $m[1];
            $unit = strtolower($m[2] ?? 'y');
            return str_starts_with($unit, 'm') ? $n : $n * 12;
        }
        return 100000.0; // "Free Size" etc. go last
    }

    /** Sort size labels from youngest to oldest, removing duplicates. */
    function catalog_sort_sizes(array $labels): array
    {
        $labels = array_values(array_unique(array_filter(array_map(
            static fn ($l) => trim((string) $l),
            $labels
        ), static fn ($l) => $l !== '')));
        usort($labels, static function (string $a, string $b): int {
            return [catalog_size_sort_key($a), $a] <=> [catalog_size_sort_key($b), $b];
        });
        return $labels;
    }

    /**
     * Swatch colour for a colour name. Tries the full name, then each word from
     * the end ("Lavender Grey" → grey is a fallback after "lavender grey").
     */
    function catalog_color_hex(string $name): string
    {
        static $map = [
            'white' => '#FFFFFF', 'off white' => '#FAF6EE', 'ivory' => '#FFFFF0', 'cream' => '#F5EBD7',
            'beige' => '#E8D9C0', 'oatmeal' => '#D9CBB0', 'khaki' => '#C2B280', 'sand' => '#D8C3A5',
            'black' => '#1F1F1F', 'grey' => '#9CA3AF', 'gray' => '#9CA3AF', 'silver' => '#C0C0C0',
            'charcoal' => '#4B4B4B', 'lavender grey' => '#B9B4C7', 'lavender' => '#C8B6E2',
            'lilac' => '#C8A2C8', 'mauve' => '#C2A0B5', 'purple' => '#7E22CE', 'violet' => '#8B5CF6',
            'pink' => '#FFB6C1', 'baby pink' => '#F8C8DC', 'rose pink' => '#E8A0B0', 'rose' => '#E58FA4',
            'peach' => '#FFCBA4', 'coral' => '#FF7F6B', 'red' => '#B91C1C', 'rust' => '#B7472A',
            'maroon' => '#7A1F3D', 'wine' => '#722F37', 'magenta' => '#C0267A', 'orange' => '#EA580C',
            'yellow' => '#FACC15', 'lemon' => '#FFF27A', 'mustard' => '#D4A017', 'gold' => '#C9A24B',
            'brown' => '#7B4B2A', 'green' => '#15803D', 'mint' => '#AEE5CF', 'olive' => '#708238',
            'sea green' => '#2E8B57', 'bottle green' => '#0B5D3B', 'teal' => '#14807A', 'aqua' => '#7FD6D0',
            'turquoise' => '#40C4C0', 'sky blue' => '#87CEEB', 'blue' => '#3B82F6', 'royal blue' => '#2747C4',
            'denim' => '#2563EB', 'navy' => '#1E3A8A', 'navy blue' => '#1E3A8A',
        ];
        $key = strtolower(trim(preg_replace('/\s+/', ' ', $name) ?? ''));
        if (isset($map[$key])) {
            return $map[$key];
        }
        $words = explode(' ', $key);
        for ($i = count($words) - 1; $i >= 0; $i--) {
            if (isset($map[$words[$i]])) {
                return $map[$words[$i]];
            }
        }
        return '#D9D2CC';
    }

    /**
     * Turn a comma / new-line separated list of colours into clean, unique names.
     * "cream, lavender grey\nAqua" → ["Cream", "Lavender Grey", "Aqua"]
     */
    function catalog_parse_colors(string $raw): array
    {
        $out = [];
        foreach (preg_split('/[,\n\r]+/', $raw) ?: [] as $c) {
            $c = trim(preg_replace('/\s+/', ' ', $c) ?? '');
            if ($c === '') {
                continue;
            }
            $c = mb_convert_case($c, MB_CASE_TITLE, 'UTF-8');
            $out[strtolower($c)] = mb_substr($c, 0, 60);
        }
        return array_values($out);
    }
}
