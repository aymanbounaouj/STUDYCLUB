<?php
declare(strict_types=1);

function club_lifecycle_verify_schema(PDO $db): void
{
    $db->query('SELECT archived_at,lifecycle_version FROM clubs LIMIT 0');
    $db->query('SELECT ended_at FROM membres LIMIT 0');
    $db->query('SELECT actor_id,club_id,member_id,action,reason,created_at FROM club_membership_audit LIMIT 0');
    $engine = $db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='club_membership_audit'")->fetchColumn();
    if ($engine !== 'InnoDB') { throw new InvalidSubmission(503); }
}

function set_club_archive(PDO $db, array $actor, int $id, bool $archive, string $version, bool $unassign = false): void
{
    if (!MEMBERSHIP_APPLICATIONS_ENABLED) { throw new InvalidSubmission(404); }
    if ($actor['role'] !== 'admin') { throw new InvalidSubmission(403); }
    database_transaction($db, static function () use ($db, $actor, $id, $archive, $version, $unassign): void {
        $club = club_record($db, $id, true);
        $assigned = $club['responsable_id'] === null ? null : (int)$club['responsable_id'];
        if (!$archive && $unassign) { $assigned = null; }
        $ids = [$actor['id_user']];
        if (!$archive && $assigned !== null) { $ids[] = $assigned; }
        $users = lock_business_users($db, $ids);
        assert_locked_business_actor($actor, $users, ['admin']);
        expect_version($club, $version);
        if ($archive === ($club['archived_at'] !== null)) {
            throw new InvalidSubmission(409, 'lifecycle.state_changed');
        }
        if (!$archive && $assigned !== null
            && (!isset($users[$assigned]) || !eligible_club_responsible($users[$assigned]))) {
            throw new InvalidSubmission(409, 'lifecycle.ineligible_assignee');
        }
        $db->prepare('UPDATE clubs SET archived_at=IF(?,CURRENT_TIMESTAMP,NULL),responsable_id=?,lifecycle_version=lifecycle_version+1 WHERE id_club=?')
            ->execute([(int)$archive,$assigned,$id]);
        $db->prepare('INSERT INTO club_membership_audit(actor_id,club_id,action) VALUES(?,?,?)')
            ->execute([$actor['id_user'],$id,$archive ? 'archive' : 'reactivate']);
    });
}

function end_club_membership(PDO $db, array $actor, int $clubId, int $memberId, string $action, string $reason = ''): void
{
    if (!MEMBERSHIP_APPLICATIONS_ENABLED) { throw new InvalidSubmission(404); }
    validate_submission(in_array($action, ['leave','remove'], true));
    $reason = trim($reason);
    database_transaction($db, static function () use ($db, $actor, $clubId, $memberId, $action, $reason): void {
        $club = club_record($db, $clubId, true);
        assert_locked_business_actor($actor, lock_business_users($db, [$actor['id_user']]),
            $action === 'leave' ? ['admin','encadrant','etudiant'] : ['admin','encadrant']);
        if ($action === 'remove') {
            if ($actor['role'] === 'encadrant' && (int)$club['responsable_id'] !== $actor['id_user']) {
                throw new InvalidSubmission(403);
            }
            require_open_club($club);
            if (!valid_text($reason, 500, true, 2000) || preg_match('/[^\s\p{Z}]/u', $reason) !== 1) {
                throw new InvalidSubmission(400, 'lifecycle.reason_required');
            }
        }
        $query = $db->prepare('SELECT id_user,ended_at FROM membres WHERE id_membre=? AND id_club=? FOR UPDATE');
        $query->execute([$memberId,$clubId]);
        $member = $query->fetch(PDO::FETCH_ASSOC);
        if ($member === false || ($action === 'leave' && (int)$member['id_user'] !== $actor['id_user'])) {
            throw new InvalidSubmission(404);
        }
        if ($member['ended_at'] !== null) { throw new InvalidSubmission(409, 'lifecycle.no_rejoin'); }
        $db->prepare('UPDATE membres SET ended_at=CURRENT_TIMESTAMP WHERE id_membre=?')->execute([$memberId]);
        $db->prepare('INSERT INTO club_membership_audit(actor_id,club_id,member_id,action,reason,created_at)
            SELECT ?,id_club,id_membre,?,?,ended_at FROM membres WHERE id_membre=?')
            ->execute([$actor['id_user'],$action,$action === 'remove' ? $reason : null,$memberId]);
    });
}
