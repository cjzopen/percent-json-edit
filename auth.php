<?php
// Very small auth helper. Edit credentials here as needed.
// Keep simple for PHP 5.6 environments.
// WARNING: for production use secure password storage.

define('EDITOR_USER', 'xxx');
define('EDITOR_PASS', 'xxx');

function is_logged_in(){
  if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
  }
  return !empty($_SESSION['logged']);
}

function login_user($user, $pass){
  if ($user === EDITOR_USER && $pass === EDITOR_PASS) {
    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    $_SESSION['user'] = $user;
    $_SESSION['logged'] = true;
    return true;
  }
  return false;
}
