<?php
declare(strict_types=1);

function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }

    if (is_array($value) || is_resource($value)) {
        throw new InvalidArgumentException('HTML output values must be scalar or stringable.');
    }

    if (is_object($value) && !$value instanceof Stringable) {
        throw new InvalidArgumentException('HTML output objects must implement Stringable.');
    }

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
        'UTF-8',
        false
    );
}
