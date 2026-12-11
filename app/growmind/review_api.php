<?php
/**
 * Client review API. Notes are versioned per mission: a save must name the revision it was based on,
 * and the server refuses it (409, with the current saved copy) if someone saved a newer one meanwhile.
 *
 * GET  ?action=state             all missions' saved notes + who is viewing / editing now
 * GET  ?action=history&mission=  last 20 saves of one mission
 * POST ?action=save              {mission, revision, notes, status}
 * POST ?action=presence          {mission|null, editing}
 */
require __DIR__.'/common.php';
require_once __DIR__.'/storage.php';
header('Content-Type: application/json; charset=utf-8');

function out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$role = gm_role();
if ($role === null) out(['error'=>'auth'], 401);
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? 'الاستوديو' : 'العميل');
$csrf = (string)($_SESSION['csrf'] ?? '');
$sid = substr(hash('sha256', session_id()), 0, 24);
session_write_close(); // do not hold the session lock while polling

const GM_STATUSES = ['pending', 'approved', 'changes', 'question'];
const GM_NOTES_MAX = 60000; // bytes, about 20,000 Arabic characters
const GM_PRESENCE_TTL = 45; // seconds

$seed = require __DIR__.'/review_seed.php';
$ids = array_column($seed, 'id');
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

function row_out(array $r): array {
    return ['mission'=>$r['mission_id'], 'notes'=>$r['notes'], 'status'=>$r['status'], 'revision'=>(int)$r['revision'],
            'updated_by'=>$r['updated_by'], 'updated_at'=>$r['updated_at']];
}

function presence(PDO $db, string $sid): array {
    $db->prepare('DELETE FROM review_presence WHERE seen < ?')->execute([time() - GM_PRESENCE_TTL]);
    $list = [];
    foreach ($db->query('SELECT mission_id, sid, name, editing FROM review_presence ORDER BY name') as $p)
        $list[] = ['mission'=>$p['mission_id'], 'name'=>$p['name'], 'editing'=>(bool)$p['editing'], 'me'=>hash_equals($p['sid'], $sid)];
    return $list;
}

try {
    $db = gm_review_db($ids);

    if ($method === 'GET' && $action === 'state') {
        $notes = [];
        foreach ($db->query('SELECT * FROM review_notes') as $r)
            if (in_array($r['mission_id'], $ids, true)) $notes[$r['mission_id']] = row_out($r);
        out(['me'=>['name'=>$name, 'role'=>$role], 'now'=>gmdate('c'), 'notes'=>$notes, 'presence'=>presence($db, $sid)]);
    }

    if ($method === 'GET' && $action === 'history') {
        $mission = $_GET['mission'] ?? '';
        if (!is_string($mission) || !in_array($mission, $ids, true)) out(['error'=>'mission'], 422);
        $q = $db->prepare('SELECT revision, notes, status, saved_by, saved_at FROM review_history WHERE mission_id=? ORDER BY revision DESC LIMIT 20');
        $q->execute([$mission]);
        out(['mission'=>$mission, 'history'=>array_map(fn($h)=>['revision'=>(int)$h['revision'], 'notes'=>$h['notes'], 'status'=>$h['status'],
            'saved_by'=>$h['saved_by'], 'saved_at'=>$h['saved_at']], $q->fetchAll(PDO::FETCH_ASSOC))]);
    }

    if ($method !== 'POST') out(['error'=>'method'], 405);
    if ($csrf === '' || !hash_equals($csrf, (string)($_SERVER['HTTP_X_GROWMIND_TOKEN'] ?? ''))) out(['error'=>'token'], 403);
    $raw = file_get_contents('php://input', false, null, 0, 200001);
    if (strlen($raw) > 200000) out(['error'=>'size'], 413);
    $data = json_decode($raw, true);
    if (!is_array($data)) out(['error'=>'json'], 422);

    if ($action === 'presence') {
        $mission = $data['mission'] ?? null;
        if ($mission === null) {
            $db->prepare('DELETE FROM review_presence WHERE sid=?')->execute([$sid]);
        } else {
            if (!is_string($mission) || !in_array($mission, $ids, true)) out(['error'=>'mission'], 422);
            $db->prepare('INSERT OR REPLACE INTO review_presence (mission_id, sid, name, editing, seen) VALUES (?,?,?,?,?)')
               ->execute([$mission, $sid, $name, !empty($data['editing']) ? 1 : 0, time()]);
        }
        out(['presence'=>presence($db, $sid)]);
    }

    if ($action === 'save') {
        $mission = $data['mission'] ?? null;
        $revision = $data['revision'] ?? null;
        $notes = $data['notes'] ?? null;
        $status = $data['status'] ?? null;
        if (!is_string($mission) || !in_array($mission, $ids, true)) out(['error'=>'mission'], 422);
        if (!is_int($revision) || $revision < 0) out(['error'=>'revision'], 422);
        if (!is_string($notes) || strlen($notes) > GM_NOTES_MAX || !mb_check_encoding($notes, 'UTF-8')) out(['error'=>'notes'], 422);
        if (!is_string($status) || !in_array($status, GM_STATUSES, true)) out(['error'=>'status'], 422);
        $notes = str_replace("\r\n", "\n", $notes);
        $now = gmdate('c');
        $db->beginTransaction(); // the conditional UPDATE takes the write lock, so the revision check is atomic
        $update = $db->prepare('UPDATE review_notes SET notes=?, status=?, revision=revision+1, updated_by=?, updated_at=? WHERE mission_id=? AND revision=?');
        $update->execute([$notes, $status, $name, $now, $mission, $revision]);
        $current = $db->prepare('SELECT * FROM review_notes WHERE mission_id=?');
        $current->execute([$mission]);
        $row = $current->fetch(PDO::FETCH_ASSOC);
        if (!$update->rowCount()) {
            $db->rollBack();
            out(['error'=>'conflict', 'current'=>row_out($row)], 409);
        }
        $db->prepare('INSERT INTO review_history (mission_id, revision, notes, status, saved_by, saved_role, saved_at) VALUES (?,?,?,?,?,?,?)')
           ->execute([$mission, (int)$row['revision'], $notes, $status, $name, $role, $now]);
        $db->commit();
        out(['saved'=>row_out($row)]);
    }

    out(['error'=>'action'], 404);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('GrowMind review: '.$e->getMessage());
    out(['error'=>'storage'], 503);
}
