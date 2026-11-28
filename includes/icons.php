<?php
declare(strict_types=1);

/** Decorative, local-only SVG. Callers must retain a translated visible label. */
function ui_icon(string $name, string $size = 'action'): string
{
    static $registry = null;
    static $bodies = [];
    $registry ??= require __DIR__ . '/icon-registry.php';
    $sizes = ['action' => 18, 'nav' => 20, 'section' => 24, 'metric' => 26];
    if (!isset($registry[$name], $sizes[$size])) {
        throw new InvalidArgumentException('Unknown icon identifier or size.');
    }
    if (!isset($bodies[$name])) {
        $source = file_get_contents(__DIR__ . '/../assets/icons/lucide/' . $name . '.svg');
        if ($source === false || !hash_equals($registry[$name], hash('sha256', $source))
            || preg_match('/<svg\b[^>]*>(.*)<\/svg>\s*$/sD', $source, $match) !== 1) {
            throw new RuntimeException('Icon asset integrity failed.');
        }
        $bodies[$name] = $match[1];
    }
    $direction = in_array($name, ['arrow-left', 'log-in', 'log-out'], true) ? ' icon-directional' : '';
    $dimension = $sizes[$size];
    return '<svg class="icon icon-' . $size . $direction . '" data-icon="' . $name
        . '" xmlns="http://www.w3.org/2000/svg" width="' . $dimension . '" height="' . $dimension
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $bodies[$name] . '</svg>';
}

/** State input is mapped to fixed identifiers, never interpolated as SVG or a path. */
function ui_application_icon(string $status): string
{
    return ui_icon(match ($status) {
        'pending' => 'clock-3',
        'approved' => 'circle-check',
        'rejected' => 'circle-x',
        'cancelled' => 'ban',
        default => 'info',
    });
}

/** Error presentation must remain available even during a partial bootstrap failure. */
function ui_error_icon(int $status): string
{
    try {
        return ui_icon(match ($status) {
            403 => 'shield-alert',
            404 => 'info',
            409 => 'triangle-alert',
            429 => 'clock-3',
            default => 'circle-alert',
        }, 'section');
    } catch (Throwable) {
        return '';
    }
}
