<?php
// Milou scoreboard: stores nickname + time in a small SQLite file.
//
//   GET  scores.php            → top 10 (best time per name)
//   GET  scores.php?check=name → may this name be used?
//   GET  scores.php?health=1   → is everything in place? (sqlite, writable data folder, last backup)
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
const TOP = 10;
const WAIT = 20;             // seconds between two submissions from the same address

require __DIR__ . '/common.php';

$hasSqlite = extension_loaded('pdo_sqlite');
[$dir, $where] = dataDir();

if (isset($_GET['health'])) {
  $xff = array_filter(array_map('trim', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))));
  out(200, ['ok' => $hasSqlite && $dir !== null, 'sqlite' => $hasSqlite, 'data' => $where, 'env' => $env, 'backup' => $dir === null ? null : lastBackup($dir, $env),
            'proxy' => count($xff), 'realip' => isset($_SERVER['HTTP_X_REAL_IP']), 'clientip' => client() !== ($_SERVER['REMOTE_ADDR'] ?? '')]);
}
if (!$hasSqlite || $dir === null) out(503, ['ok' => false, 'error' => 'scorelijst niet beschikbaar']);

try {
  $db = openDb($dir, $env);
  backup($db, $dir, $env);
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

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET' && isset($_GET['check'])) {      // may this name be used? (asked at the start of the game)
  $bad = nameError($db, cleanName($_GET['check']));
  out(200, $bad === '' ? ['ok' => true] : ['ok' => false, 'error' => $bad]);
}
if ($method === 'GET') out(200, ['ok' => true, 'top' => top($db)]);
if ($method !== 'POST') out(405, ['ok' => false, 'error' => 'niet toegestaan']);

$raw = file_get_contents('php://input', false, null, 0, 2000);
$in = json_decode((string)$raw, true);
if (!is_array($in)) out(400, ['ok' => false, 'error' => 'ongeldige aanvraag']);

$name = cleanName($in['name'] ?? '');
$bad = nameError($db, $name);
if ($bad !== '') out(400, ['ok' => false, 'error' => $bad]);
$key = lower($name);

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
