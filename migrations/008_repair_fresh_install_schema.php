<?php
/**
 * Migration: 008 - Repair schema of fresh installs
 *
 * Description: setup_database.php used to mark all migrations as executed without creating
 * what migrations 004 to 007 add. This adds whatever is missing. On a complete database
 * it changes nothing.
 */

function up($db) {
    $db->exec('PRAGMA busy_timeout = 10000');

    $tableExists = $db->querySingle("SELECT name FROM sqlite_master WHERE type='table' AND name='pilots'");
    if ($tableExists) {
        $result = $db->query('PRAGMA table_info(pilots)');
        $existing = [];
        while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
            $existing[] = $row['name'];
        }
        $result->finalize();

        $columns = [
            // Migration 004
            'a1_a3_license_id' => 'TEXT',
            'a1_a3_license_valid_until' => 'DATE',
            'a2_license_id' => 'TEXT',
            'a2_license_valid_until' => 'DATE',
            'lock_on_invalid_license' => 'INTEGER NOT NULL DEFAULT 0',
            // Migration 007
            'disabled' => 'INTEGER NOT NULL DEFAULT 0',
        ];
        foreach ($columns as $name => $type) {
            if (!in_array($name, $existing, true)) {
                $db->exec("ALTER TABLE pilots ADD COLUMN $name $type");
            }
        }
    }

    // Migration 005
    $db->exec('CREATE TABLE IF NOT EXISTS documents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        filename TEXT NOT NULL,
        original_filename TEXT NOT NULL,
        file_path TEXT NOT NULL,
        file_size INTEGER NOT NULL,
        uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        uploaded_by INTEGER DEFAULT 1,
        description TEXT
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_documents_uploaded_at ON documents(uploaded_at DESC)');

    // Migration 006
    $db->exec('CREATE TABLE IF NOT EXISTS api_tokens (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        token TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        last_used_at DATETIME,
        expires_at DATETIME,
        is_active INTEGER DEFAULT 1
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_api_tokens_token ON api_tokens(token)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_api_tokens_active ON api_tokens(is_active)');

    return true;
}

function down($db) {
    // Nothing to undo: the schema objects belong to migrations 004 to 007
    return true;
}
