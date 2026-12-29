<?php
require_once __DIR__.'/includes/auth.php';
require_login();
redirect(base_url(is_admin() ? 'superadmin/pending_users.php' : 'teacher/pending_users.php'));
