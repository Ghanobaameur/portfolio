<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';

// settings.php redirects to profile.php (combined page)
header('Location: profile.php');
exit;
