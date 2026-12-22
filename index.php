<?php
/**
 * Entry point KantinFlow
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectToDashboard();
}

redirect('/login.php');
