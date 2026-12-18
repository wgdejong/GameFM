<?php
// Milou scoreboard: stores nickname + time in a small SQLite file.
//
//   GET  scores.php            → top 10 (best time per name)
//   GET  scores.php?health=1   → is everything in place? (php, sqlite, writable data folder)
//   POST scores.php            → {"name": "...", "time": 245.3, "version": "3.7.0"}  → your rank + top 10
//
// The data file is kept outside the public www folder when possible (milou-scores/ next to www),
// with a separate file for the test page (www/test) and the real game (www/game).
// Only a nickname and a time are stored; for spam protection a salted hash of the IP address, never the IP itself.

declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const MIN_TIME = 150;        // seconds; faster than this is not realistic
const MAX_TIME = 7200;
const MAX_NAME = 16;
const TOP = 10;
const WAIT = 20;             // seconds between two submissions from the same address

function out(int $code, array $data): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

// which game is this: "game" (live) or "test"
$env = preg_replace('/[^a-z0-9_-]/', '', strtolower(basename(dirname(__DIR__)))) ?: 'game';

function dataDir(): array {
  $override = getenv('MILOU_SCORES_DIR');
  $cands = [];
  if ($override) $cands[] = [$override, 'env'];
  $cands[] = [dirname(__DIR__, 3) . '/milou-scores', 'outside www'];
  $cands[] = [__DIR__ . '/data', 'api/data'];
  foreach ($cands as [$dir, $where]) {
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (is_dir($dir) && is_writable($dir)) {
      if ($where === 'api/data' && !file_exists($dir . '/.htaccess')) {
        @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
      }
      return [$dir, $where];
    }
  }
  return [null, 'none'];
}

// The visitor's address for the spam limit. Behind the hosting's proxy REMOTE_ADDR is the proxy, which changes;
// the proxy adds the real address as the LAST entry of X-Forwarded-For (earlier entries can be made up by the sender).
function client(): string {
  $xff = array_values(array_filter(array_map('trim', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')))));
  $last = $xff ? end($xff) : '';
  return filter_var($last, FILTER_VALIDATE_IP) ? $last : (string)($_SERVER['REMOTE_ADDR'] ?? '');
}

$hasSqlite = extension_loaded('pdo_sqlite');
[$dir, $where] = dataDir();

if (isset($_GET['health'])) {
  $xff = array_filter(array_map('trim', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))));
  out(200, ['ok' => $hasSqlite && $dir !== null, 'php' => PHP_VERSION, 'sqlite' => $hasSqlite, 'data' => $where, 'env' => $env,
            'proxy' => count($xff), 'realip' => isset($_SERVER['HTTP_X_REAL_IP']), 'clientip' => client() !== ($_SERVER['REMOTE_ADDR'] ?? '')]);
}
if (!$hasSqlite || $dir === null) out(503, ['ok' => false, 'error' => 'scorelijst niet beschikbaar']);

try {
  $db = new PDO('sqlite:' . $dir . '/scores-' . $env . '.sqlite');
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec('PRAGMA busy_timeout = 3000');
  $db->exec('CREATE TABLE IF NOT EXISTS scores (id INTEGER PRIMARY KEY, name TEXT NOT NULL, name_key TEXT NOT NULL, time REAL NOT NULL, version TEXT, created TEXT NOT NULL)');
  $db->exec('CREATE INDEX IF NOT EXISTS scores_key ON scores (name_key, time)');
  $db->exec('CREATE TABLE IF NOT EXISTS submits (who TEXT NOT NULL, at INTEGER NOT NULL)');
} catch (Throwable $e) {
  out(500, ['ok' => false, 'error' => 'database niet bereikbaar']);
}

function top(PDO $db): array {
  // best time per name (names compared without capitals)
  $rows = $db->query('SELECT s.name, s.time, s.created FROM scores s
      JOIN (SELECT name_key, MIN(time) AS best FROM scores GROUP BY name_key) b ON b.name_key = s.name_key AND b.best = s.time
      GROUP BY s.name_key ORDER BY s.time ASC LIMIT ' . TOP)->fetchAll(PDO::FETCH_ASSOC);
  return array_map(function ($r) {
    return ['name' => $r['name'], 'time' => round((float)$r['time'], 1), 'date' => substr($r['created'], 0, 10)];
  }, $rows);
}

function lower(string $s): string { return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s); }

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') out(200, ['ok' => true, 'top' => top($db)]);
if ($method !== 'POST') out(405, ['ok' => false, 'error' => 'niet toegestaan']);

$raw = file_get_contents('php://input', false, null, 0, 2000);
$in = json_decode((string)$raw, true);
if (!is_array($in)) out(400, ['ok' => false, 'error' => 'ongeldige aanvraag']);

// name: letters, digits, spaces and . _ - ' ; max 16
$name = trim(preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')) ?? '');
$len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
if ($len < 1 || $len > MAX_NAME || !preg_match("/^[\\p{L}\\p{N} ._'-]+$/u", $name)) {
  out(400, ['ok' => false, 'error' => 'kies een naam van 1 tot ' . MAX_NAME . ' letters of cijfers']);
}
$key = lower($name);
$flat = preg_replace('/[^a-z0-9]/', '', strtr($key, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a']));
foreach (['kut', 'lul', 'fuck', 'shit', 'hoer', 'kanker', 'neuk', 'sex', 'seks', 'nazi', 'hitler', 'tering', 'tyfus', 'pik', 'slet', 'bitch', 'dick', 'cunt', 'porn', 'homo', 'nigg', 'neger', 'flikker', 'mongool', 'kkr'] as $bad) {
  if (strpos($flat, $bad) !== false) out(400, ['ok' => false, 'error' => 'kies een andere naam']);
}

$time = $in['time'] ?? null;
if (!is_numeric($time)) out(400, ['ok' => false, 'error' => 'ongeldige tijd']);
$time = round((float)$time, 1);
if ($time < MIN_TIME || $time > MAX_TIME) out(400, ['ok' => false, 'error' => 'deze tijd telt niet mee']);
$version = substr(preg_replace('/[^0-9.]/', '', (string)($in['version'] ?? '')), 0, 12);

// spam protection: one submission per WAIT seconds per address (salted hash, not the address itself)
$saltFile = $dir . '/salt.txt';
if (!file_exists($saltFile)) @file_put_contents($saltFile, bin2hex(random_bytes(16)));
$salt = (string)@file_get_contents($saltFile);
$who = hash('sha256', $salt . client() . $env);
$now = time();
$db->prepare('DELETE FROM submits WHERE at < ?')->execute([$now - 86400]);
$q = $db->prepare('SELECT COUNT(*) FROM submits WHERE who = ? AND at > ?');
$q->execute([$who, $now - WAIT]);
if ((int)$q->fetchColumn() > 0) out(429, ['ok' => false, 'error' => 'even wachten en probeer het opnieuw']);
$db->prepare('INSERT INTO submits (who, at) VALUES (?, ?)')->execute([$who, $now]);

$db->prepare('INSERT INTO scores (name, name_key, time, version, created) VALUES (?, ?, ?, ?, ?)')
   ->execute([$name, $key, $time, $version, gmdate('Y-m-d H:i:s')]);

// rank of this name's best time
$q = $db->prepare('SELECT MIN(time) FROM scores WHERE name_key = ?');
$q->execute([$key]);
$best = (float)$q->fetchColumn();
$q = $db->prepare('SELECT COUNT(*) FROM (SELECT MIN(time) AS b FROM scores GROUP BY name_key) WHERE b < CAST(? AS REAL)');   // CAST: PDO sends the number as text
$q->execute([$best]);
$rank = (int)$q->fetchColumn() + 1;

out(200, ['ok' => true, 'rank' => $rank, 'best' => round($best, 1), 'improved' => $best >= $time, 'top' => top($db)]);
