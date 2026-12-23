<?php
/**
 * Icons of the design system (identical in both projects).
 * PHP: <?= icon('home') ?>   JavaScript: <svg class="icon"><use href="#i-home"/></svg>
 */
function icon(string $name): string {
    return '<svg class="icon" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
}

function iconSprite(): string {
    $icons = [
        'home' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/>',
        'calendar' => '<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 4-7 8-7s7 2 8 7"/>',
        'more' => '<path d="M5 12h.01M12 12h.01M19 12h.01" stroke-width="3"/>',
        'screen' => '<path d="M3 5h18v11H3zM9 20h6M12 16v4"/>',
        'play' => '<path d="M3 5h18v14H3zM10 9l5 3-5 3z"/>',
        'settings' => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'swap' => '<path d="M4 8h14l-4-4M20 16H6l4 4"/>',
        'drone' => '<circle cx="5" cy="5" r="3"/><circle cx="19" cy="5" r="3"/><circle cx="5" cy="19" r="3"/><circle cx="19" cy="19" r="3"/><path d="M7 7l3 3M17 7l-3 3M7 17l3-3M17 17l-3-3M10 10h4v4h-4z"/>',
        'pin' => '<path d="M12 21c5-6 7-9 7-12a7 7 0 0 0-14 0c0 3 2 6 7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'battery' => '<path d="M3 8h15v8H3zM21 11v2M6 11v2M10 11v2"/>',
        'file' => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>',
        'database' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.4-1 .8-1 1.7M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'logout' => '<path d="M14 4H5v16h9M10 12h11l-4-4M21 12l-4 4"/>',
        'lock' => '<path d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4"/>',
        'theme' => '<circle cx="12" cy="12" r="8"/><path d="M12 4v16a8 8 0 0 0 0-16z" fill="currentColor"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/>',
        'map' => '<path d="M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14M15 6v14"/>',
        'download' => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'upload' => '<path d="M12 16V5M7 9l5-5 5 5M5 20h14"/>',
    ];
    $symbols = '';
    foreach ($icons as $name => $shape) {
        $symbols .= '<symbol id="i-' . $name . '" viewBox="0 0 24 24">' . $shape . '</symbol>';
    }
    return '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>' . $symbols . '</defs></svg>';
}
