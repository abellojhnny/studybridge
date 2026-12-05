<?php

declare(strict_types=1);

/** Builds five distinct, subject-labelled local SVG cover options for every course. */
class CourseCover
{
    private const PALETTES = [
        ['#183D72', '#2D68B8', '#75C7D9'],
        ['#234B3C', '#42846A', '#B7D7A8'],
        ['#56356F', '#8A5AA5', '#E1B7D6'],
        ['#8B4A2F', '#C77B43', '#F1C46D'],
        ['#214F5B', '#3C8B91', '#A4D9CC'],
    ];

    /** Return five unique image data URLs for the supplied course. */
    public static function gallery(array $course): array
    {
        $code = trim((string) ($course['course_code'] ?? 'COURSE')) ?: 'COURSE';
        $title = trim((string) ($course['title'] ?? 'Academic Course')) ?: 'Academic Course';
        $category = trim((string) ($course['category_name'] ?? $course['category'] ?? 'Learning')) ?: 'Learning';
        $hash = (int) sprintf('%u', crc32(strtolower($code . '|' . $title . '|' . $category)));

        $images = [];
        for ($index = 0; $index < 5; $index++) {
            $images[] = self::svgDataUrl($code, $title, $category, $index, $hash);
        }
        return $images;
    }

    /** Resolve a saved upload or default gallery index to a browser-ready URL. */
    public static function imageUrl(array $course): string
    {
        $path = trim((string) ($course['thumbnail_path'] ?? ''));
        if (preg_match('/^default:([0-4])$/', $path, $match)) {
            return self::gallery($course)[(int) $match[1]];
        }
        if ($path !== '') {
            return str_starts_with($path, 'uploads/') ? url($path) : $path;
        }
        return self::gallery($course)[0];
    }

    private static function svgDataUrl(string $code, string $title, string $category, int $index, int $hash): string
    {
        [$dark, $mid, $light] = self::PALETTES[($index + ($hash % 5)) % 5];
        $rotation = (($hash >> ($index * 3)) % 30) - 15;
        $safeCode = self::xml($code);
        $titleLines = self::wrapTitle($title);
        $safeCategory = self::xml(mb_strimwidth($category, 0, 32, '…'));
        $variant = $index + 1;
        $dots = '';
        for ($i = 0; $i < 7; $i++) {
            $x = 520 + (($hash >> ($i * 2)) % 390);
            $y = 32 + (($hash >> ($i + 4)) % 340);
            $r = 3 + (($i + $index) % 5);
            $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="' . $light . '" opacity=".28"/>';
        }
        $artwork = self::subjectArtwork($category . ' ' . $title, $light, $hash, $rotation);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 420">'
            . '<defs><linearGradient id="g" x2="1" y2="1"><stop stop-color="' . $dark . '"/><stop offset="1" stop-color="' . $mid . '"/></linearGradient></defs>'
            . '<rect width="960" height="420" fill="url(#g)"/>'
            . '<path d="M570 0h390v420H660z" fill="' . $light . '" opacity=".12"/>'
            . $artwork
            . $dots
            . '<text x="64" y="150" fill="' . $light . '" font-family="Arial,sans-serif" font-size="20" font-weight="700" letter-spacing="3">' . $safeCategory . '</text>'
            . '<text x="64" y="190" fill="#fff" font-family="Arial,sans-serif" font-size="29" font-weight="700">' . $safeCode . '</text>'
            . '<text x="64" y="235" fill="#fff" font-family="Arial,sans-serif" font-size="31" font-weight="700">'
            . '<tspan x="64" dy="0">' . self::xml($titleLines[0]) . '</tspan>'
            . '<tspan x="64" dy="39">' . self::xml($titleLines[1] ?? '') . '</tspan></text>'
            . '<text x="64" y="366" fill="' . $light . '" font-family="Arial,sans-serif" font-size="14" letter-spacing="4" opacity=".9">STUDYBRIDGE  /  COVER ' . $variant . '</text>'
            . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function subjectArtwork(string $subject, string $light, int $hash, int $rotation): string
    {
        $subject = strtolower($subject);
        $variation = $hash % 14;
        if (str_contains($subject, 'mvc') || str_contains($subject, 'php')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity=".84">'
                . '<rect x="650" y="67" width="240" height="284" rx="24" opacity=".55"/><rect x="690" y="103" width="160" height="52" rx="12"/><rect x="690" y="183" width="160" height="52" rx="12"/><rect x="690" y="263" width="160" height="52" rx="12"/>'
                . '<path d="M770 155v28m0 52v28M713 129l13 13 21-25m-34 96 13 13 21-25m-34 96 13 13 21-25"/></g>';
        }
        if (str_contains($subject, 'nursing') || str_contains($subject, 'medical') || str_contains($subject, 'health')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" opacity=".84">'
                . '<path d="M770 70v270m-135-135h270"/><circle cx="770" cy="205" r="126" stroke-width="8" opacity=".6"/></g>';
        }
        if (str_contains($subject, 'chemistry') || str_contains($subject, 'chemical')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" opacity=".84">'
                . '<path d="M735 70h70m-51 0v104l-72 112c-15 23 2 52 30 52h116c28 0 45-29 30-52l-72-112V70"/><path d="M705 258h130m-106-38 21 12m40 17 20-12"/></g>';
        }
        if (str_contains($subject, 'biology') || str_contains($subject, 'anatomy') || str_contains($subject, 'ecology')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity=".84">'
                . '<path d="M770 75c-78 36-78 88 0 126s78 90 0 144m0-270c78 36 78 88 0 126s-78 90 0 144M720 110h100m-121 46h142m-142 90h142m-121 45h100"/></g>';
        }
        if (str_contains($subject, 'engineering') || str_contains($subject, 'mechanical') || str_contains($subject, 'electrical')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" opacity=".84">'
                . '<circle cx="770" cy="210" r="94"/><circle cx="770" cy="210" r="35"/><path d="M770 72v42m0 192v42m138-138h-42m-192 0h-42m236-98-30 30M700 310l-30 30m0-260 30 30m140 200 30 30"/></g>';
        }
        if (str_contains($subject, 'business') || str_contains($subject, 'account') || str_contains($subject, 'management')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" opacity=".78">'
                . '<rect x="654" y="68" width="235" height="280" rx="26" opacity=".45"/><path d="M698 293v-62h32v62m17 0V190h32v103m17 0v-93h32v93m17 0V145h32v148"/>'
                . '<path d="M700 126h128" opacity=".58"/></g>';
        }
        if (str_contains($subject, 'crimin') || str_contains($subject, 'justice') || str_contains($subject, 'law')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity=".8">'
                . '<path d="M770 62 875 104v86c0 70-44 120-105 156-61-36-105-86-105-156v-86z" opacity=".65"/>'
                . '<circle cx="770" cy="185" r="43"/><path d="m739 283 24 24 53-61"/></g>';
        }
        if (str_contains($subject, 'education') || str_contains($subject, 'child') || str_contains($subject, 'teacher')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" opacity=".8">'
                . '<path d="M770 123c-42-36-91-43-137-30v181c48-14 95-5 137 31 42-36 89-45 137-31V93c-46-13-95-6-137 30z"/>'
                . '<path d="M770 124v181m-96-117 53 13m-53 34 53 13m96-60 52-13m-52 47 52-13" opacity=".62"/></g>';
        }
        if (str_contains($subject, 'math') || str_contains($subject, 'statistics')) {
            $points = '670,' . (290 - $variation) . ' 714,' . (240 + $variation) . ' 758,' . (262 - $variation) . ' 804,' . (165 + $variation) . ' 864,120';
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" opacity=".8">'
                . '<rect x="650" y="65" width="240" height="285" rx="26" opacity=".45"/><path d="M688 302V120m0 182h164" opacity=".65"/><polyline points="' . $points . '" stroke-width="13"/>'
                . '<circle cx="714" cy="240" r="8" fill="' . $light . '"/><circle cx="804" cy="165" r="8" fill="' . $light . '"/></g>';
        }
        // Computing and technology subjects use a terminal and code glyph.
        if (str_contains($subject, 'computer') || str_contains($subject, 'information technology') || str_contains($subject, 'cyber') || str_contains($subject, 'web systems') || str_contains($subject, 'programming') || str_contains($subject, 'software')) {
            return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity=".8">'
                . '<rect x="650" y="70" width="240" height="280" rx="25" opacity=".58"/><path d="M650 124h240"/><circle cx="682" cy="98" r="6" fill="' . $light . '"/><circle cx="710" cy="98" r="6" fill="' . $light . '"/>'
                . '<path d="m720 184-38 34 38 34m95-68 38 34-38 34m-42 24 26-104"/></g>';
        }
        return '<g transform="rotate(' . $rotation . ' 770 210)" fill="none" stroke="' . $light . '" stroke-width="10" stroke-linecap="round" stroke-linejoin="round" opacity=".78">'
            . '<rect x="660" y="52" width="220" height="300" rx="26" opacity=".45"/><path d="M700 130h140M700 170h106M700 210h122M700 250h82"/><circle cx="816" cy="296" r="24" fill="' . $light . '"/></g>';
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function wrapTitle(string $title): array
    {
        $words = preg_split('/\s+/', trim($title)) ?: [];
        $lines = ['', ''];
        $line = 0;
        foreach ($words as $word) {
            $candidate = trim($lines[$line] . ' ' . $word);
            if (mb_strwidth($candidate) > 25 && $line === 0) {
                $line = 1;
                $candidate = $word;
            }
            if (mb_strwidth($candidate) > 26) {
                $candidate = mb_strimwidth($candidate, 0, 25, '…');
            }
            $lines[$line] = $candidate;
        }
        return $lines;
    }
}
