<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/accounts.php';

/** Proposed policy: no self-demotion/disablement and never lose the last active admin. */
function account_change_policy(array $actor, array $target, string $action, ?string $role, int $activeAdmins): array
{
    if (($actor['role'] ?? '') !== 'admin' || (int)($actor['is_active'] ?? 0) !== 1 || (int)($actor['id_user'] ?? 0) < 1) {
        throw new InvalidSubmission(403);
    }
    if (!in_array($action, ['disable', 'reactivate', 'role', 'revoke'], true) || (int)($target['id_user'] ?? 0) < 1) {
        throw new InvalidSubmission(400);
    }
    $nextRole = $action === 'role' ? $role : ($target['role'] ?? null);
    if (!in_array($nextRole, ['admin', 'encadrant', 'etudiant'], true)) { throw new InvalidSubmission(400); }
    $active = $action === 'disable' ? 0 : ($action === 'reactivate' ? 1 : (int)$target['is_active']);
    if ((int)$actor['id_user'] === (int)$target['id_user'] && ($active !== 1 || $nextRole !== 'admin')) {
        throw new InvalidSubmission(409);
    }
    if ($target['role'] === 'admin' && (int)$target['is_active'] === 1 && ($nextRole !== 'admin' || $active !== 1) && $activeAdmins <= 1) {
        throw new InvalidSubmission(409);
    }
    return ['role' => $nextRole, 'is_active' => $active];
}

/** Used by the proposed activation adapter; missing state fails closed. */
function account_session_valid(array $record, mixed $sessionVersion): bool
{
    return (int)($record['is_active'] ?? 0) === 1
        && is_int($sessionVersion) && $sessionVersion >= 0
        && isset($record['session_version']) && (string)$sessionVersion === (string)$record['session_version'];
}

/** Lock related accounts in primary-key order, until the caller commits or rolls back. */
function lock_business_users(PDO $db, array $ids, bool $exclusive = false, bool $accountSchema = ACCOUNT_MANAGEMENT_ENABLED): array
{
    if (!$db->inTransaction()) {
        throw new LogicException('User locks require an active transaction.');
    }
    sort($ids, SORT_NUMERIC);
    $columns = $accountSchema ? ',is_active,session_version' : '';
    $suffix = $exclusive ? ' FOR UPDATE' : ' LOCK IN SHARE MODE';
    $query = $db->prepare('SELECT id_user,role,nom,mot_de_passe'.$columns.' FROM users WHERE id_user=?'.$suffix);
    $rows = [];
    foreach (array_unique($ids) as $id) {
        $query->execute([$id]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if ($row !== false) {
            $rows[$id] = $row;
        }
    }
    return $rows;
}

/** This check and its row lock form the authorization boundary of a business write. */
function assert_locked_business_actor(array $actor, array $rows, array $roles): void
{
    $id = $actor['id_user'] ?? null;
    $row = is_int($id) ? ($rows[$id] ?? null) : null;
    $credential = $actor['credential_version'] ?? null;
    if ($row === null || $row['role'] !== ($actor['role'] ?? null)
        || !in_array($row['role'], $roles, true)
        || (ACCOUNT_MANAGEMENT_ENABLED && !account_session_valid($row, $actor['account_session_version'] ?? null))
        || !is_string($credential)
        || !hash_equals(hash('sha256', $row['mot_de_passe']), $credential)) {
        throw new InvalidSubmission(403);
    }
}

function account_require_activation(): void
{
    if (!ACCOUNT_MANAGEMENT_ENABLED) { throw new InvalidSubmission(503); }
}

function account_verify_schema(PDO $db): void
{
    $db->query('SELECT is_active,session_version FROM users LIMIT 0');
    $db->query('SELECT actor_id,target_id,action,previous_role,next_role,previous_active,next_active FROM account_audit LIMIT 0');
    if ((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','account_policy_lock','account_audit') AND ENGINE='InnoDB'")->fetchColumn() !== 3) {
        throw new InvalidSubmission(503);
    }
    $column=$db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='account_audit' AND COLUMN_NAME='action'")->fetchColumn();
    if (!is_string($column) || !str_contains($column,"'provision'") || !str_contains($column,"'bootstrap'")) { throw new InvalidSubmission(503); }
}

function account_assert_actor(array $actor, string $password): void
{
    if (($actor['role'] ?? '') !== 'admin' || (int)($actor['is_active'] ?? 0) !== 1
        || strlen($password)>4096 || $password==='' || !password_verify($password,(string)($actor['mot_de_passe']??''))) {
        throw new InvalidSubmission(403);
    }
}

/** Runs under the actor row lock, after the current password has been verified. */
function account_rotate_confirmed_session(array $actor): void
{
    $credentialVersion = $_SESSION['credential_version'] ?? null;
    if (session_status() !== PHP_SESSION_ACTIVE
        || (int) ($actor['id_user'] ?? 0) !== ($_SESSION['id_user'] ?? null)
        || !account_session_valid($actor, $_SESSION['account_session_version'] ?? null)
        || !is_string($credentialVersion)
        || !hash_equals(hash('sha256', $actor['mot_de_passe']), $credentialVersion)) {
        throw new InvalidSubmission(403);
    }
    regenerate_studyclub_session();
    rotate_csrf_token();
}

function account_manage(PDO $db, int $actorId, int $targetId, string $action, ?string $role, int $expectedVersion, string $currentPassword = ''): void
{
    account_require_activation();
    account_confirmed_operation($actorId, fn()=>account_manage_transaction($db, $actorId, $targetId, $action, $role, $expectedVersion, $currentPassword, account_rotate_confirmed_session(...)));
}

/** Bounded admission precedes DB locks; failed confirmations share login IP limits. */
function account_confirmed_operation(int $actorId, callable $operation, ?LoginRateLimiter $limiter = null): mixed
{
    require_once __DIR__.'/rate-limiter.php';
    try {
        $limiter ??= new LoginRateLimiter();
        $ip=(string)($_SERVER['REMOTE_ADDR']??'');$identifier='account-confirmation:'.$actorId;
        return $limiter->withAttemptLock($ip,static function()use($limiter,$ip,$identifier,$operation):mixed{
            if($limiter->check($identifier,$ip)['blocked']){throw new InvalidSubmission(429);}
            try{$result=$operation();}catch(InvalidSubmission $error){if($error->status===403){$limiter->recordFailure($identifier,$ip);}throw $error;}
            $limiter->recordSuccess($identifier,$ip);return $result;
        });
    } catch(RateLimitStorageException $error) { throw new InvalidSubmission(503); }
}

/** Internal prepared service, not an HTTP endpoint. DB acceptance has not run. */
function account_manage_transaction(PDO $db, int $actorId, int $targetId, string $action, ?string $role, int $expectedVersion, ?string $currentPassword = null, ?Closure $onConfirmed = null): void
{
    if ($actorId < 1 || $targetId < 1 || $expectedVersion < 0) { throw new InvalidSubmission(400); }
    account_verify_schema($db);
    database_transaction($db, static function () use ($db, $actorId, $targetId, $action, $role, $expectedVersion, $currentPassword, $onConfirmed): void {
        // Serialize every privileged lifecycle writer before user locks. Public registration is student-only.
        if ($db->query('SELECT id FROM account_policy_lock WHERE id=1 FOR UPDATE')->fetchColumn() === false) { throw new InvalidSubmission(503); }
        $rows = lock_business_users($db, [$actorId, $targetId], true, true);
        if (!isset($rows[$actorId],$rows[$targetId])) { throw new InvalidSubmission(404); }
        if ($currentPassword !== null) {
            account_assert_actor($rows[$actorId],$currentPassword);
            if ($onConfirmed !== null) { $onConfirmed($rows[$actorId]); }
        }
        $target=$rows[$targetId];
        if ((int)$target['session_version'] !== $expectedVersion) { throw new InvalidSubmission(409); }
        // The first consistent read follows the policy lock. All admin-state writers
        // take that lock, so counting needs no additional user-row or index-range locks.
        $admins=(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")->fetchColumn();
        $next=account_change_policy($rows[$actorId],$target,$action,$role,$admins);
        $db->prepare('UPDATE users SET role=?,is_active=?,session_version=session_version+1 WHERE id_user=?')->execute([$next['role'],$next['is_active'],$targetId]);
        $db->prepare('INSERT INTO account_audit(actor_id,target_id,action,previous_role,next_role,previous_active,next_active) VALUES (?,?,?,?,?,?,?)')
            ->execute([$actorId,$targetId,$action,$target['role'],$next['role'],$target['is_active'],$next['is_active']]);
    });
}

function account_provision_errors(string $name, string $firstName, string $email, string $password, string $role): array
{
    $errors=registration_errors($name,$firstName,$email,$password);
    if (!in_array($role,['admin','encadrant','etudiant'],true)) { $errors['role']='account.invalid_role'; }
    return $errors;
}

function account_provision(PDO $db,int $actorId,string $name,string $firstName,string $email,string $password,string $role,string $currentPassword): int
{
    account_require_activation();
    return account_confirmed_operation($actorId,fn()=>account_provision_transaction($db,$actorId,$name,$firstName,$email,$password,$role,$currentPassword,account_rotate_confirmed_session(...)));
}

/** Internal to approved CLI integration. HTTP must call the activation-gated wrapper. */
function account_provision_transaction(PDO $db,?int $actorId,string $name,string $firstName,string $email,string $password,string $role,string $currentPassword = '',?Closure $onConfirmed = null): int
{
    $name=trim($name);$firstName=trim($firstName);$email=strtolower(trim($email));
    if (account_provision_errors($name,$firstName,$email,$password,$role)!==[]) { throw new InvalidSubmission(400); }
    if ($actorId===null && (PHP_SAPI!=='cli' || $role!=='admin')) { throw new InvalidSubmission(403); }
    if ($actorId!==null && $actorId<1) { throw new InvalidSubmission(403); }
    account_verify_schema($db);
    // Hash outside the lock; plaintext never enters audit/session/log output.
    $hash=password_hash($password,PASSWORD_DEFAULT);
    return database_transaction($db,static function()use($db,$actorId,$name,$firstName,$email,$hash,$role,$currentPassword,$onConfirmed):int{
        if ($db->query('SELECT id FROM account_policy_lock WHERE id=1 FOR UPDATE')->fetchColumn()===false) { throw new InvalidSubmission(503); }
        if ($actorId===null) {
            // First administrator is offline-only and limited to an installation with zero users.
            if ($db->query('SELECT id_user FROM users ORDER BY id_user FOR UPDATE')->fetchColumn()!==false) { throw new InvalidSubmission(409); }
        } else {
            $q=$db->prepare('SELECT id_user,role,is_active,session_version,mot_de_passe FROM users WHERE id_user=? FOR UPDATE');$q->execute([$actorId]);
            $actor=$q->fetch(PDO::FETCH_ASSOC);
            if (!is_array($actor)) { throw new InvalidSubmission(403); }
            account_assert_actor($actor,$currentPassword);
            if ($onConfirmed !== null) { $onConfirmed($actor); }
        }
        $db->prepare('INSERT INTO users(nom,prenom,email,mot_de_passe,role,is_active,session_version) VALUES(?,?,?,?,?,1,0)')->execute([$name,$firstName,$email,$hash,$role]);
        $id=(int)$db->lastInsertId();
        $db->prepare('INSERT INTO account_audit(actor_id,target_id,action,previous_role,next_role,previous_active,next_active) VALUES(?,?,?,NULL,?,NULL,1)')->execute([$actorId??$id,$id,$actorId===null?'bootstrap':'provision',$role]);
        return $id;
    });
}
