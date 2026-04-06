<?php
// session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /simkesmas/login.php");
  exit;
}
