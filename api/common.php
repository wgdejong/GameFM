<?php
// Shared by scores.php (the game) and beheer.php (the admin page). Shows nothing when opened directly.

declare(strict_types=1);

const MAX_NAME = 16;
const KEEP_BACKUPS = 30;      // days with visitors
header_remove('X-Powered-By');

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

function openDb(string $dir, string $env): PDO {
  $db = new PDO('sqlite:' . $dir . '/scores-' . $env . '.sqlite');
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec('PRAGMA busy_timeout = 3000');
  $db->exec('CREATE TABLE IF NOT EXISTS scores (id INTEGER PRIMARY KEY, name TEXT NOT NULL, name_key TEXT NOT NULL, time REAL NOT NULL, version TEXT, created TEXT NOT NULL)');
  $db->exec('CREATE INDEX IF NOT EXISTS scores_key ON scores (name_key, time)');
  $db->exec('CREATE TABLE IF NOT EXISTS submits (who TEXT NOT NULL, at INTEGER NOT NULL)');
  // names the owner doesn't want to see again (set on the admin page)
  $db->exec('CREATE TABLE IF NOT EXISTS blocked (flat TEXT PRIMARY KEY, name TEXT NOT NULL, created TEXT NOT NULL)');
  return $db;
}

// Once a day a copy of the scores, in milou-scores/backup/. A failed backup never stops the game.
function backup(PDO $db, string $dir, string $env): void {
  $map = $dir . '/backup';
  $file = $map . '/scores-' . $env . '-' . gmdate('Y-m-d') . '.sqlite';
  if (file_exists($file)) return;
  try {
    if ((int)$db->query('SELECT COUNT(*) FROM scores')->fetchColumn() === 0) return;     // never push out good copies with empty ones
    if (!is_dir($map)) @mkdir($map, 0700, true);
    $tmp = $map . '/tmp-' . bin2hex(random_bytes(6));
    $db->exec('VACUUM INTO ' . $db->quote($tmp));
    rename($tmp, $file);
    $all = glob($map . '/scores-' . $env . '-*.sqlite') ?: [];
    sort($all);
    foreach (array_slice($all, 0, -KEEP_BACKUPS) as $old) @unlink($old);
  } catch (Throwable $e) {
    if (isset($tmp)) @unlink($tmp);
    error_log('Milou backup: ' . $e->getMessage());
  }
}
function lastBackup(string $dir, string $env): ?string {
  $all = glob($dir . '/backup/scores-' . $env . '-*.sqlite') ?: [];
  sort($all);
  return $all ? substr(basename(end($all), '.sqlite'), -10) : null;
}

function lower(string $s): string { return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s); }

function cleanName($v): string { return is_scalar($v) ? trim(preg_replace('/\s+/u', ' ', (string)$v) ?? '') : ''; }

// the name without spaces and signs, and with 0 → o etc., so "R0t-naam" is the same as "rotnaam"
function flatName(string $name): string {
  return preg_replace('/[^\p{L}\p{N}]/u', '', strtr(lower($name), ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't'])) ?? '';
}

// letters, digits, spaces and . _ - ' ; at least one letter or digit; max 16
function validName(string $name): bool {
  $len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
  return $len >= 1 && $len <= MAX_NAME && preg_match("/^[\\p{L}\\p{N} ._'-]+$/u", $name) === 1 && flatName($name) !== '';
}

const BAD_WORDS = ['kut', 'lul', 'fuck', 'shit', 'hoer', 'kanker', 'neuk', 'sex', 'seks', 'nazi', 'hitler', 'tering', 'tyfus', 'pik', 'slet', 'bitch', 'dick', 'cunt', 'porn', 'homo', 'nigg', 'neger', 'flikker', 'mongool', 'kkr'];

// '' = fine, otherwise the message for the player
function nameError(PDO $db, string $name): string {
  if (!validName($name)) return 'kies een naam van 1 tot ' . MAX_NAME . ' letters of cijfers';
  $flat = flatName($name);
  foreach (BAD_WORDS as $bad) if (strpos($flat, $bad) !== false) return 'kies een andere naam';
  $q = $db->prepare('SELECT COUNT(*) FROM blocked WHERE flat = ?');
  $q->execute([$flat]);
  return (int)$q->fetchColumn() > 0 ? 'kies een andere naam' : '';
}
