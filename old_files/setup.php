<?php

require_once dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/config.php';

try {

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            parent_id INTEGER DEFAULT NULL,
            name TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

            FOREIGN KEY (parent_id)
                REFERENCES categories(id)
                ON DELETE SET NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER NOT NULL,
            front TEXT NOT NULL,
            back TEXT NOT NULL,
            notes TEXT DEFAULT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

            FOREIGN KEY (category_id)
                REFERENCES categories(id)
                ON DELETE RESTRICT
        )
    ");

    $pdo->exec("
        CREATE INDEX IF NOT EXISTS idx_cards_category
        ON cards(category_id)
    ");

    echo '<h2>Tabellen erfolgreich angelegt!</h2>';
    echo '<p>Kategorien: OK</p>';
    echo '<p>Lernkarten: OK</p>';
    echo '<p>Index: OK</p>';
} catch (PDOException $e) {

    error_log($e->getMessage());

    echo 'Fehler beim Anlegen der Tabellen.';
}
