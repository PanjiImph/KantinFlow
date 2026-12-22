<?php
/**
 * Logout KantinFlow
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

logoutUser();
session_start();
session_regenerate_id(true);
setFlash('info', 'Anda telah keluar dari sistem.');
redirect('/login.php');
