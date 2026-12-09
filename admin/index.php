<?php

require_once __DIR__ . '/session.php';

if (empty($_SESSION['admin_logged_in'])) {
  header('Location: login.php');
  exit;
}


echo '<a href="logout.php">Abmelden</a>';
echo '<h2>Admin-Bereich</h2>';
echo '<p>Login erfolgreich!</p>';
