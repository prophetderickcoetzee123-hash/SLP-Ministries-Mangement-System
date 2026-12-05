<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Row-level security scope - determines WHICH records a user may see,
 * beyond the module-level permission check. Controllers must apply these
 * scopes to every member/learner/financial query (IDOR protection).
 */
final class Scope
{
    /** Roles that can see every member record. */
    private const ALL_MEMBERS = [
        'apostolic_overseer', 'main_leadership', 'discipleship_training',
        'gen12_head_leader', 'finance_team', 'pastoral_team',
        'care_leader', 'administration_leader',
    ];

    /** Roles restricted to their own member record only. */
    private const SELF_ONLY = ['member', 'academy_instructor'];

    /**
     * SQL WHERE fragment + params limiting member visibility for the current user.
     * Returns ['sql' => 'm.id IN (...)' or '1=1' or 'm.id = ?', 'params' => []]
     * Callers must alias the members table as `m` (or pass their own alias).
     */
    public static function members(string $alias = 'm'): array
    {
        $user = Auth::user();
        $role = $user['role'] ?? 'guest';

        $del = "{$alias}.deleted_at IS NULL";

        if (in_array($role, self::ALL_MEMBERS, true)) {
            return ['sql' => $del, 'params' => []];
        }

        if ($role === 'gen12_group_leader') {
            // Only members of the leader's assigned GEN12 group.
            $groupId = Database::scalar(
                'SELECT gen12_group_id FROM users WHERE id = ?',
                [$user['id']]
            );
            if ($groupId) {
                return ['sql' => "{$alias}.gen12_group_id = ? AND {$del}", 'params' => [(int) $groupId]];
            }
            return ['sql' => '1=0', 'params' => []]; // no group assigned → sees nothing
        }

        if (in_array($role, self::SELF_ONLY, true)) {
            $memberId = Database::scalar(
                'SELECT id FROM members WHERE user_id = ? LIMIT 1',
                [$user['id']]
            );
            return ['sql' => "{$alias}.id = ? AND {$del}", 'params' => [$memberId ? (int) $memberId : 0]];
        }

        // Ministry leaders see members relevant to their department via module perms;
        // default deny for unrecognised roles.
        return ['sql' => '1=0', 'params' => []];
    }

    /** Whether the current user may view a specific member record (IDOR guard). */
    public static function canViewMember(int $memberId): bool
    {
        $scope = self::members('m');
        if ($scope['sql'] === '1=1') return true;
        if ($scope['sql'] === '1=0') return false;

        $row = Database::one(
            "SELECT m.id FROM members m WHERE m.id = ? AND ({$scope['sql']}) LIMIT 1",
            array_merge([$memberId], $scope['params'])
        );
        return $row !== null;
    }
}
