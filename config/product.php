<?php
declare(strict_types=1);
require_once __DIR__ . '/environment.php';
$institution = studyclub_environment_value('INSTITUTION_NAME', '');
if ($institution === '' && !studyclub_fresh_installation()) {
    $institution = 'Votre établissement';
}
$timezone = studyclub_environment_value('APP_TIMEZONE', 'Africa/Casablanca');
if (!valid_text($institution,100) || !in_array($timezone,DateTimeZone::listIdentifiers(),true)) {
    throw new RuntimeException('Invalid institution or timezone configuration.');
}
message_limit();
return ['institution'=>$institution,'timezone'=>$timezone,'creator'=>'Ayman Bounaouj'];
