<?php
declare(strict_types=1);

require_once __DIR__ . '/environment.php';
require_once __DIR__ . '/database-target.php';

return [
    'host' => studyclub_environment_value('DB_HOST'),
    'port' => studyclub_environment_value('DB_PORT', '3306'),
    'database' => studyclub_environment_value('DB_NAME'),
    'username' => studyclub_environment_value('DB_USER'),
    'password' => studyclub_environment_value('DB_PASS'),
    'charset' => studyclub_environment_value('DB_CHARSET', 'utf8mb4'),
];
