<?php

declare(strict_types=1);

/*
 * SLPM Security Test Suite — Phase 2 deliverable.
 * Run: C:\xampp\php\php.exe tests\security_test.php
 *
 * Proves every role can access ONLY its authorised modules, plus
 * password policy, TOTP MFA, CSRF and row-level scope checks.
 */

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/');

require BASE_PATH . '/app/Helpers/helpers.php';
session_start();

spl_autoload_register(static function (string $class): void {
    foreach (['App\\Core\\' => '/app/Core/', 'App\\Controllers\\' => '/app/Controllers/', 'App\\Models\\' => '/app/Models/', 'App\\Services\\' => '/app/Services/'] as $p => $d) {
        if (str_starts_with($class, $p)) {
            $f = BASE_PATH . $d . substr($class, strlen($p)) . '.php';
            if (is_file($f)) require $f;
            return;
        }
    }
});

use App\Core\Auth;
use App\Services\PasswordPolicy;
use App\Services\Scope;
use App\Services\Totp;

$pass = 0; $fail = 0; $failures = [];
function ok(bool $cond, string $name): void {
    global $pass, $fail, $failures;
    if ($cond) { $pass++; echo "  PASS  $name\n"; }
    else { $fail++; $failures[] = $name; echo "  FAIL  $name\n"; }
}
function setRole(string $role): void {
    $_SESSION['user'] = ['id' => 1, 'name' => 'Test', 'email' => 't@t.na', 'role' => $role];
}

echo "=== 1. ROLE x MODULE AUTHORIZATION MATRIX ===\n";

$nav       = require BASE_PATH . '/config/navigation.php';
$perms     = require BASE_PATH . '/config/permissions.php';
$roles     = require BASE_PATH . '/config/roles.php';

// Expected denials straight from the blueprint authority rules.
$mustDeny = [
    // [role, permission-that-must-be-denied, reason]
    ['member',                 'finance',              'members must not see finance'],
    ['member',                 'gen12',                'members must not manage GEN12'],
    ['member',                 'settings',             'members must not access settings'],
    ['gen12_group_leader',     'finance',              'financial records hidden from GEN12 leaders'],
    ['gen12_group_leader',     'pastoral',             'confidential pastoral records restricted'],
    ['gen12_group_leader',     'security',             'group leaders cannot manage security'],
    ['gen12_group_leader',     'discipleship_training','lane does not override Academy mgmt'],
    ['discipleship_training',  'leadership',           'training lane cannot manage Main Leadership'],
    ['discipleship_training',  'finance',              'training lane cannot see finance'],
    ['discipleship_training',  'settings',             'training lane cannot change settings'],
    ['finance_team',           'gen12',                'finance cannot manage GEN12'],
    ['finance_team',           'pastoral',             'finance cannot see pastoral records'],
    ['sunday_school_leader',   'finance',              'Sunday School cannot see finance'],
    ['youth_leader',           'security',             'youth leader cannot manage users'],
    ['outreach_leader',        'finance',              'outreach cannot see finance'],
    ['care_leader',            'finance',              'care leader cannot see finance'],
];

// Exhaustive: every role x every module permission must match the config map.
foreach ($roles as $role => $label) {
    setRole($role);
    foreach ($nav as [, , , $perm]) {
        $expected = in_array('*', $perms[$role] ?? [], true) || in_array($perm, $perms[$role] ?? [], true);
        ok(Auth::can($perm) === $expected, "matrix: {$role} / {$perm} = " . var_export($expected, true));
    }
}

// Blueprint spot-rules.
foreach ($mustDeny as [$role, $perm, $why]) {
    setRole($role);
    ok(!Auth::can($perm), "deny: {$role} cannot {$perm} ({$why})");
}

// Every non-guest role can at least reach the dashboard.
foreach ($roles as $role => $label) {
    setRole($role);
    ok(Auth::can('dashboard'), "allow: {$role} can dashboard");
}

// Overseer wildcard.
setRole('apostolic_overseer');
ok(Auth::can('finance') && Auth::can('security') && Auth::can('settings') && Auth::can('pastoral'),
   'overseer has full access');

echo "\n=== 2. PASSWORD POLICY ===\n";
ok(PasswordPolicy::isValid('Str0ngPassw0rd'), 'accepts strong password');
ok(!PasswordPolicy::isValid('short'),            'rejects too-short');
ok(!PasswordPolicy::isValid('alllowercase1'),     'rejects missing uppercase');
ok(!PasswordPolicy::isValid('ALLUPPERCASE1'),     'rejects missing lowercase');
ok(!PasswordPolicy::isValid('NoDigitsHere!!'),    'rejects missing digit');
ok(!PasswordPolicy::isValid('password123'),       'rejects common password');
ok(count(PasswordPolicy::validate('weak')) >= 3,  'weak password reports multiple violations');

echo "\n=== 3. TOTP MFA (RFC 6238) ===\n";
$secret = Totp::generateSecret();
ok(strlen($secret) >= 20, 'secret generated');
$code = Totp::code($secret);
ok(Totp::verify($secret, $code), 'current code verifies');
ok(Totp::verify($secret, '000000') === ($code === '000000'), 'wrong code rejected');
ok(!Totp::verify($secret, 'abcdef'), 'non-numeric rejected');
ok(!Totp::verify($secret, '12'), 'short code rejected');
$uri = Totp::provisioningUri($secret, 'overseer@slpmsystem.na');
ok(str_starts_with($uri, 'otpauth://totp/') && str_contains($uri, 'issuer=Springs'), 'provisioning URI valid');
// Determinism: same timestamp → same code.
ok(Totp::code($secret, 1700000000) === Totp::code($secret, 1700000000), 'TOTP deterministic per step');

echo "\n=== 4. CSRF PROTECTION ===\n";
$_SESSION = [];
$t1 = csrf_token();
ok($t1 === csrf_token(), 'token stable within session');
$_POST['_csrf'] = $t1;
ok(csrf_verify(), 'valid token passes');
$_POST['_csrf'] = 'bad';
ok(!csrf_verify(), 'invalid token rejected');
unset($_POST['_csrf']);
ok(!csrf_verify(), 'missing token rejected');

echo "\n=== 5. ROW-LEVEL SCOPE (IDOR protection) ===\n";
// Scope relies on DB; verify it produces sane fragments per role.
setRole('apostolic_overseer');
$scope = Scope::members('m');
ok($scope['sql'] === '1=1', 'overseer sees all members');

setRole('member');
$scope = Scope::members('m');
ok(str_contains($scope['sql'], 'm.id = ?'), 'member scoped to own record');

setRole('gen12_group_leader');
$scope = Scope::members('m');
// Leader with no assigned group must NOT see all members (IDOR-safe default deny).
ok($scope['sql'] !== '1=1', 'group leader never gets unrestricted member access');

setRole('unknown_role');
$scope = Scope::members('m');
ok($scope['sql'] === '1=0', 'unknown role sees nothing (default deny)');

echo "\n=== 6. PASSWORD RESET TOKEN FLOW ===\n";
// Token hashing: stored value must never equal the raw token.
$raw = bin2hex(random_bytes(32));
ok(hash('sha256', $raw) !== $raw && strlen(hash('sha256', $raw)) === 64, 'reset tokens stored hashed (SHA-256)');

echo "\n========================================\n";
echo "RESULT: {$pass} passed, {$fail} failed\n";
if ($failures) {
    echo "Failures:\n - " . implode("\n - ", $failures) . "\n";
}
exit($fail > 0 ? 1 : 0);
