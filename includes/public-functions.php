<?php
/**
 * INFERNO LEGEND — shared helpers for public pages.
 * Keep presentation helpers here so every public page formats data consistently.
 */

/** Escape database or user-provided text before writing it into HTML. */
function il_escape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Convert a stored local upload path or a full URL into a browser URL. */
function il_public_image_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }

    // Only allow web URLs or local project-relative paths.
    if (filter_var($path, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $path : '';
    }

    return '/inferno-legend/' . ltrim($path, '/');
}

/** Turn a database status into a readable label. */
function il_status_label(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

/** Format a nullable date without showing an epoch date for missing values. */
function il_format_date(?string $value, string $format = 'd M Y, h:i A'): string
{
    if (!$value || $value === '0000-00-00 00:00:00') {
        return 'To be announced';
    }

    $timestamp = strtotime($value);
    return $timestamp === false ? 'To be announced' : date($format, $timestamp);
}

/** Return a short, safe preview of announcement text. */
function il_excerpt(?string $text, int $length = 150): string
{
    $plainText = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)) ?? '');
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($plainText, 0, $length, '…', 'UTF-8');
    }

    return strlen($plainText) > $length ? substr($plainText, 0, $length - 3) . '...' : $plainText;
}
