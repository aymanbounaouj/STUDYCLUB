<?php
$databaseConfig = require __DIR__ . '/../config/database.php';
$target = studyclub_authorize_database($databaseConfig, studyclub_environment());
$conn = studyclub_connect_database($databaseConfig, $target);
