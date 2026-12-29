<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
redirect(base_url('superadmin/forgot_password.php') . (empty($_GET) ? '' : '?' . http_build_query($_GET)));
