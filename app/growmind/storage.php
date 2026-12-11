<?php
declare(strict_types=1);

/**
 * The project's SQLite database, kept outside the public web root (same file api.php uses).
 * Review tables are created on first use; the studio table is left untouched.
 */
function gm_db(): PDO {
    static $db = null;
    if ($db instanceof PDO) return $db;
    $private = dirname(realpath($_SERVER['DOCUMENT_ROOT'])).'/growmind-private-'.substr(hash('sha256', __DIR__), 0, 12);
    if (!is_dir($private) && !@mkdir($private, 0700) && !is_dir($private)) throw new RuntimeException('storage directory unavailable');
    $db = new PDO('sqlite:'.$private.'/missions.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=5000');
    return $db;
}

/** Review tables: one current record per mission, an append-only history, and short-lived presence. */
function gm_review_db(array $missionIds): PDO {
    $db = gm_db();
    $db->exec("CREATE TABLE IF NOT EXISTS review_notes (
        mission_id TEXT PRIMARY KEY,
        notes TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'pending',
        revision INTEGER NOT NULL DEFAULT 0,
        updated_by TEXT NOT NULL DEFAULT '',
        updated_at TEXT NOT NULL DEFAULT '')");
    $db->exec("CREATE TABLE IF NOT EXISTS review_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mission_id TEXT NOT NULL,
        revision INTEGER NOT NULL,
        notes TEXT NOT NULL,
        status TEXT NOT NULL,
        saved_by TEXT NOT NULL,
        saved_role TEXT NOT NULL,
        saved_at TEXT NOT NULL)");
    $db->exec("CREATE INDEX IF NOT EXISTS review_history_mission ON review_history(mission_id, revision)");
    $db->exec("CREATE TABLE IF NOT EXISTS review_presence (
        mission_id TEXT NOT NULL,
        sid TEXT NOT NULL,
        name TEXT NOT NULL,
        editing INTEGER NOT NULL DEFAULT 0,
        seen INTEGER NOT NULL,
        PRIMARY KEY (sid))");
    $seed = $db->prepare('INSERT OR IGNORE INTO review_notes (mission_id) VALUES (?)');
    foreach ($missionIds as $id) $seed->execute([$id]);
    return $db;
}
