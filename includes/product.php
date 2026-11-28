<?php
declare(strict_types=1);
require_once __DIR__ . '/account-lifecycle.php';
require_once __DIR__ . '/ui.php';

function app_connection(): PDO
{
    global $conn;
    if (!$conn instanceof PDO) { throw new RuntimeException('Application database is not initialized.'); }
    return $conn;
}

function app_product_config(): array
{
    global $productConfig;
    if (!is_array($productConfig)) { throw new RuntimeException('Product configuration is not initialized.'); }
    return $productConfig;
}

function query_text(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    if (!is_string($value) || !valid_text($value, 100, false, 400)) { throw new InvalidSubmission(); }
    return trim($value);
}

function query_id(string $key): int
{
    $value = query_text($key);
    if (!preg_match('/^[1-9][0-9]*$/D', $value) || strlen($value) > 10 || (int) $value > 2147483647) {
        throw new InvalidSubmission();
    }
    return (int) $value;
}

function literal_search(string $value): string
{
    return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function paginated(PDO $db, string $from, string $columns, string $where, array $params, string $order): array
{
    // SQL fragments are internal constants; user values are always bound.
    $pageText = query_text('page', '1');
    if (!preg_match('/^[1-9][0-9]{0,3}$/D', $pageText)) { throw new InvalidSubmission(); }
    $count = $db->prepare('SELECT COUNT(*) ' . $from . ' WHERE ' . $where);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = min(9999, max(1, (int) ceil($total / 20)));
    $page = min((int) $pageText, $pages);
    $offset = ($page - 1) * 20;
    $statement = $db->prepare('SELECT ' . $columns . ' ' . $from . ' WHERE ' . $where
        . ' ORDER BY ' . $order . ' LIMIT 20 OFFSET ' . $offset);
    $statement->execute($params);
    return ['rows' => $statement->fetchAll(PDO::FETCH_ASSOC), 'page' => $page, 'pages' => $pages, 'total' => $total];
}

function pagination_links(array $list, array $filters = []): void
{
    echo '<nav class="pagination" aria-label="'.e(t('page.navigation')).'"><span>' . e(t('page.summary',['total'=>localized_number($list['total']),'page'=>localized_number($list['page']),'pages'=>localized_number($list['pages'])])) . '</span>';
    foreach ([-1 => t('page.previous'), 1 => t('page.next')] as $direction => $label) {
        $target = $list['page'] + $direction;
        if ($target >= 1 && $target <= $list['pages']) {
            echo '<a href="?' . e(http_build_query($filters + ['page' => $target])) . '">' . e($label) . '</a>';
        }
    }
    echo '</nav>';
}

function entity_version(array $row): string { return hash('sha256', serialize($row)); }

function expect_version(array $row, string $version): void
{
    if (!hash_equals(entity_version($row), $version)) { throw new InvalidSubmission(409); }
}

function club_record(PDO $db, int $id, bool $lock = false): array
{
    $lifecycle = MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at,lifecycle_version' : '';
    $statement = $db->prepare('SELECT id_club,nom_club,description,responsable_id,date_creation'.$lifecycle.' FROM clubs WHERE id_club=?'
        . ($lock ? ' FOR UPDATE' : ''));
    $statement->execute([$id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new InvalidSubmission(404); }
    return $row;
}

function require_open_club(array $club): void
{
    if (($club['archived_at'] ?? null) !== null) {
        throw new InvalidSubmission(409, 'lifecycle.archived_write');
    }
}

function normalized_club_name(string $name): string
{
    return trim(preg_replace('/[\p{Z}\x{0009}-\x{000D}\x{0085}]+/u', ' ', $name) ?? '', ' ');
}

function club_name_verify_schema(PDO $db): void
{
    $index = $db->query(
        "SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clubs'
           AND INDEX_NAME='uq_clubs_normalized_name'
         GROUP BY INDEX_NAME
         HAVING COUNT(*)=1 AND MAX(NON_UNIQUE)=0
            AND MAX(COLUMN_NAME)='normalized_name' AND COUNT(SUB_PART)=0"
    )->fetchColumn();
    $column = $db->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='clubs'
           AND COLUMN_NAME='normalized_name' AND EXTRA LIKE '%STORED GENERATED%'
           AND COLLATION_NAME IN ('utf8mb4_uca1400_nopad_as_ci','uca1400_nopad_as_ci')"
    )->fetchColumn();
    if ($index === false || (int) $column !== 1) { throw new InvalidSubmission(503); }
}

function execute_club_name_write(PDOStatement $statement, array $values): void
{
    try {
        $statement->execute($values);
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? null) === 1062
            && preg_match("/['`](?:clubs\\.)?uq_clubs_normalized_name['`]\\s*$/", (string) ($error->errorInfo[2] ?? ''))) {
            throw new InvalidSubmission(409, 'club.name_duplicate');
        }
        throw $error;
    }
}

function event_record(PDO $db, int $id, bool $lock = false): array
{
    $statement = $db->prepare('SELECT id_event,titre,description,date_event,id_club,statut FROM evenements WHERE id_event=?'
        . ($lock ? ' FOR UPDATE' : ''));
    $statement->execute([$id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new InvalidSubmission(404); }
    return $row;
}

function eligible_club_responsible(array $record): bool
{
    return in_array($record['role'], ['admin', 'encadrant'], true)
        && (!ACCOUNT_MANAGEMENT_ENABLED || (int)$record['is_active'] === 1);
}

function club_responsible(PDO $db, ?int $id): ?array
{
    if ($id === null) { return null; }
    $columns = ACCOUNT_MANAGEMENT_ENABLED ? ',is_active' : '';
    $query = $db->prepare('SELECT nom,prenom,role'.$columns.' FROM users WHERE id_user=?');
    $query->execute([$id]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function authorize_club(PDO $db, array $actor, ?int $clubId): void
{
    if ($actor['role'] === 'admin') { return; }
    if ($actor['role'] !== 'encadrant' || !$clubId) { throw new InvalidSubmission(403); }
    $query = $db->prepare('SELECT responsable_id FROM clubs WHERE id_club=? LOCK IN SHARE MODE');
    $query->execute([$clubId]);
    if ((int) $query->fetchColumn() !== $actor['id_user']) { throw new InvalidSubmission(403); }
}

function create_club(PDO $db, array $actor, string $name, string $description): void
{
    $name = normalized_club_name($name);
    validate_submission(valid_text($name, 100) && valid_text($description, 65535, false));
    database_transaction($db, static function () use ($db, $actor, $name, $description): void {
        $id = $actor['id_user'];
        assert_locked_business_actor($actor, lock_business_users($db, [$id]), ['admin']);
        execute_club_name_write(
            $db->prepare('INSERT INTO clubs(nom_club,description,responsable_id) VALUES(?,?,?)'),
            [$name, $description, $id]
        );
    });
}

function update_club(PDO $db, array $actor, int $id, string $name, string $description, ?int $responsible, string $version): void
{
    if ($actor['role'] !== 'admin') { throw new InvalidSubmission(403); }
    $normalizedName = normalized_club_name($name);
    validate_submission(valid_text($normalizedName, 100) && valid_text($description, 65535, false));
    database_transaction($db, static function () use ($db,$actor,$id,$name,$normalizedName,$description,$responsible,$version): void {
        $row = club_record($db, $id, true);
        $ids = [$actor['id_user']];
        if ($responsible !== null) { $ids[] = $responsible; }
        $users = lock_business_users($db, $ids);
        assert_locked_business_actor($actor, $users, ['admin']);
        expect_version($row, $version);
        require_open_club($row);
        if ($responsible !== null && (int) $row['responsable_id'] !== $responsible) {
            $candidate = $users[$responsible] ?? null;
            validate_submission($candidate !== null && eligible_club_responsible($candidate));
        }
        $versionUpdate = MEMBERSHIP_APPLICATIONS_ENABLED ? ',lifecycle_version=lifecycle_version+1' : '';
        // A description or assignment edit must preserve the historical display name.
        $savedName = $row['nom_club'];
        $newName = $name === $savedName ? $savedName : $normalizedName;
        execute_club_name_write(
            $db->prepare('UPDATE clubs SET nom_club=?,description=?,responsable_id=?'.$versionUpdate.' WHERE id_club=?'),
            [$newName, $description, $responsible, $id]
        );
    });
}

function update_event(PDO $db, array $actor, int $id, string $title, string $description, string $date, string $status, int $clubId, string $version): void
{
    validate_submission(valid_text($title,150) && valid_text($description,65535,false)
        && valid_calendar_date($date) && in_array($status,['à venir','terminé'],true));
    database_transaction($db, static function () use ($db,$actor,$id,$title,$description,$date,$status,$clubId,$version): void {
        $row = event_record($db,$id,true);
        $clubIds = $row['id_club'] === null ? [$clubId] : [(int)$row['id_club'], $clubId];
        sort($clubIds, SORT_NUMERIC);
        $responsibilities = [];
        $extra = MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at' : '';
        $club = $db->prepare('SELECT responsable_id'.$extra.' FROM clubs WHERE id_club=? LOCK IN SHARE MODE');
        foreach (array_unique($clubIds) as $currentClub) {
            $club->execute([$currentClub]);
            $record = $club->fetch(PDO::FETCH_ASSOC);
            validate_submission($record !== false);
            require_open_club($record);
            $responsibilities[$currentClub] = (int)$record['responsable_id'];
        }
        assert_locked_business_actor($actor, lock_business_users($db, [$actor['id_user']]), ['admin','encadrant']);
        if ($actor['role'] !== 'admin' && ($row['id_club'] === null
            || $responsibilities[(int)$row['id_club']] !== $actor['id_user']
            || $responsibilities[$clubId] !== $actor['id_user'])) {
            throw new InvalidSubmission(403);
        }
        expect_version($row,$version);
        validate_submission(event_date_matches_status($date, $status, institution_day()));
        $db->prepare('UPDATE evenements SET titre=?,description=?,date_event=?,statut=?,id_club=? WHERE id_event=?')
            ->execute([$title,$description,$date,$status,$clubId,$id]);
    });
}

function notification_read(PDO $db, array $actor, int $id): void
{
    database_transaction($db, static function () use ($db, $actor, $id): void {
        $userId = $actor['id_user'];
        assert_locked_business_actor($actor, lock_business_users($db, [$userId]), ['admin','encadrant','etudiant']);
        $query = $db->prepare('SELECT id_notif FROM notifications WHERE id_notif=? AND id_user=? FOR UPDATE');
        $query->execute([$id,$userId]);
        if (!$query->fetchColumn()) { throw new InvalidSubmission(404); }
        $db->prepare('UPDATE notifications SET lu=1 WHERE id_notif=? AND id_user=?')->execute([$id,$userId]);
    });
}

function message_record(PDO $db, int $userId, int $id): array
{
    $statement = $db->prepare('SELECT m.id_msg,m.id_emetteur,m.id_recepteur,m.contenu,m.date_envoi,
        s.nom sender_nom,s.prenom sender_prenom,r.nom receiver_nom,r.prenom receiver_prenom
        FROM messages m JOIN users s ON s.id_user=m.id_emetteur JOIN users r ON r.id_user=m.id_recepteur
        WHERE m.id_msg=? AND (m.id_emetteur=? OR m.id_recepteur=?)');
    $statement->execute([$id,$userId,$userId]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if (!$row) { throw new InvalidSubmission(404); }
    return $row;
}

function field_error_attributes(string $field, array $errors, string $help = ''): string
{
    $ids = $help;
    if (isset($errors[$field])) { $ids = trim($ids . ' error-' . $field); }
    return ($ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '')
        . (isset($errors[$field]) ? ' aria-invalid="true"' . (array_key_first($errors) === $field ? ' autofocus' : '') : '');
}

function render_field_error(string $field, array $errors): void
{
    if (isset($errors[$field])) { echo '<p class="field-error" id="error-' . e($field) . '">' . e($errors[$field]) . '</p>'; }
}

function render_edit_errors(array $errors): void
{
    if (!$errors) { return; }
    echo '<div class="error-summary" role="alert"><h2>' . ui_icon('circle-alert') . e(t('validation.summary')) . '</h2><ul>';
    foreach ($errors as $field=>$message) { echo '<li><a href="#' . e($field) . '">' . e($message) . '</a></li>'; }
    echo '</ul></div>';
}

function csv_cell(string $value): string
{
    $value=str_replace(["\r","\n","\t"],' ',$value);
    return preg_match('/^[\p{Z}\p{C}]*[=+\-@]/u',$value)!==0 ? "'".$value : $value;
}

/** Recover validation errors in the same form; authorization/CSRF/conflict failures still fail closed. */
function submit_inline(callable $operation, string &$error): bool
{
    try { $operation(); return true; }
    catch (InvalidSubmission $exception) {
        if ($exception->status !== 400) { handle_submission(fn()=>throw $exception); }
        http_response_code(400);
        $error = t('validation.generic');
        return false;
    } catch (PDOException $exception) { handle_submission(fn()=>throw $exception); }
    throw new LogicException('Submission error handler unexpectedly returned.');
}

function retained_text(string $field, int $limit = 100): string
{
    // Explicit callers only: never call for passwords or CSRF/session fields.
    $value = $_POST[$field] ?? '';
    return is_string($value) && valid_text($value, $limit, false) ? $value : '';
}

function render_form_error(string $error): void
{
    if ($error !== '') { echo '<p class="error-summary" role="alert" tabindex="-1" autofocus id="form-error">' . ui_icon('circle-alert') . e($error) . '</p>'; }
}
