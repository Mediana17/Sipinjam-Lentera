<?php
// logout.php
require_once 'includes/auth.php';

logout();
redirect(BASE_URL . 'login.php');
