<?php

declare(strict_types=1);

// Central navigation definition — single source of truth for the sidebar.
// Each item: [label, icon, path, permission]. Items the user's role cannot
// access are hidden by the sidebar and blocked server-side by the router.
return [
    // Executive
    ['Executive Dashboard',        'dashboard',  '/dashboard',           'dashboard'],

    // People & care
    ['Members',                    'members',    '/members',             'members'],
    ['Visitors',                   'visitors',   '/visitors',            'visitors'],
    ['Follow-Up Centre',           'followup',   '/follow-up',           'followup'],
    ['GEN12 Groups',               'gen12',      '/gen12-groups',        'gen12'],
    ['GEN12 Academy',              'academy',    '/academy',             'academy'],
    ['My Training',                'academy',    '/my-training',         'academy'],
    ['Pastoral Care',              'pastoral',   '/pastoral',            'pastoral'],

    // Leadership lanes & departments
    ['Main Leadership',            'lanes',      '/leadership',          'leadership'],
    ['Discipleship Training',      'academy',    '/discipleship-training','discipleship_training'],
    ['Hospitality',                'hospitality','/hospitality',          'hospitality'],
    ['Care & Follow-Up',           'pastoral',   '/care',                'care'],
    ['Administration',             'documents',  '/administration',      'administration'],
    ['Outreach',                   'messaging',  '/outreach',            'outreach'],
    ['Sunday School',              'academy',    '/sunday-school',       'sunday_school'],
    ['Youth Ministry',             'gen12',      '/youth',               'youth'],

    // Operations
    ['Attendance',                 'attendance', '/attendance',          'attendance'],
    ['Church Calendar',            'calendar',   '/calendar',            'calendar'],
    ['Communication Centre',       'messaging',  '/communications',       'communication'],
    ['Finance',                    'finance',    '/finance',             'finance'],

    // Communication
    ['Leadership Line',            'messages',   '/messages',              'messages'],

    // System
    ['Documents',                  'documents',  '/documents',           'documents'],
    ['Security & Users',           'security',   '/security',            'security'],
    ['System Settings',            'settings',   '/settings',            'settings'],
];
