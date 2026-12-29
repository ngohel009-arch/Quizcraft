<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('Teacher');
redirect(base_url('teacher/quizzes.php'));
