<?php
require_once __DIR__ . '/../inc/bootstrap.php';
auth_logout();
header('Location: ' . url('helpdesk/login.php'));
exit;
