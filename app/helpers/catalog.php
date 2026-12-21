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

    /**
     * Size chart, one row per standard size label (same labels as the admin
     * size tick-boxes and the shop's Age filter). Measurements are of the child,
     * in inches, except height in cm. Used by the Size Guide page, the size guide
     * pop-up and the product page's Size Guide tab.
     *
     * @return array<int, array{size:string, age:string, chest:string, waist:string, length:string, height:string}>
     */
    function catalog_size_chart(): array
    {
        $rows = [
            // size     age label         chest      waist    length     height (cm)
            ['0-3M',   '0 - 3 Months',   '16"',     '16"',   '12 - 13"', '50 - 60'],
            ['3-6M',   '3 - 6 Months',   '17"',     '17"',   '13 - 14"', '60 - 68'],
            ['6-12M',  '6 - 12 Months',  '18 - 19"', '18"',  '15 - 16"', '68 - 76'],
            ['12-18M', '12 - 18 Months', '19 - 20"', '19"',  '17 - 18"', '76 - 82'],
            ['18-24M', '18 - 24 Months', '20"',     '19.5"', '18 - 19"', '82 - 88'],
            ['1-2Y',   '1 - 2 Years',    '20 - 21"', '20"',  '18 - 20"', '78 - 86'],
            ['2-3Y',   '2 - 3 Years',    '21 - 22"', '21"',  '21 - 23"', '86 - 94'],
            ['3-4Y',   '3 - 4 Years',    '22 - 23"', '22"',  '24 - 26"', '94 - 102'],
            ['4-5Y',   '4 - 5 Years',    '23 - 24"', '23"',  '26 - 28"', '102 - 110'],
            ['5-6Y',   '5 - 6 Years',    '24 - 25"', '24"',  '29 - 31"', '110 - 118'],
            ['6-7Y',   '6 - 7 Years',    '25 - 26"', '24.5"', '31 - 33"', '118 - 124'],
            ['7-8Y',   '7 - 8 Years',    '26 - 27"', '25"',  '33 - 35"', '124 - 130'],
            ['8-9Y',   '8 - 9 Years',    '27 - 28"', '25.5"', '35 - 37"', '130 - 136'],
            ['9-10Y',  '9 - 10 Years',   '28 - 29"', '26"',  '37 - 39"', '136 - 142'],
        ];
        return array_map(
            static fn (array $r) => array_combine(['size', 'age', 'chest', 'waist', 'length', 'height'], $r),
            $rows
        );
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
