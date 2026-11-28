<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../config/accounts.php';
require_once __DIR__ . '/../config/membership.php';
require_once __DIR__ . '/account-lifecycle.php';
require_once __DIR__ . '/product.php';

function message_limit(): int
{
    $limit=filter_var(studyclub_environment_value('MESSAGE_LIMIT_PER_MINUTE','20'),FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>1,'max_range'=>100]]);
    if($limit===false){throw new RuntimeException('Invalid message rate configuration.');}
    return $limit;
}

function add_membership(PDO $db, array $actor, int $userId, int $clubId, string $role): void
{
    validate_submission(in_array($role, ['Membre', 'Président', 'Secrétaire'], true));
    database_transaction($db, static function () use ($db, $actor, $userId, $clubId, $role): void {
        // Serialize cooperating writers for this club, even when no membership exists yet.
        $columns = MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at' : '';
        $club = $db->prepare('SELECT id_club'.$columns.' FROM clubs WHERE id_club=? FOR UPDATE');
        $club->execute([$clubId]);
        $record = $club->fetch(PDO::FETCH_ASSOC);
        validate_submission($record !== false);
        $users = lock_business_users($db, [$actor['id_user'], $userId]);
        assert_locked_business_actor($actor, $users, ['admin']);
        require_open_club($record);
        validate_submission(isset($users[$userId]));
        $ended = MEMBERSHIP_APPLICATIONS_ENABLED ? ',ended_at' : '';
        $existing = $db->prepare('SELECT id_membre'.$ended.' FROM membres WHERE id_user=? AND id_club=? LIMIT 1');
        $existing->execute([$userId, $clubId]);
        $member = $existing->fetch(PDO::FETCH_ASSOC);
        if ($member !== false) {
            if (($member['ended_at'] ?? null) !== null) { throw new InvalidSubmission(409, 'lifecycle.no_rejoin'); }
            throw new InvalidSubmission(409);
        }
        if (MEMBERSHIP_APPLICATIONS_ENABLED) {
            $request = $db->prepare('SELECT statut FROM membership_applications WHERE id_user=? AND id_club=? FOR UPDATE');
            $request->execute([$userId,$clubId]);
            $status = $request->fetchColumn();
            if ($status !== false) {
                throw new InvalidSubmission(409, $status === 'pending' ? 'application.review_pending' : 'application.final_request');
            }
        }
        $db->prepare('INSERT INTO membres (id_user, id_club, role_membre) VALUES (?,?,?)')
            ->execute([$userId, $clubId, $role]);
    });
}

function add_event(PDO $db, array $actor, string $title, string $description, string $date, string $status, int $clubId): void
{
    validate_submission(valid_text($title, 150) && valid_text($description, 65535, false)
        && valid_calendar_date($date) && in_array($status, ['à venir', 'terminé'], true));
    database_transaction($db, static function () use ($db, $actor, $title, $description, $date, $status, $clubId): void {
        $columns = MEMBERSHIP_APPLICATIONS_ENABLED ? ',archived_at' : '';
        $club = $db->prepare('SELECT responsable_id'.$columns.' FROM clubs WHERE id_club=? LOCK IN SHARE MODE');
        $club->execute([$clubId]);
        $row = $club->fetch(PDO::FETCH_ASSOC);
        validate_submission($row !== false);
        assert_locked_business_actor($actor, lock_business_users($db, [$actor['id_user']]), ['admin', 'encadrant']);
        if ($actor['role'] !== 'admin' && ($actor['role'] !== 'encadrant' || (int) $row['responsable_id'] !== $actor['id_user'])) {
            throw new InvalidSubmission(403);
        }
        require_open_club($row);
        validate_submission(event_date_matches_status($date, $status, institution_day()));
        $db->prepare('INSERT INTO evenements (titre, description, date_event, statut, id_club) VALUES (?,?,?,?,?)')
            ->execute([$title, $description, $date, $status, $clubId]);
    });
}

function send_message(PDO $db, array $actor, int $receiver, string $content): void
{
    $sender = $actor['id_user'];
    validate_submission($sender !== $receiver && valid_text($content, 65535));
    database_transaction($db, static function () use ($db,$actor,$sender,$receiver,$content): void {
        // Consistent user-lock ordering avoids reciprocal-message lock cycles.
        $users = lock_business_users($db, [$sender, $receiver], true);
        assert_locked_business_actor($actor, $users, ['admin', 'encadrant', 'etudiant']);
        validate_submission(isset($users[$receiver])
            && (!ACCOUNT_MANAGEMENT_ENABLED || (int)$users[$receiver]['is_active'] === 1));
        $recent=$db->prepare('SELECT COUNT(*) FROM messages WHERE id_emetteur=? AND date_envoi>=CURRENT_TIMESTAMP-INTERVAL 1 MINUTE');
        $recent->execute([$sender]);
        if((int)$recent->fetchColumn()>=message_limit()){throw new InvalidSubmission(429);}
        $db->prepare('INSERT INTO messages (id_emetteur, id_recepteur, contenu) VALUES (?,?,?)')
            ->execute([$sender, $receiver, $content]);
        $db->prepare('INSERT INTO notifications(id_user,message,lu) VALUES (?,?,0)')
            ->execute([$receiver,'Vous avez reçu un nouveau message. Consultez votre messagerie.']);
    });
}

function update_profile(PDO $db, array $actor, string $name, string $password, string $currentPassword): void
{
    $userId = $actor['id_user'];
    validate_submission(valid_text($name, 100, false) && ($name !== '' || $password !== '')
        && ($password === '' || valid_new_password($password)));
    database_transaction($db, static function () use ($db, $actor, $userId, $name, $password, $currentPassword): void {
        $rows = lock_business_users($db, [$userId], true);
        assert_locked_business_actor($actor, $rows, ['admin', 'encadrant', 'etudiant']);
        $row = $rows[$userId];
        if ($password !== '' && ($currentPassword === '' || strlen($currentPassword) > 4096
            || !password_verify($currentPassword, $row['mot_de_passe']))) {
            throw new InvalidSubmission();
        }
        $hash = $password === '' ? $row['mot_de_passe'] : password_hash($password, PASSWORD_DEFAULT);
        $db->prepare('UPDATE users SET nom=?, mot_de_passe=? WHERE id_user=?')
            ->execute([$name === '' ? $row['nom'] : $name, $hash, $userId]);
    });
}
