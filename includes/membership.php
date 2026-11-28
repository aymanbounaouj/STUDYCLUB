<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/membership.php';
require_once __DIR__ . '/account-lifecycle.php';

function application_status_label(string $status): string
{
    return match ($status) {
        'pending' => t('application.pending'),
        'approved' => t('application.approved'),
        'rejected' => t('application.rejected'),
        'cancelled' => t('application.cancelled'),
        default => throw new UnexpectedValueException('Unknown application state'),
    };
}

function membership_require_activation(PDO $db): void
{
    if (!MEMBERSHIP_APPLICATIONS_ENABLED) { throw new InvalidSubmission(503); }
    membership_verify_schema($db);
}

/** Read-only persistence contract shared with approved disposable integration tests. */
function membership_verify_schema(PDO $db): void
{
    // Fail closed if activation is changed without the required persistence contract.
    $db->query('SELECT id_application,id_user,id_club,statut,requested_at,reviewed_at,reviewed_by FROM membership_applications LIMIT 0');
    foreach (['membres', 'membership_applications'] as $table) {
        $index = $db->prepare("SELECT COUNT(*) FROM (SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND NON_UNIQUE=0 GROUP BY INDEX_NAME HAVING GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX)='id_user,id_club') indexes_found");
        $index->execute([$table]);
        if ((int)$index->fetchColumn() < 1) { throw new InvalidSubmission(503); }
    }
    $engines=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('membres','membership_applications','clubs','users','notifications') AND ENGINE='InnoDB'");
    if((int)$engines->fetchColumn()!==5){throw new InvalidSubmission(503);}
}

function membership_transition(array $actor, array $application, ?int $responsible, string $action): string
{
    $role=$actor['role']??'';$actorId=$actor['id_user']??0;
    if (!is_int($actorId) || $actorId < 1) { throw new InvalidSubmission(403); }
    if ($action === 'cancel') {
        if ($role !== 'etudiant' || $actorId !== (int)$application['id_user']) { throw new InvalidSubmission(403); }
        $next='cancelled';
    } elseif (in_array($action,['approve','reject'],true)) {
        if ($role !== 'admin' && !($role === 'encadrant' && $actorId === $responsible)) { throw new InvalidSubmission(403); }
        $next=$action==='approve'?'approved':'rejected';
    } else { throw new InvalidSubmission(400); }
    if ($application['statut'] !== 'pending') { throw new InvalidSubmission(409); }
    return $next;
}

function membership_apply(PDO $db, array $actor, int $clubId): void
{
    membership_require_activation($db);
    membership_apply_transaction($db, $actor, $clubId);
}

/** Verify the actor under the same locks used to serialize the membership write. */
/** Internal transaction, also exercised by explicitly isolated CLI fixtures. */
function membership_apply_transaction(PDO $db, array $actor, int $clubId): void
{
    if (($actor['role']??'') !== 'etudiant') { throw new InvalidSubmission(403); }
    database_transaction($db, static function () use ($db,$actor,$clubId): void {
        $club = club_record($db,$clubId,true);
        assert_locked_business_actor($actor, lock_business_users($db, [$actor['id_user']]), ['etudiant']);
        require_open_club($club);
        $columns = MEMBERSHIP_APPLICATIONS_ENABLED ? ',ended_at' : '';
        $member=$db->prepare('SELECT id_membre'.$columns.' FROM membres WHERE id_user=? AND id_club=?');
        $member->execute([$actor['id_user'],$clubId]);
        $existing = $member->fetch(PDO::FETCH_ASSOC);
        if (($existing['ended_at'] ?? null) !== null) { throw new InvalidSubmission(409, 'lifecycle.no_rejoin'); }
        $request=$db->prepare('SELECT statut FROM membership_applications WHERE id_user=? AND id_club=?');
        $request->execute([$actor['id_user'],$clubId]);
        $status = $request->fetchColumn();
        if (in_array($status, ['rejected', 'cancelled', 'approved'], true)) {
            throw new InvalidSubmission(409, 'application.final_request');
        }
        if ($existing!==false || $status!==false) { throw new InvalidSubmission(409); }
        $db->prepare("INSERT INTO membership_applications(id_user,id_club,statut) VALUES (?,?,'pending')")->execute([$actor['id_user'],$clubId]);
    });
}

function membership_decide(PDO $db, array $actor, int|string $id, string $action, string $version): void
{
    membership_require_activation($db);
    membership_decide_transaction($db, $actor, $id, $action, $version);
}

/** Internal transaction. HTTP callers must use the release-gated wrapper above. */
function membership_decide_transaction(PDO $db, array $actor, int|string $id, string $action, string $version): void
{
    $id = validated_application_id((string) $id);
    // Discover the club before opening the transaction. A consistent read
    // inside it can leave MariaDB with a stale snapshot after the club lock waits.
    $lookup=$db->prepare('SELECT id_club FROM membership_applications WHERE id_application=CAST(? AS UNSIGNED)');
    $lookup->execute([$id]);$clubId=$lookup->fetchColumn();
    if ($clubId===false) { throw new InvalidSubmission(404); }
    database_transaction($db, static function () use ($db,$actor,$id,$action,$version,$clubId): void {
        // Same club-first order as legacy add_membership: serializes review and direct addition.
        $club=club_record($db,(int)$clubId,true);
        $query=$db->prepare('SELECT * FROM membership_applications WHERE id_application=CAST(? AS UNSIGNED) FOR UPDATE');
        $query->execute([$id]);$application=$query->fetch(PDO::FETCH_ASSOC);
        if (!$application || (int)$application['id_club']!==(int)$clubId) { throw new InvalidSubmission(409); }
        // Refresh role under locks: a session snapshot must not retain a demoted actor's authority.
        // Lock both users in ID order, consistent with account lifecycle writers.
        $records = lock_business_users($db, [$actor['id_user'], (int)$application['id_user']]);
        if(!isset($records[$actor['id_user']],$records[(int)$application['id_user']])){throw new InvalidSubmission(403);}
        assert_locked_business_actor($actor, $records, ['admin','encadrant','etudiant']);
        $next=membership_transition($actor,$application,$club['responsable_id']===null?null:(int)$club['responsable_id'],$action);
        expect_version($application,$version);
        if ($next !== 'cancelled') { require_open_club($club); }
        if ($next==='approved') {
            $columns = MEMBERSHIP_APPLICATIONS_ENABLED ? ',ended_at' : '';
            $member=$db->prepare('SELECT id_membre'.$columns.' FROM membres WHERE id_user=? AND id_club=? LOCK IN SHARE MODE');
            $member->execute([$application['id_user'],$clubId]);
            // An administrator may already have added this member while the request was pending.
            // Preserve that membership and its role instead of duplicating or downgrading it.
            $existing = $member->fetch(PDO::FETCH_ASSOC);
            if (($existing['ended_at'] ?? null) !== null) { throw new InvalidSubmission(409, 'lifecycle.no_rejoin'); }
            if ($existing===false) {
                $db->prepare("INSERT INTO membres(id_user,id_club,role_membre) VALUES (?,?,'Membre')")->execute([$application['id_user'],$clubId]);
            }
        }
        $db->prepare('UPDATE membership_applications SET statut=?,reviewed_at=CURRENT_TIMESTAMP,reviewed_by=? WHERE id_application=CAST(? AS UNSIGNED)')
            ->execute([$next,$next==='cancelled'?null:$actor['id_user'],$id]);
        if ($next!=='cancelled') {
            $notice='Votre demande pour « '.$club['nom_club'].' » a été '.($next==='approved'?'acceptée.':'refusée.').' Consultez vos demandes d’adhésion.';
            $db->prepare('INSERT INTO notifications(id_user,message,lu) VALUES (?,?,0)')->execute([$application['id_user'],$notice]);
        }
    });
}
