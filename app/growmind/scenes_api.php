<?php
/**
 * Script workspace (scenes.php): the scenes of "Before the Final Move", editable by the client and the studio.
 * The original text (data/scenes.json, from the client PDF) never changes; every save is a new version.
 * Only the studio approves a version; saving a new version after approval returns the scene to "edited".
 *
 * GET  ?action=state            scenes: original, current text, revision, status, pinned brainstorm cards
 * GET  ?action=history&id=S01   the last 30 versions of a scene
 * POST ?action=save             {id, text, base, note}   409 {conflict:{...}} when base is not the latest
 * POST ?action=approve          {id, revision}            studio only; must name the latest revision
 */
require __DIR__.'/common.php';
require_once __DIR__.'/storage.php';
require_once __DIR__.'/bs_schema.php';
header('Content-Type: application/json; charset=utf-8');

function out($data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function fail(string $code, int $http = 400): void { out(['error'=>$code], $http); }

$role = gm_role();
if ($role === null) out(['error'=>'auth'], 401);
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? 'Studio' : 'Client');
$csrf = (string)($_SESSION['csrf'] ?? '');
session_write_close();

const SC_TEXT_MAX = 20000;
$seed = [];
foreach (require __DIR__.'/script_seed.php' as $s) $seed[$s['id']] = $s;

function sc_db(): PDO {
    $db = bs_db();
    $db->exec("CREATE TABLE IF NOT EXISTS script_scenes (
        scene_id TEXT PRIMARY KEY, text TEXT NOT NULL, revision INTEGER NOT NULL,
        updated_by TEXT NOT NULL, updated_role TEXT NOT NULL, updated_at TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'edited', approved_by TEXT NOT NULL DEFAULT '', approved_at TEXT NOT NULL DEFAULT '')");
    $db->exec("CREATE TABLE IF NOT EXISTS script_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT, scene_id TEXT NOT NULL, revision INTEGER NOT NULL, text TEXT NOT NULL,
        note TEXT NOT NULL DEFAULT '', updated_by TEXT NOT NULL, updated_role TEXT NOT NULL, updated_at TEXT NOT NULL)");
    $db->exec("CREATE INDEX IF NOT EXISTS script_history_scene ON script_history(scene_id, revision)");
    return $db;
}
function scene_state(PDO $db, string $id, array $seed): array {
    $q = $db->prepare('SELECT * FROM script_scenes WHERE scene_id=?'); $q->execute([$id]);
    $r = $q->fetch(PDO::FETCH_ASSOC);
    return $r ? ['text'=>$r['text'], 'revision'=>(int)$r['revision'], 'updated_by'=>$r['updated_by'], 'updated_role'=>$r['updated_role'],
                 'updated_at'=>$r['updated_at'], 'status'=>$r['status'], 'approved_by'=>$r['approved_by'], 'approved_at'=>$r['approved_at']]
              : ['text'=>$seed[$id]['story'], 'revision'=>0, 'updated_by'=>'', 'updated_role'=>'', 'updated_at'=>'', 'status'=>'original', 'approved_by'=>'', 'approved_at'=>''];
}

try {
    $db = sc_db();
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'state') {
        $cards = $db->query("SELECT c.id, c.scene_id, c.session_id, c.kind, c.body, c.author, c.status, s.title AS session_title,
                             (SELECT COUNT(*) FROM bs_votes v WHERE v.card_id=c.id) AS votes
                             FROM bs_cards c JOIN bs_sessions s ON s.id=c.session_id
                             WHERE c.removed=0 AND c.scene_id IS NOT NULL ORDER BY c.id")->fetchAll(PDO::FETCH_ASSOC);
        $scenes = [];
        foreach ($seed as $id => $s) {
            $pinned = array_values(array_map(fn($c) => ['id'=>(int)$c['id'], 'session'=>(int)$c['session_id'], 'session_title'=>$c['session_title'],
                                     'kind'=>$c['kind'], 'body'=>$c['body'], 'author'=>$c['author'], 'status'=>$c['status'], 'votes'=>(int)$c['votes']],
                                     array_filter($cards, fn($c) => $c['scene_id'] === $id)));
            $scenes[] = ['id'=>$id, 'name'=>$s['name'], 'place'=>$s['place'], 'original'=>$s['story'], 'page'=>$s['page'], 'source'=>$s['source']]
                      + scene_state($db, $id, $seed) + ['ideas'=>$pinned];
        }
        out(['me'=>['name'=>$name, 'role'=>$role], 'now'=>gmdate('c'), 'scenes'=>$scenes]);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'history') {
        $id = (string)($_GET['id'] ?? '');
        if (!isset($seed[$id])) fail('not_found', 404);
        $q = $db->prepare('SELECT revision, text, note, updated_by, updated_role, updated_at FROM script_history WHERE scene_id=? ORDER BY revision DESC LIMIT 30');
        $q->execute([$id]);
        out(['history'=>array_map(fn($r) => $r + ['revision'=>(int)$r['revision']], $q->fetchAll(PDO::FETCH_ASSOC))]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('bad_request');
    if ($csrf === '' || !hash_equals($csrf, (string)($_SERVER['HTTP_X_GROWMIND_TOKEN'] ?? ''))) fail('csrf', 403);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) fail('bad_request');
    $id = (string)($in['id'] ?? '');
    if (!isset($seed[$id])) fail('not_found', 404);
    $now = gmdate('c');

    if ($action === 'save') {
        $text = str_replace("\r\n", "\n", (string)($in['text'] ?? ''));
        $note = trim((string)($in['note'] ?? ''));
        $base = (int)($in['base'] ?? -1);
        if (trim($text) === '' || mb_strlen($text) > SC_TEXT_MAX || mb_strlen($note) > 300 || !mb_check_encoding($text, 'UTF-8')) fail('invalid');
        $db->exec('BEGIN IMMEDIATE');
        $cur = scene_state($db, $id, $seed);
        if ($base !== $cur['revision']) { $db->exec('ROLLBACK'); out(['error'=>'conflict', 'conflict'=>$cur], 409); }
        if ($text === $cur['text']) { $db->exec('ROLLBACK'); out(['saved'=>$cur, 'unchanged'=>true]); }
        $rev = $cur['revision'] + 1;
        $db->prepare("INSERT INTO script_scenes (scene_id, text, revision, updated_by, updated_role, updated_at, status, approved_by, approved_at)
                      VALUES (?,?,?,?,?,?, 'edited', '', '') ON CONFLICT(scene_id) DO UPDATE SET text=excluded.text, revision=excluded.revision,
                      updated_by=excluded.updated_by, updated_role=excluded.updated_role, updated_at=excluded.updated_at, status='edited', approved_by='', approved_at=''")
           ->execute([$id, $text, $rev, $name, $role, $now]);
        $db->prepare('INSERT INTO script_history (scene_id, revision, text, note, updated_by, updated_role, updated_at) VALUES (?,?,?,?,?,?,?)')
           ->execute([$id, $rev, $text, $note, $name, $role, $now]);
        $db->exec('COMMIT');
        out(['saved'=>scene_state($db, $id, $seed)]);
    }

    if ($action === 'approve') {
        if ($role !== 'studio') fail('forbidden', 403);
        $cur = scene_state($db, $id, $seed);
        if ($cur['revision'] === 0) fail('nothing_to_approve', 409);
        if ((int)($in['revision'] ?? -1) !== $cur['revision']) out(['error'=>'conflict', 'conflict'=>$cur], 409);
        $db->prepare("UPDATE script_scenes SET status='approved', approved_by=?, approved_at=? WHERE scene_id=? AND revision=?")
           ->execute([$name, $now, $id, $cur['revision']]);
        out(['saved'=>scene_state($db, $id, $seed)]);
    }

    fail('bad_request');
} catch (Throwable $e) {
    try { $db->exec('ROLLBACK'); } catch (Throwable $e2) {}
    out(['error'=>'server'], 500);
}
