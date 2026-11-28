<?php
declare(strict_types=1);

final class InvalidSubmission extends RuntimeException
{
    public function __construct(public readonly int $status = 400, public readonly ?string $translationKey = null)
    {
        parent::__construct('Invalid form submission.');
    }
}

function submitted_text(string $key, bool $trim = true): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || str_contains($value, "\0") || preg_match('//u', $value) !== 1) {
        throw new InvalidSubmission();
    }
    return $trim ? trim($value) : $value;
}

function valid_text(string $value, int $maxCharacters, bool $required = true, int $maxBytes = 65535): bool
{
    if (($required && $value === '') || strlen($value) > $maxBytes || str_contains($value, "\0")) {
        return false;
    }
    $length = preg_match_all('/./us', $value);
    return $length !== false && $length <= $maxCharacters;
}

function valid_new_password(string $password): bool
{
    // PHP 8.2 PASSWORD_DEFAULT is bcrypt: longer inputs would be silently truncated.
    return strlen($password) >= 12 && strlen($password) <= 72 && !str_contains($password, "\0");
}

function valid_calendar_date(string $value): bool
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) !== 1) {
        return false;
    }
    return (int) $parts[1] >= 1000 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function institution_day(?DateTimeImmutable $instant = null): string
{
    $zone = new DateTimeZone(studyclub_environment_value('APP_TIMEZONE', 'Africa/Casablanca'));
    return ($instant ?? new DateTimeImmutable('now'))->setTimezone($zone)->format('Y-m-d');
}

function event_date_matches_status(string $date, string $status, string $day): bool
{
    return match ($status) {
        'à venir' => $date >= $day,
        'terminé' => $date <= $day,
        default => false,
    };
}

function effective_event_status(string $status, string $date, string $day): string
{
    return $status === 'à venir' && $date < $day ? 'terminé' : $status;
}

function submitted_id(string $key): int
{
    $value = submitted_text($key);
    if (preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
        throw new InvalidSubmission();
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if ($id === false) {
        throw new InvalidSubmission();
    }
    return $id;
}

function validated_application_id(string $value): string
{
    $maximum = '18446744073709551615';
    if (preg_match('/^[1-9][0-9]{0,19}$/D', $value) !== 1
        || (strlen($value) === strlen($maximum) && strcmp($value, $maximum) > 0)) {
        throw new InvalidSubmission();
    }
    return $value;
}

function validate_submission(bool $valid): void
{
    if (!$valid) {
        throw new InvalidSubmission();
    }
}

/** Field-specific registration errors; no role, activation or recovery policy changes. */
function registration_errors(string $name,string $firstName,string $email,string $password): array
{
    $errors=[];
    if(!valid_text($name,100)){$errors['nom']='validation.name';}
    if(!valid_text($firstName,100)){$errors['prenom']='validation.name';}
    if(!valid_text($email,150)||filter_var($email,FILTER_VALIDATE_EMAIL)===false){$errors['email']='validation.email';}
    if(!valid_new_password($password)){$errors['mot_de_passe']='validation.password';}
    return $errors;
}

function handle_submission(callable $operation): mixed
{
    try {
        return $operation();
    } catch (InvalidSubmission $exception) {
        if($exception->status===429){header('Retry-After: 60');app_safe_error_response(429,'Envoi temporairement limité','Réessayez dans une minute.');}
        app_safe_error_response($exception->status, 'Formulaire refusé',
            $exception->translationKey !== null ? t($exception->translationKey) : ($exception->status === 403 ? 'Vous n’êtes pas autorisé à effectuer cette opération.' : ($exception->status === 409
                ? 'Cette opération existe déjà ou les données ont changé. Rechargez la page.'
                : 'Vérifiez les champs, leurs longueurs et les références sélectionnées.')));
    } catch (PDOException $exception) {
        app_log_throwable($exception);
        if ((string) $exception->getCode() === '23000') {
            app_safe_error_response(409, 'Opération refusée', 'Les données ont changé. Rechargez la page.');
        }
        app_safe_error_response(503, 'Service indisponible', 'Réessayez plus tard.');
    }
}

function database_transaction(PDO $db, callable $operation): mixed
{
    $db->beginTransaction();
    try {
        $result = $operation();
        $db->commit();
        return $result;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}

function once_per_submission(string $route, array $payload, callable $operation): bool
{
    $digest = hash('sha256', serialize($payload));
    $last = $_SESSION['submissions'][$route] ?? null;
    if (is_array($last) && ($last['digest'] ?? '') === $digest && time() - ($last['time'] ?? 0) < 60) {
        return false;
    }
    $operation();
    // Mark only successful writes. PHP's session lock serializes same-session requests.
    $_SESSION['submissions'][$route] = ['digest' => $digest, 'time' => time()];
    return true;
}
