<?php
require_once __DIR__.'/_inc.php';
$_SESSION = []; session_destroy();
header('Location: /admin/login.php');
