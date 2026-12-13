<?php
/** Brainstorm tables, shared by brainstorm_api.php and scenes_api.php. */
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
    // cards pinned to a script scene (added after the first release; older databases get the column here)
    $cols = array_column($db->query('PRAGMA table_info(bs_cards)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('scene_id', $cols, true)) $db->exec('ALTER TABLE bs_cards ADD COLUMN scene_id TEXT');
    $db->exec("CREATE TABLE IF NOT EXISTS bs_votes (card_id INTEGER NOT NULL, voter_uid TEXT NOT NULL, PRIMARY KEY (card_id, voter_uid))");
    return $db;
}
