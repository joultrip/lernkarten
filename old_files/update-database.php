
<?php

require_once __DIR__ . '/auth.php';

require_once dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/config.php';

try {

    $pdo->beginTransaction();

    // 1. Prüfen, ob die Vorlagenspalte existiert
    $columns = $pdo->query(
        "PRAGMA table_info(categories)"
    )->fetchAll();

    $hasTemplate = false;

    foreach ($columns as $column) {
        if ($column['name'] === 'template') {
            $hasTemplate = true;
            break;
        }
    }

    // Falls nicht vorhanden: ergänzen
    if (!$hasTemplate) {
        $pdo->exec(
            "ALTER TABLE categories ADD COLUMN template TEXT"
        );
    }

    // 2. Tabelle für Tags
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tags (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            description TEXT DEFAULT ''
        )
    ");

    // 3. Verknüpfung zwischen Karten und Tags
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS card_tags (
            card_id INTEGER NOT NULL,
            tag_id INTEGER NOT NULL,

            PRIMARY KEY (card_id, tag_id),

            FOREIGN KEY (card_id)
                REFERENCES cards(id)
                ON DELETE CASCADE,

            FOREIGN KEY (tag_id)
                REFERENCES tags(id)
                ON DELETE CASCADE
        )
    ");

    $pdo->commit();

    // Kontrolle
    $categoryCount = $pdo->query(
        "SELECT COUNT(*) FROM categories"
    )->fetchColumn();

    $tagCount = $pdo->query(
        "SELECT COUNT(*) FROM tags"
    )->fetchColumn();

    echo "<h2>Datenbank erfolgreich erweitert!</h2>";

    echo "<ul>";
    echo "<li>Kategorie-Vorlagen: verfügbar</li>";
    echo "<li>Tag-Tabelle: vorhanden</li>";
    echo "<li>Karten-Tag-Verknüpfung: vorhanden</li>";
    echo "<li>Kategorien: " . (int)$categoryCount . "</li>";
    echo "<li>Tags: " . (int)$tagCount . "</li>";
    echo "</ul>";
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Datenbank-Update: ' . $e->getMessage());

    http_response_code(500);
    echo "Fehler beim Datenbank-Update. Bitte Error-Log prüfen.";
}
