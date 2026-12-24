<?php
require_once __DIR__ . '/../includes/functions.php';
cek_csrf();

$_SESSION = [];
session_destroy();
redirect('../index.php');
