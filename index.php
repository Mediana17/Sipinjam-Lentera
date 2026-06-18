<?php
// index.php — Entry point, redirect sesuai status login
require_once 'includes/auth.php';

if (isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
} else {
    redirect(BASE_URL . 'login.php');
}
