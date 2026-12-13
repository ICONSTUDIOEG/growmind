<?php
/**
 * Brainstorming sessions, shared by the client and the studio.
 * A session has a title and a guiding question (optionally tied to one mission). Anyone signed in adds
 * ideas, questions or concerns, and votes. Authors edit or remove their own cards while the session is open.
 * Only the studio triages (status + reply). Closing a session freezes it; the studio can reopen it.
 *
 * GET  ?action=list                 sessions with counts
 * GET  ?action=session&id=          one session, its cards, vote totals and my votes
 * GET  ?action=export&id=           the session as Markdown (download)
 * POST ?action=create               {title, question, mission|null}
 * POST ?action=close|reopen         {id}
 * POST ?action=add                  {session, kind, body}
 * POST ?action=edit                 {id, body}
 * POST ?action=remove               {id}
 * POST ?action=vote                 {id, on}
 * POST ?action=triage               {id, status, reply}            studio only
 */
require __DIR__.'/common.php';
require_once __DIR__.'/storage.php';
header('Content-Type: application/json; charset=utf-8');

function out($data, int $code = 200): void { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function fail(string $code, int $http = 400): void { out(['error'=>$code], $http); }

$role = gm_role();
if ($role === null) out(['error'=>'auth'], 401);
if (!is_string($_SESSION['uid'] ?? null)) $_SESSION['uid'] = bin2hex(random_bytes(12)); // owner key for cards made in this sign-in
$uid = $_SESSION['uid'];
$name = is_string($_SESSION['name'] ?? null) && $_SESSION['name'] !== '' ? $_SESSION['name'] : ($role === 'studio' ? 'Studio' : 'Client');
$csrf = (string)($_SESSION['csrf'] ?? '');
session_write_close();

const BS_KINDS = ['idea', 'question', 'concern'];
const BS_STATUSES = ['new', 'considering', 'adopted', 'parked'];
const BS_BODY_MAX = 2000;      // characters per card
const BS_CARDS_MAX = 500;      // cards per session
const BS_SESSIONS_MAX = 200;

$seed = require __DIR__.'/review_seed.php';
$missionIds = array_column($seed, 'id');
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

function bs_db(): PDO {
    $db = gm_db();
    $db->exec("CREATE TABLE IF NOT EXISTS bs_sessions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL, question TEXT NOT NULL DEFAULT '', mission_id TEXT,
        created_by TEXT NOT NULL, created_role TEXT NOT NULL, created_uid TEXT NOT NULL, created_at TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'open', closed_by TEXT NOT NULL DEFAULT '', closed_at TEXT NOT NULL DEFAULT '')");
    $db->exec("CREATE TABLE IF NOT EXISTS bs_cards (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        session_id INTEGER NOT NULL, kind TEXT NOT NULL, body TEXT NOT NULL,
        author TEXT NOT NULL, author_role TEXT NOT NULL, author_uid TEXT NOT NULL,
        created_at TEXT NOT NULL, updated_at TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'new', reply TEXT NOT NULL DEFAULT '', reply_by TEXT NOT NULL DEFAULT '',
        removed INTEGER NOT NULL DEFAULT 0)");
    $db->exec("CREATE INDEX IF NOT EXISTS bs_cards_session ON bs_cards(session_id)");
    $db->exec("CREATE TABLE IF NOT EXISTS bs_votes (card_id INTEGER NOT NULL, voter_uid TEXT NOT NULL, PRIMARY KEY (card_id, voter_uid))");
    return $db;
}
function clean(string $s, int $max): ?string {
    $s = trim(str_replace("\r\n", "\n", $s));
    if ($s === '' || mb_strlen($s) > $max || !mb_check_encoding($s, 'UTF-8')) return null;
    return $s;
}
function session_row(PDO $db, int $id): array {
    $q = $db->prepare('SELECT * FROM bs_sessions WHERE id=?'); $q->execute([$id]);
    $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) fail('not_found', 404);
    return $r;
}
function card_row(PDO $db, int $id): array {
    $q = $db->prepare('SELECT c.*, s.status AS session_status FROM bs_cards c JOIN bs_sessions s ON s.id=c.session_id WHERE c.id=? AND c.removed=0');
    $q->execute([$id]);
    $r = $q->fetch(PDO::FETCH_ASSOC);
    if (!$r) fail('not_found', 404);
    return $r;
}
function session_out(array $r, string $uid, string $role): array {
    return ['id'=>(int)$r['id'], 'title'=>$r['title'], 'question'=>$r['question'], 'mission'=>$r['mission_id'],
            'created_by'=>$r['created_by'], 'created_role'=>$r['created_role'], 'created_at'=>$r['created_at'],
            'status'=>$r['status'], 'closed_by'=>$r['closed_by'], 'closed_at'=>$r['closed_at'],
            'can_close'=>$role === 'studio' || hash_equals($r['created_uid'], $uid),
            'can_reopen'=>$role === 'studio'];
}

try {
    $db = bs_db();

    if ($method === 'GET' && $action === 'list') {
        $rows = $db->query("SELECT s.*, (SELECT COUNT(*) FROM bs_cards c WHERE c.session_id=s.id AND c.removed=0) AS cards,
                            (SELECT MAX(c.updated_at) FROM bs_cards c WHERE c.session_id=s.id) AS last_activity
                            FROM bs_sessions s ORDER BY (s.status='open') DESC, s.id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $list = [];
        foreach ($rows as $r) $list[] = session_out($r, $uid, $role) + ['cards'=>(int)$r['cards'], 'last_activity'=>$r['last_activity'] ?: $r['created_at']];
        out(['me'=>['name'=>$name, 'role'=>$role], 'now'=>gmdate('c'), 'sessions'=>$list]);
    }

    if ($method === 'GET' && ($action === 'session' || $action === 'export')) {
        $s = session_row($db, (int)($_GET['id'] ?? 0));
        $q = $db->prepare('SELECT c.*, (SELECT COUNT(*) FROM bs_votes v WHERE v.card_id=c.id) AS votes,
                           EXISTS(SELECT 1 FROM bs_votes v WHERE v.card_id=c.id AND v.voter_uid=?) AS mine_vote
                           FROM bs_cards c WHERE c.session_id=? AND c.removed=0 ORDER BY c.id');
        $q->execute([$uid, $s['id']]);
        $cards = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $c)
            $cards[] = ['id'=>(int)$c['id'], 'kind'=>$c['kind'], 'body'=>$c['body'], 'author'=>$c['author'], 'author_role'=>$c['author_role'],
                        'created_at'=>$c['created_at'], 'updated_at'=>$c['updated_at'], 'status'=>$c['status'], 'reply'=>$c['reply'],
                        'reply_by'=>$c['reply_by'], 'votes'=>(int)$c['votes'], 'voted'=>(bool)$c['mine_vote'],
                        'mine'=>hash_equals($c['author_uid'], $uid)];
        if ($action === 'session') out(['me'=>['name'=>$name, 'role'=>$role], 'now'=>gmdate('c'), 'session'=>session_out($s, $uid, $role), 'cards'=>$cards]);

        // Markdown export, cards grouped by kind and ordered by votes
        $label = ['idea'=>'Ideas · أفكار', 'question'=>'Questions · أسئلة', 'concern'=>'Concerns · مخاوف'];
        $st = ['new'=>'new', 'considering'=>'considering', 'adopted'=>'adopted', 'parked'=>'parked'];
        $md = "# ".$s['title']."\n\n";
        if ($s['question'] !== '') $md .= "> ".str_replace("\n", "\n> ", $s['question'])."\n\n";
        $md .= "- Mission: ".($s['mission_id'] ?: '—')."\n- Opened by: ".$s['created_by']." (".$s['created_role'].") · ".$s['created_at']."\n- Status: ".$s['status'].($s['closed_at'] ? " · closed by ".$s['closed_by']." · ".$s['closed_at'] : '')."\n- Exported: ".gmdate('Y-m-d H:i')." UTC\n";
        foreach (BS_KINDS as $k) {
            $group = array_values(array_filter($cards, fn($c) => $c['kind'] === $k));
            if (!$group) continue;
            usort($group, fn($a, $b) => [$b['votes'], $a['id']] <=> [$a['votes'], $b['id']]);
            $md .= "\n## ".$label[$k]."\n\n";
            foreach ($group as $c) {
                $md .= "- **[".$st[$c['status']]."] ".$c['votes']." vote".($c['votes'] === 1 ? '' : 's')."** — ".str_replace("\n", "\n  ", $c['body'])."\n  — ".$c['author']." (".$c['author_role'].")\n";
                if ($c['reply'] !== '') $md .= "  - Studio reply (".$c['reply_by']."): ".str_replace("\n", "\n    ", $c['reply'])."\n";
            }
        }
        header('Content-Type: text/markdown; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.gmdate('Ymd-Hi').'_GMC_BRAINSTORM_S'.str_pad((string)$s['id'], 3, '0', STR_PAD_LEFT).'_v001_DRAFT.md"');
        echo $md; exit;
    }

    if ($method !== 'POST') fail('bad_request');
    if ($csrf === '' || !hash_equals($csrf, (string)($_SERVER['HTTP_X_GROWMIND_TOKEN'] ?? ''))) fail('csrf', 403);
    $in = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($in)) fail('bad_request');
    $now = gmdate('c');

    if ($action === 'create') {
        $title = clean((string)($in['title'] ?? ''), 120);
        $question = trim((string)($in['question'] ?? ''));
        $mission = $in['mission'] ?? null;
        if ($title === null || mb_strlen($question) > 1000) fail('invalid');
        if ($mission !== null && !in_array($mission, $missionIds, true)) fail('invalid');
        if ((int)$db->query('SELECT COUNT(*) FROM bs_sessions')->fetchColumn() >= BS_SESSIONS_MAX) fail('limit', 429);
        $db->prepare('INSERT INTO bs_sessions (title, question, mission_id, created_by, created_role, created_uid, created_at) VALUES (?,?,?,?,?,?,?)')
           ->execute([$title, $question, $mission, $name, $role, $uid, $now]);
        out(['id'=>(int)$db->lastInsertId()]);
    }

    if ($action === 'close' || $action === 'reopen') {
        $s = session_row($db, (int)($in['id'] ?? 0));
        $o = session_out($s, $uid, $role);
        if ($action === 'close' ? !$o['can_close'] : !$o['can_reopen']) fail('forbidden', 403);
        $db->prepare('UPDATE bs_sessions SET status=?, closed_by=?, closed_at=? WHERE id=?')
           ->execute($action === 'close' ? ['closed', $name, $now, $s['id']] : ['open', '', '', $s['id']]);
        out(['ok'=>true]);
    }

    if ($action === 'add') {
        $s = session_row($db, (int)($in['session'] ?? 0));
        if ($s['status'] !== 'open') fail('closed', 409);
        $kind = (string)($in['kind'] ?? '');
        $body = clean((string)($in['body'] ?? ''), BS_BODY_MAX);
        if (!in_array($kind, BS_KINDS, true) || $body === null) fail('invalid');
        $n = $db->prepare('SELECT COUNT(*) FROM bs_cards WHERE session_id=?'); $n->execute([$s['id']]);
        if ((int)$n->fetchColumn() >= BS_CARDS_MAX) fail('limit', 429);
        $db->prepare('INSERT INTO bs_cards (session_id, kind, body, author, author_role, author_uid, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)')
           ->execute([$s['id'], $kind, $body, $name, $role, $uid, $now, $now]);
        out(['id'=>(int)$db->lastInsertId()]);
    }

    if ($action === 'edit' || $action === 'remove') {
        $c = card_row($db, (int)($in['id'] ?? 0));
        $mine = hash_equals($c['author_uid'], $uid);
        if ($c['session_status'] !== 'open' && $role !== 'studio') fail('closed', 409);
        if ($action === 'edit') {
            if (!$mine) fail('forbidden', 403);
            $body = clean((string)($in['body'] ?? ''), BS_BODY_MAX);
            if ($body === null) fail('invalid');
            $db->prepare('UPDATE bs_cards SET body=?, updated_at=? WHERE id=?')->execute([$body, $now, $c['id']]);
        } else {
            if (!$mine && $role !== 'studio') fail('forbidden', 403);
            $db->prepare('UPDATE bs_cards SET removed=1, updated_at=? WHERE id=?')->execute([$now, $c['id']]);
        }
        out(['ok'=>true]);
    }

    if ($action === 'vote') {
        $c = card_row($db, (int)($in['id'] ?? 0));
        if ($c['session_status'] !== 'open') fail('closed', 409);
        if (!empty($in['on'])) $db->prepare('INSERT OR IGNORE INTO bs_votes (card_id, voter_uid) VALUES (?,?)')->execute([$c['id'], $uid]);
        else $db->prepare('DELETE FROM bs_votes WHERE card_id=? AND voter_uid=?')->execute([$c['id'], $uid]);
        $db->prepare('UPDATE bs_cards SET updated_at=? WHERE id=?')->execute([$now, $c['id']]);
        out(['ok'=>true]);
    }

    if ($action === 'triage') {
        if ($role !== 'studio') fail('forbidden', 403);
        $c = card_row($db, (int)($in['id'] ?? 0));
        $status = (string)($in['status'] ?? '');
        $reply = trim(str_replace("\r\n", "\n", (string)($in['reply'] ?? '')));
        if (!in_array($status, BS_STATUSES, true) || mb_strlen($reply) > BS_BODY_MAX) fail('invalid');
        $db->prepare('UPDATE bs_cards SET status=?, reply=?, reply_by=?, updated_at=? WHERE id=?')
           ->execute([$status, $reply, $reply === '' ? '' : $name, $now, $c['id']]);
        out(['ok'=>true]);
    }

    fail('bad_request');
} catch (Throwable $e) {
    out(['error'=>'server'], 500);
}
