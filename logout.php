<?php
require_once __DIR__ . '/includes/config.php';

session_destroy();
redirect(SITE_URL . '/login.php?toast=' . urlencode('You have been logged out successfully.') . '&type=info');
