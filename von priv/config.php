<?php

define('DB_PATH', __DIR__ . '/lernkarten.sqlite');

try {
    $pdo = new PDO('sqlite:' . DB_PATH);

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

    $pdo->exec('PRAGMA foreign_keys = ON');
} catch (PDOException $e) {
    error_log('Lernkarten-Datenbank: ' . $e->getMessage());

    http_response_code(500);
    exit('Datenbankverbindung fehlgeschlagen.');
}
