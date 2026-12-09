<?php
$path = dirname($_SERVER['DOCUMENT_ROOT']) . '/priv/lernkarten';

echo '<h2>Speicherort-Test</h2>';

echo '<p>Pfad: ' .
    htmlspecialchars($path, ENT_QUOTES, 'UTF-8') .
    '</p>';

echo '<p>Ordner vorhanden: ' .
    (is_dir($path) ? 'Ja' : 'Nein') .
    '</p>';

echo '<p>Beschreibbar: ' .
    (is_writable($path) ? 'Ja' : 'Nein') .
    '</p>';
