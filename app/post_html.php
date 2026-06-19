<?php

/**
 * Làm sạch HTML nội dung bài viết (TinyMCE / editor): whitelist thẻ + thuộc tính cơ bản.
 */
function sanitize_post_html(string $html): string
{
    $html = str_replace("\0", '', $html);
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    libxml_use_internal_errors(true);
    $doc = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<?xml encoding="utf-8"?><div id="__post_root">' . $html . '</div>';
    if (!@$doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
        return '';
    }
    $xpath = new DOMXPath($doc);
    $root = $xpath->query('//*[@id="__post_root"]')->item(0);
    if (!$root) {
        return '';
    }

    post_html_sanitize_node($root, $doc);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return trim($out);
}

/**
 * Hiển thị nội dung: bài cũ (plain text) → nl2br; bài HTML → sanitize.
 */
function format_post_noi_dung(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (!preg_match('/<[a-z][\s\S]*>/i', $raw)) {
        return nl2br(htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    return sanitize_post_html($raw);
}

/** Marker nội bộ — thay cho shortcode trước khi tách nội dung HTML. */
const POST_SOLAR_CALC_MARKER = '{{POST_SOLAR_CALCULATOR}}';

function post_has_solar_calculator_shortcode(string $raw): bool
{
    $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return (bool) preg_match('/\[solar_calculator\]/i', $raw);
}

/**
 * Render widget công cụ tư vấn điện mặt trời (cache trong request).
 */
function render_solar_consult_calculator_widget(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $widgetFile = __DIR__ . '/../views/public/partials/solar_consult_calculator.php';
    if (!is_file($widgetFile)) {
        $cached = '';
        return '';
    }

    ob_start();
    include $widgetFile;
    $cached = ob_get_clean() ?: '';
    return $cached;
}

/**
 * Chuẩn hóa shortcode (kể cả khi TinyMCE bọc trong <p>/<div>) thành marker.
 */
function post_normalize_solar_shortcode(string $raw): string
{
    $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $raw = preg_replace('/<p[^>]*>\s*\[solar_calculator\]\s*<\/p>/iu', POST_SOLAR_CALC_MARKER, $raw);
    $raw = preg_replace('/<div[^>]*>\s*\[solar_calculator\]\s*<\/div>/iu', POST_SOLAR_CALC_MARKER, $raw);
    $raw = preg_replace('/\[solar_calculator\]/iu', POST_SOLAR_CALC_MARKER, $raw);
    return $raw;
}

/**
 * Hiển thị nội dung bài viết, thay shortcode [solar_calculator] bằng widget tư vấn điện mặt trời.
 */
function render_post_noi_dung_with_widgets(string $raw): string
{
    if (!post_has_solar_calculator_shortcode($raw)) {
        return format_post_noi_dung($raw);
    }

    $normalized = post_normalize_solar_shortcode($raw);
    $parts = preg_split(
        '/' . preg_quote(POST_SOLAR_CALC_MARKER, '/') . '/',
        $normalized
    );

    if (!is_array($parts) || count($parts) < 2) {
        $widget = render_solar_consult_calculator_widget();
        $out = format_post_noi_dung($raw);
        return $widget !== '' ? ($out . $widget) : $out;
    }

    $widget = render_solar_consult_calculator_widget();
    $out = '';

    foreach ($parts as $i => $part) {
        if ($i > 0 && $widget !== '') {
            $out .= $widget;
        }
        if (trim($part) !== '') {
            $out .= format_post_noi_dung($part);
        }
    }

    return $out;
}

/**
 * Fallback: thay shortcode còn sót sau sanitize, hoặc tự nhúng theo slug bài viết.
 */
function post_finalize_solar_widget(string $html, string $raw, string $slug = ''): string
{
    if (strpos($html, 'id="solarCalcWidget"') !== false) {
        return $html;
    }

    $widget = render_solar_consult_calculator_widget();
    if ($widget === '') {
        return $html;
    }

    $hasShortcode = post_has_solar_calculator_shortcode($raw);
    $isSolarSlug = ($slug === 'tu-van-lap-he-thong-dien-mat-troi');

    if (!$hasShortcode && !$isSolarSlug) {
        return $html;
    }

    $html = preg_replace('/<p[^>]*>\s*\[solar_calculator\]\s*<\/p>/iu', $widget, $html);
    $html = preg_replace('/\[solar_calculator\]/iu', $widget, $html);

    if (strpos($html, 'id="solarCalcWidget"') === false && $isSolarSlug) {
        $count = 0;
        $html = preg_replace('/(<h3[^>]*>\s*Lưu ý)/iu', $widget . '$1', $html, 1, $count);
        if ($count === 0) {
            $html .= $widget;
        }
    }

    return $html;
}

function post_html_allowed_tags(): array
{
    return [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'blockquote', 'ul', 'ol', 'li', 'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'span', 'div', 'hr', 'pre', 'code',
    ];
}

function post_html_sanitize_node(DOMNode $node, DOMDocument $doc): void
{
    $allowed = array_flip(post_html_allowed_tags());

    $toRemove = [];
    $children = [];
    foreach ($node->childNodes as $c) {
        $children[] = $c;
    }
    foreach ($children as $child) {
        if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
            continue;
        }
        if ($child->nodeType !== XML_ELEMENT_NODE) {
            $toRemove[] = $child;
            continue;
        }
        /** @var DOMElement $el */
        $el = $child;
        $tag = strtolower($el->nodeName);

        if ($tag === 'script' || $tag === 'style' || $tag === 'iframe' || $tag === 'object'
            || $tag === 'embed' || $tag === 'form' || $tag === 'input' || $tag === 'button'
            || $tag === 'link' || $tag === 'meta' || $tag === 'base') {
            $toRemove[] = $el;
            continue;
        }

        if (!isset($allowed[$tag])) {
            while ($el->firstChild) {
                $node->insertBefore($el->firstChild, $el);
            }
            $toRemove[] = $el;
            continue;
        }

        post_html_clean_attributes($el, $tag);
        post_html_sanitize_node($el, $doc);
    }

    foreach ($toRemove as $r) {
        if ($r->parentNode) {
            $r->parentNode->removeChild($r);
        }
    }
}

function post_html_clean_attributes(DOMElement $el, string $tag): void
{
    $attrs = [];
    foreach ($el->attributes as $attr) {
        $attrs[] = $attr->name;
    }
    foreach ($attrs as $name) {
        $ln = strtolower($name);
        if (str_starts_with($ln, 'on')) {
            $el->removeAttribute($name);
            continue;
        }
        if ($ln === 'href' && $tag === 'a') {
            $v = trim($el->getAttribute('href'));
            if ($v !== '' && !preg_match('#^(https?:)?//#i', $v) && strpos($v, '/') !== 0 && strpos($v, './') !== 0) {
                $el->removeAttribute('href');
            }
            continue;
        }
        if ($ln === 'src' && $tag === 'img') {
            $v = trim($el->getAttribute('src'));
            if ($v !== '' && !preg_match('#^(https?:)?//#i', $v) && strpos($v, '/') !== 0 && strpos($v, 'uploads/') !== 0) {
                $el->removeAttribute('src');
            }
            continue;
        }
        if ($ln === 'style') {
            $st = $el->getAttribute('style');
            if ($st !== '' && preg_match('/expression|javascript|@import|url\s*\(\s*["\']?\s*javascript/i', $st)) {
                $el->removeAttribute('style');
            }
            continue;
        }
        if (!in_array($ln, ['class', 'style', 'href', 'src', 'alt', 'title', 'width', 'height', 'colspan', 'rowspan', 'scope'], true)) {
            $el->removeAttribute($name);
        }
    }
}
