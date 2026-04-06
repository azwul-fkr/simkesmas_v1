<?php
$pdo = new PDO("mysql:host=localhost;dbname=db_simkesmas", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function setFlash($key, $message) {
  $_SESSION['flash'][$key] = $message;
}

function getFlash($key) {
  if (isset($_SESSION['flash'][$key])) {
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
  }
  return null;
}