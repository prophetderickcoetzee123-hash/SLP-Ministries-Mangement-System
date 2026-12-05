database.php<?php

// Front controller - all requests route through here.

declare(strict_types=1);

define('BASE_PATH', __DIR__);

require BASE_PATH . '/config/config.php';
require BASE_PATH . '/app/Helpers/helpers.php';

// Secure session bootstrap.
session_name('SLPSESSID');
session_set_cookie_params([
    'lifetime' => 60 * 60 * 8,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Baseline security headers on every response.
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if (($_SERVER['HTTPS'] ?? '') === 'on' || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\Core\\'        => '/app/Core/',
        'App\\Controllers\\' => '/app/Controllers/',
        'App\\Models\\'      => '/app/Models/',
        'App\\Services\\'    => '/app/Services/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = BASE_PATH . $dir . substr($class, strlen($prefix)) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

// Determine the base URL path the app is served from (handles subdirectory installs).
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath   = rtrim(str_replace('index.php', '', $scriptName), '/');
define('BASE_URL', $basePath === '' ? '/' : $basePath . '/');

use App\Core\Router;

$router = new Router();

// Auth routes (guest only)
$router->get('/login',             [new App\Controllers\AuthController(), 'showLogin']);
$router->post('/login',            [new App\Controllers\AuthController(), 'login']);
$router->get('/logout',            [new App\Controllers\AuthController(), 'logout']);
$router->get('/forgot-password',   [new App\Controllers\AuthController(), 'showForgot']);
$router->post('/forgot-password',  [new App\Controllers\AuthController(), 'sendReset']);
$router->get('/reset-password',    [new App\Controllers\AuthController(), 'showReset']);
$router->post('/reset-password',   [new App\Controllers\AuthController(), 'resetPassword']);
$router->get('/mfa',               [new App\Controllers\AuthController(), 'showMfa']);
$router->post('/mfa',              [new App\Controllers\AuthController(), 'verifyMfa']);

// Protected application routes
$router->get('/',          [new App\Controllers\DashboardController(), 'index']);
$router->get('/dashboard', [new App\Controllers\DashboardController(), 'index']);

// Module routes - generated from the central navigation map so the sidebar,
// permissions and routes can never drift apart.
// Paths with dedicated controllers - the scaffold loop must skip these or
// its earlier first-match routes would shadow the real implementations.
$dedicatedPaths = ['/members', '/visitors', '/follow-up', '/gen12-groups', '/security', '/academy', '/leadership', '/discipleship-training', '/hospitality', '/care', '/administration', '/outreach', '/sunday-school', '/youth', '/attendance', '/calendar', '/communications', '/finance', '/reports', '/pastoral', '/documents', '/analytics', '/automation', '/search', '/my-portal', '/my-training', '/notifications', '/messages', '/settings'];

foreach (require BASE_PATH . '/config/navigation.php' as [$label, $icon, $path, $permission]) {
    if ($path === '/dashboard' || in_array($path, $dedicatedPaths, true)) {
        continue; // already registered or handled below
    }
    $router->get($path, function () use ($label, $path, $permission) {
        (new App\Controllers\ModuleController())->show($label, $path, $permission);
    });
}

// Members module - dedicated routes (registered after scaffold loop so they win).
$router->get('/members',              [new App\Controllers\MembersController(), 'index']);
$router->get('/members/create',       [new App\Controllers\MembersController(), 'create']);
$router->post('/members/store',       [new App\Controllers\MembersController(), 'store']);
$router->get('/members/export',       [new App\Controllers\MembersController(), 'export']);
$router->post('/members/import',      [new App\Controllers\MembersController(), 'import']);
$router->get('/members/{id}',         [new App\Controllers\MembersController(), 'show']);
$router->get('/members/{id}/edit',    [new App\Controllers\MembersController(), 'edit']);
$router->post('/members/remove-duplicates',[new App\Controllers\MembersController(), 'removeDuplicates']);
$router->post('/members/{id}/update',[new App\Controllers\MembersController(), 'update']);
$router->post('/members/{id}/merge',  [new App\Controllers\MembersController(), 'merge']);
$router->post('/members/{id}/group',  [new App\Controllers\MembersController(), 'assignGroup']);
$router->post('/members/{id}/status', [new App\Controllers\MembersController(), 'updateStatus']);
$router->post('/members/{id}/youth-team', [new App\Controllers\MembersController(), 'assignYouthTeam']);

// GEN12 Groups - dedicated routes.
$router->get('/gen12-groups',                    [new App\Controllers\Gen12Controller(), 'index']);
$router->get('/gen12-groups/create',             [new App\Controllers\Gen12Controller(), 'create']);
$router->post('/gen12-groups/store',             [new App\Controllers\Gen12Controller(), 'store']);
$router->get('/gen12-groups/{id}',               [new App\Controllers\Gen12Controller(), 'show']);
$router->get('/gen12-groups/{id}/edit',          [new App\Controllers\Gen12Controller(), 'edit']);
$router->post('/gen12-groups/{id}/update',       [new App\Controllers\Gen12Controller(), 'update']);
$router->post('/gen12-groups/{id}/members/add',  [new App\Controllers\Gen12Controller(), 'assignMember']);
$router->post('/gen12-groups/{id}/members/remove',[new App\Controllers\Gen12Controller(), 'removeMember']);
$router->post('/gen12-groups/{id}/attendance',   [new App\Controllers\Gen12Controller(), 'recordAttendance']);
$router->post('/gen12-groups/{id}/report',       [new App\Controllers\Gen12Controller(), 'submitReport']);
$router->post('/gen12-groups/{id}/material',     [new App\Controllers\Gen12Controller(), 'uploadMaterial']);
$router->post('/gen12-groups/{id}/feedback',     [new App\Controllers\Gen12Controller(), 'submitFeedback']);
$router->post('/gen12-groups/{id}/support',      [new App\Controllers\Gen12Controller(), 'supportRequest']);

// GEN12 Academy - dedicated routes.
$router->get('/academy',                        [new App\Controllers\AcademyController(), 'index']);
$router->get('/academy/learner/{id}',           [new App\Controllers\AcademyController(), 'learner']);
$router->get('/academy/tracking',               [new App\Controllers\AcademyController(), 'tracking']);
$router->post('/academy/progress',              [new App\Controllers\AcademyController(), 'progress']);
$router->post('/academy/learner/{id}/progression', [new App\Controllers\AcademyController(), 'requestProgression']);
$router->post('/academy/progression/{id}/decide',[new App\Controllers\AcademyController(), 'decideProgression']);
$router->post('/academy/assessment/{id}/review',[new App\Controllers\AcademyController(), 'reviewAssessment']);
$router->get('/academy/assessment/{id}',    [new App\Controllers\AcademyController(), 'assessment']);
$router->post('/academy/enroll/{id}',       [new App\Controllers\AcademyController(), 'enroll']);
$router->post('/academy/enroll/{id}/approve',[new App\Controllers\AcademyController(), 'approveEnrollment']);
$router->post('/academy/enroll/{id}/decline',[new App\Controllers\AcademyController(), 'declineEnrollment']);
$router->post('/academy/learner/{id}/login',  [new App\Controllers\AcademyController(), 'createLogin']);
$router->post('/academy/reset/{id}',        [new App\Controllers\AcademyController(), 'resetAttempts']);
$router->get('/academy/material/{id}/{kind}', [new App\Controllers\MemberPortalController(), 'material']);
$router->get('/academy/quiz-paper/{memberId}/{lessonId}', [new App\Controllers\AcademyController(), 'quizPaper']);
$router->post('/members/{id}/track',       [new App\Controllers\MembersController(), 'activateTracking']);
$router->post('/members/{id}/delete',      [new App\Controllers\MembersController(), 'destroy']);
$router->post('/members/{id}/restore',     [new App\Controllers\MembersController(), 'restore']);
$router->post('/members/{id}/purge',       [new App\Controllers\MembersController(), 'purge']);
$router->post('/visitors/{id}/track',      [new App\Controllers\VisitorsController(), 'activateTracking']);
$router->get('/academy/enrollments',      [new App\Controllers\AcademyController(), 'enrollments']);
$router->post('/academy/learner/{id}/certificate',[new App\Controllers\AcademyController(), 'issueCertificate']);
$router->get('/academy/manage',                 [new App\Controllers\AcademyController(), 'manage']);
$router->post('/academy/manage/course',         [new App\Controllers\AcademyController(), 'saveCourse']);
$router->post('/academy/manage/course/{id}/delete', [new App\Controllers\AcademyController(), 'deleteCourse']);
$router->post('/academy/manage/lesson',         [new App\Controllers\AcademyController(), 'saveLesson']);
$router->post('/academy/manage/lesson/{id}/delete', [new App\Controllers\AcademyController(), 'deleteLesson']);
$router->post('/academy/manage/lesson/{id}/remove-file', [new App\Controllers\AcademyController(), 'removeLessonFile']);
$router->post('/academy/manage/lesson/{id}/toggle-publish', [new App\Controllers\AcademyController(), 'togglePublish']);
$router->get('/academy/progression-queue',      [new App\Controllers\AcademyController(), 'progressionQueue']);
$router->get('/academy/quiz/{id}',           [new App\Controllers\AcademyController(), 'quizPreview']);
$router->post('/academy/quiz/question',        [new App\Controllers\AcademyController(), 'saveQuizQuestion']);
$router->post('/academy/quiz/generate',        [new App\Controllers\AcademyController(), 'generateQuiz']);
$router->post('/academy/quiz/question/{id}/delete',[new App\Controllers\AcademyController(), 'deleteQuizQuestion']);

// Discipleship Training Lane - independent monitoring dashboard.
$router->get('/discipleship-training',              [new App\Controllers\TrainingController(), 'index']);
$router->get('/discipleship-training/reports',      [new App\Controllers\TrainingController(), 'reports']);
$router->post('/discipleship-training/recommend',   [new App\Controllers\TrainingController(), 'recommend']);
$router->post('/discipleship-training/recommend/{id}/resolve', [new App\Controllers\TrainingController(), 'resolve']);

// Main Leadership Centre - dedicated routes.
$router->get('/leadership',                    [new App\Controllers\LeadershipController(), 'index']);
$router->get('/leadership/development',        [new App\Controllers\LeadershipController(), 'development']);
$router->post('/leadership/position',          [new App\Controllers\LeadershipController(), 'savePosition']);
$router->post('/leadership/appoint',           [new App\Controllers\LeadershipController(), 'appoint']);
$router->post('/leadership/meeting',           [new App\Controllers\LeadershipController(), 'saveMeeting']);
$router->post('/leadership/action',            [new App\Controllers\LeadershipController(), 'saveAction']);
$router->post('/leadership/report',            [new App\Controllers\LeadershipController(), 'submitReport']);
$router->post('/leadership/leader',            [new App\Controllers\LeadershipController(), 'updateLeader']);

// Independent lane dashboards (Hospitality, Care, Administration, Outreach).
// Closures bind the lane name since these are fixed paths, not {params}.
foreach (['hospitality', 'care', 'administration', 'outreach'] as $__lane) {
    $router->get('/' . $__lane, function () use ($__lane) {
        (new App\Controllers\LaneController())->show($__lane);
    });
    foreach (['task' => 'saveTask', 'shift' => 'saveShift', 'report' => 'saveReport'] as $__act => $__m) {
        $router->post('/' . $__lane . '/' . $__act, function () use ($__lane, $__m) {
            (new App\Controllers\LaneController())->{$__m}($__lane);
        });
    }
}

// Sunday School - restricted children's ministry.
$router->get('/sunday-school',                    [new App\Controllers\SundaySchoolController(), 'index']);
$router->post('/sunday-school/child',             [new App\Controllers\SundaySchoolController(), 'registerChild']);
$router->post('/sunday-school/class',             [new App\Controllers\SundaySchoolController(), 'saveClass']);
$router->post('/sunday-school/attendance',        [new App\Controllers\SundaySchoolController(), 'recordAttendance']);
$router->post('/sunday-school/lesson',            [new App\Controllers\SundaySchoolController(), 'saveLesson']);
$router->post('/sunday-school/activity',          [new App\Controllers\SundaySchoolController(), 'saveActivity']);
$router->post('/sunday-school/event',             [new App\Controllers\SundaySchoolController(), 'saveEvent']);
$router->post('/sunday-school/incident',          [new App\Controllers\SundaySchoolController(), 'reportIncident']);
$router->post('/sunday-school/comm',              [new App\Controllers\SundaySchoolController(), 'sendComm']);

// Youth Ministry.
$router->get('/youth',                [new App\Controllers\YouthController(), 'index']);
$router->post('/youth/register',      [new App\Controllers\YouthController(), 'register']);
$router->post('/youth/team',          [new App\Controllers\YouthController(), 'saveTeam']);
$router->post('/youth/event',         [new App\Controllers\YouthController(), 'saveEvent']);
$router->post('/youth/attendance',    [new App\Controllers\YouthController(), 'recordAttendance']);
$router->post('/youth/programme',     [new App\Controllers\YouthController(), 'saveProgramme']);
$router->post('/youth/volunteer',     [new App\Controllers\YouthController(), 'saveVolunteer']);
$router->get('/youth/reports',        [new App\Controllers\YouthController(), 'reports']);
$router->post('/youth/visitor',       [new App\Controllers\YouthController(), 'registerVisitor']);
$router->post('/youth/visitor-status',[new App\Controllers\YouthController(), 'visitorStatus']);
$router->post('/youth/follow-up',     [new App\Controllers\YouthController(), 'saveFollowUp']);
$router->post('/youth/report',        [new App\Controllers\YouthController(), 'saveReport']);

// Church Attendance.
$router->get('/attendance',               [new App\Controllers\AttendanceController(), 'index']);
$router->post('/attendance/session',      [new App\Controllers\AttendanceController(), 'saveSession']);
$router->post('/attendance/correct',      [new App\Controllers\AttendanceController(), 'correct']);
$router->get('/attendance/export',        [new App\Controllers\AttendanceController(), 'export']);

// Church Calendar.
$router->get('/calendar',                  [new App\Controllers\CalendarController(), 'index']);
$router->post('/calendar/save',            [new App\Controllers\CalendarController(), 'save']);
$router->post('/calendar/{id}/status',     [new App\Controllers\CalendarController(), 'status']);

// Communication Centre.
$router->get('/communications',              [new App\Controllers\CommunicationController(), 'index']);
$router->post('/communications/send',        [new App\Controllers\CommunicationController(), 'send']);
$router->post('/communications/template',    [new App\Controllers\CommunicationController(), 'saveTemplate']);
$router->post('/communications/{id}/approve',[new App\Controllers\CommunicationController(), 'approve']);
$router->post('/communications/{id}/status', [new App\Controllers\CommunicationController(), 'status']);

// Church Finance.
$router->get('/finance',                   [new App\Controllers\FinanceController(), 'index']);
$router->get('/finance/reports',           [new App\Controllers\FinanceController(), 'reports']);
$router->get('/finance/ledger',            [new App\Controllers\FinanceController(), 'ledger']);
$router->get('/finance/contributions',     [new App\Controllers\FinanceController(), 'contributions']);
$router->get('/finance/contributions/{id}',[new App\Controllers\FinanceController(), 'contributionStatement']);
$router->post('/finance/income',           [new App\Controllers\FinanceController(), 'saveIncome']);
$router->post('/finance/expense',          [new App\Controllers\FinanceController(), 'saveExpense']);
$router->post('/finance/{id}/approve',     [new App\Controllers\FinanceController(), 'approve']);
$router->post('/finance/{id}/reverse',     [new App\Controllers\FinanceController(), 'reverse']);
$router->post('/finance/supplier',         [new App\Controllers\FinanceController(), 'saveSupplier']);
$router->post('/finance/budget',           [new App\Controllers\FinanceController(), 'saveBudget']);

// Reports & Analytics.
$router->get('/reports',                    [new App\Controllers\ReportsController(), 'index']);

// Pastoral Care - restricted confidential module.
$router->get('/pastoral',                   [new App\Controllers\PastoralController(), 'index']);
$router->post('/pastoral/case',             [new App\Controllers\PastoralController(), 'saveCase']);
$router->get('/pastoral/case/{id}',         [new App\Controllers\PastoralController(), 'caseDetail']);
$router->post('/pastoral/case/{id}/update', [new App\Controllers\PastoralController(), 'updateCase']);
$router->post('/pastoral/case/{id}/note',   [new App\Controllers\PastoralController(), 'addNote']);
$router->post('/pastoral/case/{id}/appointment', [new App\Controllers\PastoralController(), 'saveAppointment']);
$router->post('/pastoral/case/{id}/referral',[new App\Controllers\PastoralController(), 'saveReferral']);
$router->post('/pastoral/case/{id}/document',[new App\Controllers\PastoralController(), 'uploadDoc']);

// Document Management.
$router->get('/documents',                 [new App\Controllers\DocumentsController(), 'index']);
$router->post('/documents/upload',         [new App\Controllers\DocumentsController(), 'upload']);
$router->get('/documents/{id}/download',   [new App\Controllers\DocumentsController(), 'download']);
$router->post('/documents/{id}/archive',   [new App\Controllers\DocumentsController(), 'archive']);

// Advanced Analytics.
$router->get('/analytics',                  [new App\Controllers\AnalyticsController(), 'index']);

// Automation & Workflow Engine.
$router->get('/automation',                 [new App\Controllers\AutomationController(), 'index']);
$router->post('/automation/run',            [new App\Controllers\AutomationController(), 'run']);
$router->post('/automation/{id}/toggle',    [new App\Controllers\AutomationController(), 'toggle']);

// Search & Report Builder.
$router->get('/search',                     [new App\Controllers\SearchController(), 'global']);
$router->get('/reports/builder',            [new App\Controllers\SearchController(), 'builder']);

// Member Self-Service Portal.
$router->get('/my-portal',                 [new App\Controllers\MemberPortalController(), 'index']);
$router->get('/my-portal/lesson/{id}',     [new App\Controllers\MemberPortalController(), 'lesson']);
$router->get('/my-portal/lesson/{id}/quiz', [new App\Controllers\MemberPortalController(), 'quizPaper']);
$router->get('/my-training',               [new App\Controllers\MemberPortalController(), 'training']);
$router->get('/my-training/test',          [new App\Controllers\MemberPortalController(), 'test']);
$router->post('/my-training/test',         [new App\Controllers\MemberPortalController(), 'submitTest']);
$router->post('/my-training/next',         [new App\Controllers\MemberPortalController(), 'requestNext']);
$router->post('/my-portal/profile',        [new App\Controllers\MemberPortalController(), 'updateProfile']);
$router->post('/my-portal/preferences',    [new App\Controllers\MemberPortalController(), 'updatePrefs']);
$router->get('/my-portal/certificate/{id}',[new App\Controllers\MemberPortalController(), 'certificate']);
$router->post('/my-portal/prayer',        [new App\Controllers\MemberPortalController(), 'prayerRequest']);
$router->post('/my-portal/rsvp/{id}',     [new App\Controllers\MemberPortalController(), 'eventRsvp']);
$router->get('/my-portal/giving',         [new App\Controllers\MemberPortalController(), 'giving']);
$router->post('/my-portal/message',       [new App\Controllers\MemberPortalController(), 'message']);
$router->post('/my-portal/enroll',        [new App\Controllers\MemberPortalController(), 'requestEnroll']);
$router->get('/my-portal/password',       [new App\Controllers\MemberPortalController(), 'passwordForm']);
$router->post('/my-portal/password',      [new App\Controllers\MemberPortalController(), 'changePassword']);
$router->post('/my-portal/lesson/{id}/quiz',[new App\Controllers\MemberPortalController(), 'submitLessonQuiz']);

// Youth Teams (4 teams under Youth Main Leader).
$router->get('/youth/teams',               [new App\Controllers\YouthTeamsController(), 'index']);
$router->post('/youth/teams/task',         [new App\Controllers\YouthTeamsController(), 'assignTask']);
$router->post('/youth/teams/task/{id}',    [new App\Controllers\YouthTeamsController(), 'updateTask']);

// Notification Centre.
$router->get('/notifications',              [new App\Controllers\NotificationController(), 'index']);
$router->post('/notifications/read-all',    [new App\Controllers\NotificationController(), 'markAll']);
$router->post('/notifications/{id}/read',   [new App\Controllers\NotificationController(), 'markRead']);
$router->post('/notifications/mute',        [new App\Controllers\NotificationController(), 'mute']);

// Internal role-based messaging.
$router->get('/messages',                   [new App\Controllers\MessagesController(), 'index']);
$router->post('/messages/send',             [new App\Controllers\MessagesController(), 'send']);
$router->post('/messages/{id}/read',        [new App\Controllers\MessagesController(), 'markRead']);

// Visitors & Follow-Up CRM - dedicated routes.
$router->get('/welcome',                 [new App\Controllers\VisitorsController(), 'welcome']);
$router->post('/welcome',                [new App\Controllers\VisitorsController(), 'welcomeSubmit']);

// Public Academy enrolment - free link, members only, Overseer/Admin approve.
$router->get('/enroll',                  [new App\Controllers\EnrollController(), 'show']);
$router->post('/enroll',                 [new App\Controllers\EnrollController(), 'submit']);
$router->get('/visitors',                 [new App\Controllers\VisitorsController(), 'index']);
$router->get('/visitors/create',          [new App\Controllers\VisitorsController(), 'create']);
$router->post('/visitors/store',          [new App\Controllers\VisitorsController(), 'store']);
$router->get('/visitors/{id}',            [new App\Controllers\VisitorsController(), 'show']);
$router->post('/visitors/{id}/status',    [new App\Controllers\VisitorsController(), 'updateStatus']);
$router->post('/visitors/{id}/contact',   [new App\Controllers\VisitorsController(), 'logContact']);
$router->post('/visitors/{id}/assign',    [new App\Controllers\VisitorsController(), 'assign']);
$router->post('/visitors/{id}/return',    [new App\Controllers\VisitorsController(), 'returnVisit']);
$router->post('/visitors/{id}/convert',   [new App\Controllers\VisitorsController(), 'convert']);
$router->get('/follow-up',                [new App\Controllers\FollowUpController(), 'index']);
$router->post('/follow-up/{id}/update',   [new App\Controllers\FollowUpController(), 'update']);

// Mark notification read (called via fetch from the bell panel).
$router->post('/notifications/read', function () {
    \App\Core\Database::run('UPDATE notifications SET is_read = 1 WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    echo 'ok';
});

// Dedicated module controllers (registered last so they override scaffolds).
$router->get('/security', [new App\Controllers\SecurityController(), 'index']);
$router->get('/security/logins', [new App\Controllers\SecurityController(), 'logins']);
$router->get('/settings',     [new App\Controllers\SettingsController(), 'index']);
$router->post('/settings/save',[new App\Controllers\SettingsController(), 'save']);
$router->post('/settings/purge-all',[new App\Controllers\SettingsController(), 'purgeAll']);

$router->dispatch();
