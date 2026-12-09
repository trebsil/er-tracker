<?php
require_once 'core/auth.php';

$_SESSION = [];
session_destroy();

header("Location: login.php");
exit;