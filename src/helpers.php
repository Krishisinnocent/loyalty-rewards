<?php
/** Small functions used by the templates. */
declare(strict_types=1);

use App\Support\Request;
use App\Support\Session;
use App\Support\View;

/** Escapes text before it goes into HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    $url = Request::basePath() . $path;
    return $query === [] ? $url : $url . '?' . http_build_query($query);
}

/** Static file URL; the version number makes browsers fetch updated files. */
function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    return url('/assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Session::csrfToken()) . '">';
}

function nice_date(?string $value): string
{
    return $value === null ? '' : date('j M Y', strtotime($value));
}

function nice_datetime(?string $value): string
{
    return $value === null ? '' : date('j M Y, g:i a', strtotime($value));
}

function points(int $value): string
{
    return number_format($value);
}

/** A coloured status label. The text carries the meaning, not only the colour. */
function badge(string $status): string
{
    $tones = [
        'approved' => 'good', 'active' => 'good', 'fulfilled' => 'good', 'claimed' => 'good',
        'pending' => 'warn', 'requested' => 'warn', 'draft' => 'warn',
        'rejected' => 'bad', 'blocked' => 'bad', 'voided' => 'bad', 'void' => 'bad', 'expired' => 'bad',
        'cancelled' => 'muted', 'unused' => 'muted', 'hidden' => 'muted',
    ];
    $labels = [
        'pending' => 'In review', 'requested' => 'To hand over', 'fulfilled' => 'Handed over',
        'draft' => 'Not activated', 'void' => 'Voided',
    ];
    $label = $labels[$status] ?? ucfirst($status);
    return '<span class="badge badge-' . ($tones[$status] ?? 'muted') . '">' . e($label) . '</span>';
}

function partial(string $name, array $data = []): string
{
    return View::capture("partials/$name", $data);
}
