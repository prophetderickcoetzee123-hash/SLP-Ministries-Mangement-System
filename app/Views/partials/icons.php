<?php

declare(strict_types=1);

// Central SVG icon set - duotone style, consistent 24x24 viewBox.
// The literal string class="icon" is replaced at render time by icon().

$base = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="icon"';

return [
    'dashboard' => '<svg ' . $base . '><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
    'members'   => '<svg ' . $base . '><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9" r="2.4"/><path d="M15.5 14.4c2.6.3 4.4 1.9 5 4.6"/></svg>',
    'messaging' => '<svg ' . $base . '><path d="M21 12a8 8 0 0 1-8 8H4l2.3-2.9A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4.5"/></svg>',
    'calendar'  => '<svg ' . $base . '><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/><circle cx="12" cy="14.5" r="2.4" fill="currentColor" stroke="none" opacity=".9"/></svg>',
    'birthdays' => '<svg ' . $base . '><path d="M4 20h16M5 20v-6a7 7 0 0 1 14 0v6"/><path d="M12 7v4M10.2 8.8 12 7l1.8 1.8"/><path d="M3 20h18"/></svg>',
    'finance'   => '<svg ' . $base . '><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9.5v.01M18 14.5v.01"/></svg>',
    'gen12'     => '<svg ' . $base . '><circle cx="8" cy="9" r="3"/><circle cx="17" cy="10" r="2.4"/><path d="M2.5 19c.5-3 2.7-4.6 5.5-4.6S13 16 13.5 19"/><path d="M14.5 14.6c2.4.3 4.2 1.7 4.8 4"/></svg>',
    'academy'   => '<svg ' . $base . '><path d="M2.5 9.5 12 5l9.5 4.5L12 14 2.5 9.5z"/><path d="M6.5 11.5V16c0 1.5 2.5 3 5.5 3s5.5-1.5 5.5-3v-4.5"/><path d="M22 9.5V15"/></svg>',
    'lanes'     => '<svg ' . $base . '><circle cx="12" cy="5" r="2.2"/><circle cx="5" cy="18" r="2.2"/><circle cx="19" cy="18" r="2.2"/><path d="M12 7.2v4M12 11.2 6 16M12 11.2l6 4.8"/></svg>',
    'pastoral'  => '<svg ' . $base . '><path d="M12 20s-7-4.4-7-9.6A4 4 0 0 1 12 7.6a4 4 0 0 1 7 2.8C19 15.6 12 20 12 20z"/><path d="M9 12h2l1-2 1.5 4 1-2H16"/></svg>',
    'reports'   => '<svg ' . $base . '><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/><path d="M14.5 8l2 2 4-4.5"/></svg>',
    'documents' => '<svg ' . $base . '><path d="M4 4h6l2 2.5h8V20H4z"/><path d="M9.5 11h6M9.5 14.5h6"/></svg>',
    'settings'  => '<svg ' . $base . '><circle cx="12" cy="12" r="3"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5 5l2.1 2.1M16.9 16.9 19 19M19 5l-2.1 2.1M7.1 16.9 5 19"/></svg>',
    'visitors'   => '<svg ' . $base . '><circle cx="12" cy="8" r="3.4"/><path d="M5.5 19.5c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M18.5 4.5l1 1M19.5 3.5l1 1" opacity=".9"/></svg>',
    'followup'   => '<svg ' . $base . '><path d="M4 12a8 8 0 1 0 2.3-5.6L4 8.5"/><path d="M4 4.5V8.5h4"/><path d="M12 8v4l3 2"/></svg>',
    'hospitality'=> '<svg ' . $base . '><path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 10h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 5.5c0-1 .8-1 .8-2M12 5.5c0-1 .8-1 .8-2"/></svg>',
    'outreach'   => '<svg ' . $base . '><path d="M3 11v3l4 .5V10.5z"/><path d="M7 10.5 18 7v10l-11-3.5"/><path d="M18 8.5a3 3 0 0 1 0 7"/><path d="M6 21h12"/></svg>',
    'sunday_school' => '<svg ' . $base . '><circle cx="12" cy="12" r="4"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>',
    'youth'      => '<svg ' . $base . '><path d="m12 3 2.5 5.2 5.5.7-4 3.9 1 5.5-5-2.7-5 2.7 1-5.5-4-3.9 5.5-.7z"/></svg>',
    'attendance' => '<svg ' . $base . '><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5V3h6v1.5"/><path d="m9 13 2 2 4-4.5"/></svg>',
    'communication' => '<svg ' . $base . '><path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H9l-5 4z"/><path d="M8 8.5h8M8 11.5h5"/></svg>',
    'security'   => '<svg ' . $base . '><path d="M12 3 5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4.5"/></svg>',
    'search'    => '<svg ' . $base . '><circle cx="11" cy="11" r="6.5"/><path d="m20 20-3.8-3.8"/></svg>',
    'bell'      => '<svg ' . $base . '><path d="M6 16v-5a6 6 0 0 1 12 0v5l1.5 2.5h-15z"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>',
    'logout'    => '<svg ' . $base . '><path d="M14 4H6.5A1.5 1.5 0 0 0 5 5.5v13A1.5 1.5 0 0 0 6.5 20H14"/><path d="M10 12h11M18 8.5 21.5 12 18 15.5"/></svg>',
    'chevron'   => '<svg ' . $base . '><path d="m9 6 6 6-6 6"/></svg>',
    'plus'      => '<svg ' . $base . '><path d="M12 5v14M5 12h14"/></svg>',
    'dot'       => '<svg ' . $base . '><circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/></svg>',
];
