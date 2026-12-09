<?php

$path = dirname($_SERVER['DOCUMENT_ROOT'])
    . '/priv/lernkarten/.htpasswd';

echo 'Pfad: ' . htmlspecialchars($path) . '<br>';
echo 'Datei vorhanden: ' . (file_exists($path) ? 'Ja' : 'Nein');
echo '<br>';
echo 'Datei lesbar: ' . (is_readable($path) ? 'Ja' : 'Nein');
