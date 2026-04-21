<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
session_destroy();
header('Location: /site4/index.php');
exit;
