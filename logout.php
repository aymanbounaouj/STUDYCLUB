<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_auth();
require_post_request();
require_valid_csrf();
logout_user();
redirect_internal('/STUDYCLUB/login.php');
