<?php

declare(strict_types=1);

// Role → permission map. '*' grants everything.
// Permission keys match config/navigation.php module keys.
// Enforced server-side in Router/Auth — hiding UI is not the security boundary.

$allModules = [
    'dashboard', 'members', 'visitors', 'followup', 'gen12', 'academy',
    'leadership', 'discipleship_training', 'hospitality', 'care',
    'administration', 'outreach', 'sunday_school', 'youth', 'attendance',
    'calendar', 'communication', 'finance', 'pastoral', 'documents',
    'reports', 'security', 'settings', 'messages',
];

return [
    // Full authority and oversight over the entire system incl. Academy.
    'apostolic_overseer' => ['*'],

    // Operational management of the Academy + broad church oversight.
    'main_leadership' => [
        'dashboard', 'members', 'visitors', 'followup', 'gen12', 'academy',
        'leadership', 'discipleship_training', 'hospitality', 'care',
        'administration', 'outreach', 'sunday_school', 'youth', 'attendance',
        'calendar', 'communication', 'pastoral', 'documents', 'reports', 'messages',
    ],

    // Independent training oversight lane — full training visibility,
    // does NOT own/override Academy management.
    'discipleship_training' => [
        'dashboard', 'academy', 'discipleship_training', 'gen12',
        'members', 'reports', 'messages',
    ],

    // GEN12 Head Leader — all GEN12 groups + their members' training.
    'gen12_head_leader' => [
        'dashboard', 'gen12', 'academy', 'members', 'visitors',
        'followup', 'attendance', 'reports', 'messages',
    ],

    // GEN12 Group Leader — assigned group only (filtered in controllers).
    'gen12_group_leader' => [
        'dashboard', 'gen12', 'academy', 'members', 'attendance',
    ],

    // Dedicated ministry dashboards.
    'sunday_school_leader' => ['dashboard', 'sunday_school', 'attendance', 'calendar', 'communication', 'messages'],
    'youth_leader'         => ['dashboard', 'youth', 'attendance', 'calendar', 'communication', 'messages'],
    'youth_team_leader'    => ['dashboard', 'youth', 'attendance', 'calendar', 'communication', 'messages'],
    'hospitality_leader'   => ['dashboard', 'hospitality', 'visitors', 'calendar', 'communication', 'messages'],
    'care_leader'          => ['dashboard', 'care', 'followup', 'members', 'messages'],
    'administration_leader'=> ['dashboard', 'administration', 'attendance', 'calendar', 'documents', 'reports', 'messages', 'members', 'gen12', 'leadership'],
    'outreach_leader'      => ['dashboard', 'outreach', 'visitors', 'communication', 'calendar', 'messages'],

    // Functional teams.
    'finance_team'   => ['dashboard', 'finance', 'reports', 'messages', 'members'],
    'pastoral_team'  => ['dashboard', 'pastoral', 'care', 'followup', 'members', 'messages'],
    'academy_instructor' => ['dashboard', 'academy', 'messages'],

    // Church member — own profile & learning journey only.
    'member' => ['dashboard', 'academy'],
];
