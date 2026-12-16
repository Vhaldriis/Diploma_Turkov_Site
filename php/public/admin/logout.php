<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

app_session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php', true, 303);
exit;
