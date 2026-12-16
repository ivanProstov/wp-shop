<?php
/**
 * Иконки шапки. Те же контуры, что в assets/js/render.js.
 */

function magazin_icon(string $name, int $size = 20): string {
    $paths = [
        'heart' => '<path d="M12 20.5s-7.5-4.6-9.2-9.3C1.7 8 3.4 4.8 6.6 4.5c2-.2 3.7.9 5.4 3 1.7-2.1 3.4-3.2 5.4-3 3.2.3 4.9 3.5 3.8 6.7-1.7 4.7-9.2 9.3-9.2 9.3z"/>',
        'cart' => '<path d="M3 4h2.2l2.1 10.2a1.5 1.5 0 0 0 1.5 1.2h8.2a1.5 1.5 0 0 0 1.5-1.1L20.4 8H6.2"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>',
        'burger' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'user' => '<circle cx="12" cy="8" r="3.2"/><path d="M5.5 19.2a6.5 6.5 0 0 1 13 0"/>',
    ];
    $body = $paths[$name] ?? '';
    return sprintf(
        '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
        $size,
        $body
    );
}
