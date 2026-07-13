<?php
require_once 'config/app.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

session_start_secure();
logout();
redirect(APP_URL . '/?logged_out=1');
