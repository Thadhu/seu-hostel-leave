<?php
declare(strict_types=1);

/* ---------- Database ---------- */
const DB_HOST = 'localhost';
const DB_NAME = 'seu_hostel';
const DB_USER = 'root';
const DB_PASS = '';

/* ---------- Hostel settings (edit freely) ---------- */
const HOSTEL_BLOCKS = ['Block A (Boys)', 'Block B (Boys)', 'Block C (Girls)', 'Block D (Girls)'];
const FACULTIES     = ['Applied Sciences', 'Arts and Culture', 'Engineering', 'Islamic Studies and Arabic Language', 'Management and Commerce', 'Technology'];
const LEAVE_TYPES   = ['Home visit', 'Medical', 'Family emergency', 'Academic or field trip', 'Other'];
const SPECIAL_MOVEMENT_TYPES = [
    'early_departure' => 'Early departure (before 6:00 a.m.)',
    'early_arrival' => 'Early arrival (before 6:00 a.m.)',
    'late_departure' => 'Late departure (after 7:00 p.m.)',
    'late_arrival' => 'Late arrival (after 7:00 p.m.)',
];
const MAX_LEAVE_DAYS = 30;
// Letters, digits, / and - only, 5 to 30 characters (e.g. SEU/IS/21/ICT/045). Tighten this to your real ID format.
const STUDENT_ID_PATTERN = '/^[A-Z0-9\/\-]{5,30}$/';

date_default_timezone_set('Asia/Colombo');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/* Works whether the app sits in the web root or in a sub-folder like /seu-hostel-leave */
$docRoot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$appDir  = str_replace('\\', '/', __DIR__);
define('BASE_URL', ($docRoot !== '' && str_starts_with($appDir, $docRoot)) ? substr($appDir, strlen($docRoot)) : '');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_verify(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function redirect_home(): never {
    $u = current_user();
    redirect(($u && $u['role'] === 'warden') ? 'warden/index.php' : 'student/my_leaves.php');
}

function require_role(string $role): array {
    $u = current_user();
    if (!$u) { flash('Please log in first.', 'warn'); redirect('login.php'); }
    if ($u['role'] !== $role) redirect_home();
    return $u;
}
