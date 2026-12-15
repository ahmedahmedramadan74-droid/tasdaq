<?php
/**
 * Content helpers: HTML sanitiser, slugs, excerpts.
 *
 * The editor sends HTML, and nothing the browser sends is trusted. The same
 * sanitiser runs when an article is saved and again when its body is printed,
 * so an old row that was saved before a rule existed is still cleaned.
 */
declare(strict_types=1);

/** Tags an article body may keep. Everything else is unwrapped or dropped. */
function allowed_tags(): array
{
    return ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'h4',
        'ul', 'ol', 'li', 'blockquote', 'a', 'img', 'figure', 'figcaption',
        'hr', 'code', 'pre', 'div', 'span'];
}

/** Tags whose whole subtree is removed, not unwrapped. */
function dropped_tags(): array
{
    return ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'link', 'meta', 'base',
        'svg', 'math', 'template', 'noscript', 'audio', 'video', 'source'];
}

function sanitize_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    // First pass: drop dangerous elements with their content, in case the DOM
    // parser below fails on something odd.
    $dropped = implode('|', dropped_tags());
    $html = preg_replace('#<\s*(' . $dropped . ')\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html) ?? $html;
    $html = preg_replace('#<\s*(' . $dropped . ')\b[^>]*/?\s*>#is', '', $html) ?? $html;
    $html = preg_replace('#<!--.*?-->#s', '', $html) ?? $html;

    if (trim($html) === '') {
        return '';
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML(
        '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
        . '<body><div id="sanity-root">' . $html . '</div></body></html>',
        LIBXML_NONET
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    if (!$loaded) {
        return '';
    }

    $root = $doc->getElementById('sanity-root');
    if (!$root instanceof DOMElement) {
        return '';
    }

    clean_node($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    $out = trim($out);

    // Quill leaves an empty paragraph behind when the editor is cleared.
    if (preg_match('#^(<p>(<br\s*/?>|\s|&nbsp;)*</p>)+$#i', $out)) {
        return '';
    }
    return $out;
}

function clean_node(DOMNode $node): void
{
    $children = [];
    foreach ($node->childNodes as $child) {
        $children[] = $child;
    }

    foreach ($children as $child) {
        if ($child instanceof DOMText) {
            continue;
        }
        if (!$child instanceof DOMElement) {
            // comments, processing instructions
            $node->removeChild($child);
            continue;
        }

        $tag = strtolower($child->tagName);
        if (in_array($tag, dropped_tags(), true)) {
            $node->removeChild($child);
            continue;
        }
        if (!in_array($tag, allowed_tags(), true)) {
            // Unknown but harmless (for example <table>): keep the text inside.
            clean_node($child);
            while ($child->firstChild) {
                $node->insertBefore($child->firstChild, $child);
            }
            $node->removeChild($child);
            continue;
        }

        clean_attributes($child, $tag);
        clean_node($child);
    }
}

function clean_attributes(DOMElement $el, string $tag): void
{
    $keep = match ($tag) {
        'a' => ['href', 'title'],
        'img' => ['src', 'alt'],
        default => [],
    };

    $remove = [];
    foreach ($el->attributes as $attr) {
        $name = strtolower($attr->name);
        if (!in_array($name, $keep, true)) {
            $remove[] = $attr->name;
        }
    }
    foreach ($remove as $name) {
        $el->removeAttribute($name);
    }

    if ($tag === 'a') {
        $href = trim((string) $el->getAttribute('href'));
        if (!safe_link($href)) {
            $el->removeAttribute('href');
        } else {
            $el->setAttribute('href', $href);
            $el->setAttribute('rel', 'noopener noreferrer');
            if (preg_match('#^https?://#i', $href)) {
                $el->setAttribute('target', '_blank');
            }
        }
        if ($el->getAttribute('title') !== '') {
            $el->setAttribute('title', mb_substr($el->getAttribute('title'), 0, 200));
        }
    }

    if ($tag === 'img') {
        $src = trim((string) $el->getAttribute('src'));
        if (!safe_image($src)) {
            $el->parentNode?->removeChild($el);
            return;
        }
        $el->setAttribute('src', $src);
        $el->setAttribute('alt', mb_substr((string) $el->getAttribute('alt'), 0, 200));
        $el->setAttribute('loading', 'lazy');
    }
}

/** Links may go out, but never through javascript: or data: */
function safe_link(string $href): bool
{
    if ($href === '' || strlen($href) > 2000) {
        return false;
    }
    if (preg_match('#^\s*(javascript|data|vbscript|file)\s*:#i', $href)) {
        return false;
    }
    return (bool) preg_match('#^(https?://|mailto:|tel:|/|\#|[a-z0-9._-]+\.php(\?|$)|[a-z0-9._/-]+\.(jpg|jpeg|png|gif|webp|svg)(\?|$))#i', $href);
}

/** Images must be ours (uploads/ or images/) or a plain https URL. */
function safe_image(string $src): bool
{
    if ($src === '' || strlen($src) > 500) {
        return false;
    }
    if (preg_match('#^\s*(javascript|data|vbscript)\s*:#i', $src)) {
        return false;
    }
    return (bool) preg_match('#^(uploads/|images/|https://)#i', $src);
}

/* ---------------------------------------------------------------------
   Slugs
   --------------------------------------------------------------------- */

function arabic_map(): array
{
    return [
        'ا' => 'a', 'أ' => 'a', 'إ' => 'a', 'آ' => 'a', 'ٱ' => 'a', 'ء' => '',
        'ب' => 'b', 'ت' => 't', 'ث' => 'th', 'ج' => 'j', 'ح' => 'h', 'خ' => 'kh',
        'د' => 'd', 'ذ' => 'dh', 'ر' => 'r', 'ز' => 'z', 'س' => 's', 'ش' => 'sh',
        'ص' => 's', 'ض' => 'd', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh',
        'ف' => 'f', 'ق' => 'q', 'ك' => 'k', 'ل' => 'l', 'م' => 'm', 'ن' => 'n',
        'ه' => 'h', 'ة' => 'h', 'و' => 'w', 'ؤ' => 'w', 'ي' => 'y', 'ى' => 'y',
        'ئ' => 'y', 'ﻻ' => 'la', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3',
        '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];
}

/**
 * Turns a title into a URL slug. Arabic letters are transliterated so the
 * slug stays readable in a URL: "مقال عن غزة" becomes "maqal-an-ghzh".
 */
/**
 * One link word for a page that lives inside index.php: lowercase latin
 * letters, digits and single hyphens. Returns $fallback when nothing is left.
 */
function page_slug(string $value, string $fallback = ''): string
{
    $value = strtr(trim($value), arabic_map());
    $value = mb_strtolower($value, 'UTF-8');
    $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?? '';
    $value = trim((string) preg_replace('/-+/', '-', $value), '-');
    if (mb_strlen($value) > 60) {
        $value = rtrim(mb_substr($value, 0, 60), '-');
    }
    return $value !== '' ? $value : $fallback;
}

/** Comma separated list of link words -> cleaned, unique array. */
function page_slug_list(string $value): array
{
    $out = [];
    foreach (explode(',', $value) as $item) {
        $slug = page_slug($item, '');
        if ($slug !== '') {
            $out[$slug] = true;
        }
    }
    return array_keys($out);
}

function slugify(string $text, int $max = 70): string
{
    $text = trim($text);
    if ($text === '') {
        return 'post';
    }
    // Remove tatweel and Arabic diacritics.
    $text = preg_replace('/[\x{0640}\x{064B}-\x{0652}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text) ?? $text;
    $text = strtr($text, arabic_map());
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? $text;
    $text = trim($text, '-');
    $text = preg_replace('/-+/', '-', $text) ?? $text;
    if ($text === '') {
        $text = 'post';
    }
    if (mb_strlen($text) > $max) {
        $text = rtrim(mb_substr($text, 0, $max), '-');
    }
    return $text;
}

/** Returns a slug that is not used yet in $table. */
function unique_slug(PDO $pdo, string $table, string $base, ?int $ignore_id = null): string
{
    $base = slugify($base);
    $candidate = $base;
    $n = 2;
    while (true) {
        $sql = 'SELECT id FROM ' . $table . ' WHERE slug = ?' . ($ignore_id ? ' AND id <> ?' : '') . ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ignore_id ? [$candidate, $ignore_id] : [$candidate]);
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $candidate = $base . '-' . $n;
        $n++;
        if ($n > 200) {
            return $base . '-' . bin2hex(random_bytes(3));
        }
    }
}

/* ---------------------------------------------------------------------
   Text
   --------------------------------------------------------------------- */

/** Plain text out of stored HTML, safe to print escaped or to trim. */
function plain_text(string $html, int $limit = 0): string
{
    $text = preg_replace('#<(br|/p|/div|/li|/h[1-6])\s*/?>#i', ' ', $html) ?? $html;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $text = trim($text);
    if ($limit > 0 && mb_strlen($text) > $limit) {
        $cut = mb_substr($text, 0, $limit);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $limit * 0.6) {
            $cut = mb_substr($cut, 0, $space);
        }
        $text = rtrim($cut) . '...';
    }
    return $text;
}

/** Meta description fallback when the admin leaves it empty. */
function meta_from_body(string $html, int $limit = 160): string
{
    return plain_text($html, $limit);
}
