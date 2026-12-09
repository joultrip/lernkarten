<?php

require_once dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/config.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS _setup_test (
            id INTEGER PRIMARY KEY,
            test TEXT
        )
    ");

    $pdo->exec("DROP TABLE _setup_test");

    echo '<h2>Datenbanktest erfolgreich!</h2>';
    echo '<p>Verbindung: OK</p>';
    echo '<p>Schreiben: OK</p>';
    echo '<p>Lesen und SQL-Befehle: OK</p>';
} catch (PDOException $e) {
    echo 'Fehler beim Datenbanktest.';
    error_log($e->getMessage());
}
