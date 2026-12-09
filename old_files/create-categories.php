
<?php

require_once __DIR__ . '/auth.php';

// Datenbankverbindung laden
require_once dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/config.php';

try {
    $pdo->beginTransaction();

    // Hauptkategorie anlegen oder vorhandene ID zurückgeben
    function getOrCreateCategory($pdo, $name, $parentId = null, $sortOrder = 0)
    {

        if ($parentId === null) {
            $stmt = $pdo->prepare(
                'SELECT id FROM categories
                 WHERE name = ? AND parent_id IS NULL'
            );
            $stmt->execute([$name]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT id FROM categories
                 WHERE name = ? AND parent_id = ?'
            );
            $stmt->execute([$name, $parentId]);
        }

        $id = $stmt->fetchColumn();

        if ($id !== false) {
            return (int) $id;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO categories (name, parent_id, sort_order)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$name, $parentId, $sortOrder]);

        return (int) $pdo->lastInsertId();
    }

    // Hauptkategorien
    $medsId = getOrCreateCategory($pdo, 'Meds', null, 1);
    $anatomieId = getOrCreateCategory($pdo, 'Anatomie', null, 2);

    // Unterkategorie
    $analgetikaId = getOrCreateCategory(
        $pdo,
        'Analgetika',
        $medsId,
        1
    );

    $pdo->commit();

    echo '<h2>Kategorien erfolgreich angelegt!</h2>';
    echo '<ul>';
    echo '<li>Meds (ID: ' . $medsId . ')</li>';
    echo '<li>└── Analgetika (ID: ' . $analgetikaId . ')</li>';
    echo '<li>Anatomie (ID: ' . $anatomieId . ')</li>';
    echo '</ul>';
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    http_response_code(500);
    echo 'Fehler beim Anlegen der Kategorien.';
}
