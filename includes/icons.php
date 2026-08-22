<?php
/**
 * Minimal hand-drawn line icon set — avoids pulling in an external icon-font
 * dependency just for a dozen glyphs. Returns raw <svg> markup.
 */
function icon($name, $class = '') {
    $common = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="' . $class . '"';
    $paths = [
        'home'      => '<path d="M4 11.5 12 4l8 7.5"/><path d="M6 10v9a1 1 0 0 0 1 1h4v-6h2v6h4a1 1 0 0 0 1-1v-9"/>',
        'calendar'  => '<rect x="3.5" y="5" width="17" height="16" rx="2.5"/><path d="M3.5 9.5h17"/><path d="M8 3v4M16 3v4"/>',
        'users'     => '<circle cx="9" cy="8.5" r="3"/><path d="M3.5 20c0-3.5 2.5-6 5.5-6s5.5 2.5 5.5 6"/><path d="M15.5 5.5a3 3 0 0 1 0 6"/><path d="M15 14.2c2.6.5 4.5 2.7 4.5 5.8"/>',
        'chart'     => '<path d="M4 20V10M11 20V4M18 20v-7"/><path d="M2.5 20.5h19"/>',
        'more'      => '<circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/>',
        'scan'      => '<path d="M4 8V6a2 2 0 0 1 2-2h2M20 8V6a2 2 0 0 0-2-2h-2M4 16v2a2 2 0 0 0 2 2h2M20 16v2a2 2 0 0 1-2 2h-2"/><path d="M4 12h16"/>',
        'chevron-left'  => '<path d="M14.5 5 8 12l6.5 7"/>',
        'chevron-right' => '<path d="M9.5 5 16 12l-6.5 7"/>',
        'logout'    => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3"/><path d="M14 8l4 4-4 4"/><path d="M18 12H9"/>',
        'check-circle' => '<circle cx="12" cy="12" r="8.5"/><path d="M8 12.3l2.6 2.6L16 9.5"/>',
        'x-circle'  => '<circle cx="12" cy="12" r="8.5"/><path d="M9 9l6 6M15 9l-6 6"/>',
        'clock'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'upload'    => '<path d="M12 16V5M8 9l4-4 4 4"/><path d="M4.5 16v2.5A1.5 1.5 0 0 0 6 20h12a1.5 1.5 0 0 0 1.5-1.5V16"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M16 4l4 4-11 11H5v-4z"/>',
        'trash'     => '<path d="M5 7h14"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/><path d="M7 7l1 13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1l1-13"/>',
        'camera'    => '<path d="M4 8.5A1.5 1.5 0 0 1 5.5 7h2l1-2h7l1 2h2A1.5 1.5 0 0 1 20 8.5v9A1.5 1.5 0 0 1 18.5 19h-13A1.5 1.5 0 0 1 4 17.5z"/><circle cx="12" cy="12.5" r="3.3"/>',
        'user-plus' => '<circle cx="9" cy="8" r="3.3"/><path d="M3.5 20c0-3.5 2.5-6 5.5-6s5.5 2.5 5.5 6"/><path d="M18 8v6M21 11h-6"/>',
        'shield'    => '<path d="M12 3.5 19 6.5v5.2c0 4.4-3 7.6-7 8.8-4-1.2-7-4.4-7-8.8V6.5z"/><path d="M9 12l2 2 4-4.3"/>',
        'download'  => '<path d="M12 4v11M8 11l4 4 4-4"/><path d="M4.5 17v2.5A1.5 1.5 0 0 0 6 21h12a1.5 1.5 0 0 0 1.5-1.5V17"/>',
        'search'    => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M20 20l-4.8-4.8"/>',
        'alert'     => '<path d="M12 3.7 21 19.5H3z"/><path d="M12 10v4"/><circle cx="12" cy="17" r=".15" fill="currentColor" stroke="none"/>',
        'ban'       => '<circle cx="12" cy="12" r="8.5"/><path d="M6.5 6.5l11 11"/>',
        'zap'       => '<path d="M13 3 5 13.5h5.5L11 21l8-11h-6z"/>',
        'qr'        => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2.5v2.5H14zM19 14h1.2v1.2H19M14 19h1.2v1.2H14M17.5 17.5H20V20"/>',
        'copy'      => '<rect x="8.5" y="8.5" width="11" height="11" rx="2"/><path d="M15.5 8.5V6.5A1.5 1.5 0 0 0 14 5H6a1.5 1.5 0 0 0-1.5 1.5v8A1.5 1.5 0 0 0 6 16h2"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M12 3v2.2M12 18.8V21M4.9 4.9l1.5 1.5M17.6 17.6l1.5 1.5M3 12h2.2M18.8 12H21M4.9 19.1l1.5-1.5M17.6 6.4l1.5-1.5"/>',
        'file-csv'  => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 15.5v3M12 15.5v3M14.5 15.5v3"/>',
    ];
    return '<svg ' . $common . '>' . ($paths[$name] ?? $paths['more']) . '</svg>';
}
