<?php
// Admin of the leaderboard, used by beheer/index.html. Everything except "login" needs a valid session.
//
//   POST beheer.php  {"action": "status" | "login" | "logout" | "rename" | "delete" | "unblock" | "export", ...}
//
// The password is the GitHub secret MILOU_BEHEER_PASSWORD. The deploy only stores its bcrypt hash,
// in milou-scores/beheer-wachtwoord.txt outside the public www folder. Without that file nobody can log in.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const MAX_TRIES = 5;          // wrong passwords per address ...
const TRY_WINDOW = 900;       // ... in 15 minutes
const SESSION_TIME = 7200;    // log in again after 2 hours

require __DIR__ . '/common.php';

// Only our own page can send this header (other sites would need permission first), so they can't act on your behalf.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_X_MILOU'] ?? '') !== 'beheer') out(405, ['ok' => false, 'error' => 'niet toegestaan']);
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 4000), true);
if (!is_array($in)) out(400, ['ok' => false, 'error' => 'ongeldige aanvraag']);
$action = is_string($in['action'] ?? null) ? $in['action'] : '';

[$dir, $where] = dataDir();
if (!extension_loaded('pdo_sqlite') || $dir === null) out(503, ['ok' => false, 'error' => 'scorelijst niet beschikbaar']);
$hash = trim((string)@file_get_contents($dir . '/beheer-wachtwoord.txt'));
if ($hash === '') out(503, ['ok' => false, 'error' => 'er is nog geen beheerwachtwoord ingesteld']);

try { $db = openDb($dir, $env); $db->exec('CREATE TABLE IF NOT EXISTS logins (who TEXT NOT NULL, at INTEGER NOT NULL)'); }
catch (Throwable $e) { out(500, ['ok' => false, 'error' => 'database niet bereikbaar']); }

ini_set('session.use_strict_mode', '1');
session_name('milou_beheer_' . $env);
session_set_cookie_params(['lifetime' => 0, 'path' => dirname($_SERVER['SCRIPT_NAME'] ?? '/') . '/', 'httponly' => true,
                           'secure' => PHP_SAPI !== 'cli-server', 'samesite' => 'Strict']);
session_start();
$mark = hash('sha256', $hash);        // a new password ends old sessions
$in_ok = ($_SESSION['mark'] ?? '') === $mark && ($_SESSION['until'] ?? 0) > time();

if ($action === 'login') {
  $who = hash('sha256', 'login' . $mark . client());
  $now = time();
  $db->prepare('DELETE FROM logins WHERE at < ?')->execute([$now - TRY_WINDOW]);
  $q = $db->prepare('SELECT COUNT(*) FROM logins WHERE who = ?');
  $q->execute([$who]);
  if ((int)$q->fetchColumn() >= MAX_TRIES) out(429, ['ok' => false, 'error' => 'te vaak geprobeerd, wacht een kwartier']);
  $db->prepare('INSERT INTO logins (who, at) VALUES (?, ?)')->execute([$who, $now]);
  if (!is_string($in['password'] ?? null) || !password_verify($in['password'], $hash)) out(403, ['ok' => false, 'error' => 'dat is niet het goede wachtwoord']);
  $db->prepare('DELETE FROM logins WHERE who = ?')->execute([$who]);
  session_regenerate_id(true);
  $_SESSION = ['mark' => $mark, 'until' => $now + SESSION_TIME];
  $in_ok = true;
} elseif (!$in_ok) {
  out(401, ['ok' => false, 'login' => true, 'error' => 'log eerst in']);
}

backup($db, $dir, $env);

if ($action === 'export') {      // everything needed to rebuild the list, to keep on your own computer
  out(200, ['ok' => true, 'env' => $env, 'made' => gmdate('Y-m-d H:i:s'),
            'scores' => $db->query('SELECT name, time, version, created FROM scores ORDER BY id')->fetchAll(PDO::FETCH_ASSOC),
            'blocked' => $db->query('SELECT name FROM blocked ORDER BY name')->fetchAll(PDO::FETCH_COLUMN)]);
}

$key = lower(cleanName($in['name'] ?? ''));

function block(PDO $db, string $name): void {
  $flat = flatName($name);
  if ($flat !== '') $db->prepare('INSERT OR REPLACE INTO blocked (flat, name, created) VALUES (?, ?, ?)')->execute([$flat, $name, gmdate('Y-m-d H:i:s')]);
}
function known(PDO $db, string $key): bool {
  $q = $db->prepare('SELECT COUNT(*) FROM scores WHERE name_key = ?');
  $q->execute([$key]);
  return (int)$q->fetchColumn() > 0;
}

if ($action === 'logout') {
  $_SESSION = [];
  session_destroy();
  out(200, ['ok' => true]);
} elseif ($action === 'rename') {
  $new = cleanName($in['to'] ?? '');
  if (!known($db, $key)) out(404, ['ok' => false, 'error' => 'deze naam staat niet meer op de lijst']);
  if (!validName($new)) out(400, ['ok' => false, 'error' => 'kies een naam van 1 tot ' . MAX_NAME . ' letters of cijfers']);
  if (lower($new) !== $key && known($db, lower($new))) out(409, ['ok' => false, 'error' => 'deze naam staat al op de lijst']);
  $db->beginTransaction();
  $db->prepare('UPDATE scores SET name = ?, name_key = ? WHERE name_key = ?')->execute([$new, lower($new), $key]);
  if (!empty($in['block']) && flatName($new) !== flatName($key)) block($db, cleanName($in['name']));
  $db->commit();
} elseif ($action === 'delete') {
  if (!known($db, $key)) out(404, ['ok' => false, 'error' => 'deze naam staat niet meer op de lijst']);
  $db->beginTransaction();
  $db->prepare('DELETE FROM scores WHERE name_key = ?')->execute([$key]);
  if (!empty($in['block'])) block($db, cleanName($in['name']));
  $db->commit();
} elseif ($action === 'unblock') {
  $db->prepare('DELETE FROM blocked WHERE flat = ?')->execute([flatName($key)]);
} elseif ($action !== 'status' && $action !== 'login') {
  out(400, ['ok' => false, 'error' => 'ongeldige aanvraag']);
}

// every answer carries the full list (all names, not only the top 10)
$rows = $db->query('SELECT s.name, MIN(s.time) AS time, c.n, c.last FROM scores s
    JOIN (SELECT name_key, MIN(time) AS best, COUNT(*) AS n, MAX(created) AS last FROM scores GROUP BY name_key) c ON c.name_key = s.name_key AND c.best = s.time
    GROUP BY s.name_key ORDER BY s.time ASC')->fetchAll(PDO::FETCH_ASSOC);
$list = array_map(fn($r) => ['name' => $r['name'], 'time' => round((float)$r['time'], 1), 'games' => (int)$r['n'], 'last' => substr($r['last'], 0, 10)], $rows);
$blocked = $db->query('SELECT name FROM blocked ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
out(200, ['ok' => true, 'env' => $env, 'list' => $list, 'blocked' => $blocked, 'backup' => lastBackup($dir, $env)]);
