<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();
$actor=require_auth();
$club=handle_submission(fn()=>club_record($conn,query_id('id')));
$id = (int)$club['id_club'];
$archived = $club['archived_at'] ?? null;
$canRoster = $actor['role'] === 'admin' || ($actor['role'] === 'encadrant' && (int)$club['responsable_id'] === $actor['id_user']);
$view = handle_submission(fn()=>query_text('view'));
$history = MEMBERSHIP_APPLICATIONS_ENABLED && $view === 'members';
$reasonErrorMember = null;
if ($history && !$canRoster) { handle_submission(fn()=>throw new InvalidSubmission(403)); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    try {
        $action = submitted_text('lifecycle_action');
        if ($action === 'archive' || $action === 'reactivate') {
            set_club_archive($conn,$actor,$id,$action === 'archive',submitted_text('version'),submitted_text('unassign') === '1');
        } elseif ($action === 'leave' || $action === 'remove') {
            end_club_membership($conn,$actor,$id,submitted_id('member_id'),$action,submitted_text('reason'));
        } else {
            throw new InvalidSubmission();
        }
        $_SESSION['product_notice'] = t('lifecycle.saved_'.$action);
        redirect_internal('/STUDYCLUB/dashboard/club.php?id='.$id.($history ? '&view=members' : ''));
    } catch (InvalidSubmission $error) {
        if (!$history || $error->translationKey !== 'lifecycle.reason_required') {
            handle_submission(fn()=>throw $error);
        }
        http_response_code(400);
        $reasonErrorMember = handle_submission(fn()=>submitted_id('member_id'));
    } catch (PDOException $error) {
        handle_submission(fn()=>throw $error);
    }
}
$responsible = club_responsible($conn, $club['responsable_id'] === null ? null : (int)$club['responsable_id']);
$eligibleResponsible = $responsible !== null && eligible_club_responsible($responsible);
$today = institution_day();
$active = MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND ended_at IS NULL' : '';
$count=$conn->prepare('SELECT COUNT(*) FROM membres WHERE id_club=?'.$active);$count->execute([$id]);$memberCount=$count->fetchColumn();
$ownMembership = null;
if (MEMBERSHIP_APPLICATIONS_ENABLED) {
    $own = $conn->prepare('SELECT id_membre,ended_at FROM membres WHERE id_club=? AND id_user=?');
    $own->execute([$id,$actor['id_user']]);
    $ownMembership = $own->fetch(PDO::FETCH_ASSOC) ?: null;
}
$roster = null;
$events = null;
if ($history) {
    $rosterScope = $actor['role'] === 'admin' ? 'm.id_club=?' : 'm.id_club=? AND c.responsable_id=?';
    $rosterParams = $actor['role'] === 'admin' ? [$id] : [$id,$actor['id_user']];
    $roster = handle_submission(fn()=>paginated($conn,
        'FROM membres m JOIN clubs c ON c.id_club=m.id_club JOIN users u ON u.id_user=m.id_user LEFT JOIN club_membership_audit a ON a.member_id=m.id_membre',
        'm.id_membre,m.date_adhesion,m.ended_at,m.role_membre,u.nom,u.prenom,a.action,a.reason',
        $rosterScope,$rosterParams,'(m.ended_at IS NULL) DESC,m.id_membre DESC'));
} else {
    $events=handle_submission(fn()=>paginated($conn,'FROM evenements','id_event,titre,date_event,statut','id_club=?',[$id],'date_event DESC,id_event DESC'));
}
include __DIR__.'/../includes/header.php'; ?>
<main class="container" id="main-content" tabindex="-1">
<a class="back-link" href="clubs.php"><?=ui_icon('arrow-left','action')?><?=e(t('club.back'))?></a><div class="page-heading"><div><h1><?=ui_icon('users-round','section')?><?=e($club['nom_club'])?></h1><p><?=e(t('club.member_count',['count'=>localized_number((int)$memberCount)]))?></p></div>
<?php if($actor['role']==='admin' && $archived === null):?><a class="action-link" href="club-edit.php?id=<?=e($id)?>"><?=ui_icon('pencil','action')?><?=e(t('club.edit'))?></a><?php endif;?></div>
<?php if (MEMBERSHIP_APPLICATIONS_ENABLED): ?>
<p><strong class="status-label" data-state="<?= $archived === null ? 'active' : 'archived' ?>"><?=ui_icon($archived === null ? 'users-round' : 'archive')?><?=e(t($archived === null ? 'lifecycle.active' : 'lifecycle.archived'))?></strong>
<?php if ($archived !== null): ?> · <?=e(localized_datetime($archived))?><?php endif; ?></p>
<?php if ($actor['role'] === 'admin'): $transition = $archived === null ? 'archive' : 'reactivate'; ?>
<details class="panel lifecycle-confirm"><summary class="icon-disclosure"><?=ui_icon($transition === 'archive' ? 'archive' : 'archive-restore','action')?><?=e(t('lifecycle.'.$transition))?><?=ui_icon('chevron-down')?><?=ui_icon('chevron-up')?></summary>
<form method="post"><?=csrf_field()?><input type="hidden" name="version" value="<?=e(entity_version($club))?>">
<p><?=e(t('lifecycle.confirm_'.$transition))?></p>
<?php if ($archived !== null && $club['responsable_id'] !== null): ?>
<label><input type="checkbox" name="unassign" value="1"> <?=e(t('lifecycle.reactivate_unassigned'))?></label>
<?php endif; ?>
<button name="lifecycle_action" value="<?=e($transition)?>"><?=ui_icon($transition === 'archive' ? 'archive' : 'archive-restore','action')?><span data-ui-label><?=e(t('lifecycle.'.$transition))?></span></button></form></details>
<?php endif; ?>
<?php if (!$history && $ownMembership !== null): ?>
<section class="panel"><h2><?=ui_icon($ownMembership['ended_at'] === null ? 'user-check' : 'history','section')?><?=e(t('lifecycle.your_membership'))?></h2>
<?php if ($ownMembership['ended_at'] === null): ?>
<details class="lifecycle-confirm"><summary class="icon-disclosure"><?=ui_icon('user-round-minus','action')?><?=e(t('lifecycle.leave'))?><?=ui_icon('chevron-down')?><?=ui_icon('chevron-up')?></summary><form method="post"><?=csrf_field()?>
<input type="hidden" name="member_id" value="<?=e($ownMembership['id_membre'])?>">
<p><?=e(t('lifecycle.confirm_leave'))?></p>
<button name="lifecycle_action" value="leave"><?=ui_icon('user-round-minus','action')?><span data-ui-label><?=e(t('lifecycle.leave'))?></span></button></form></details>
<?php else: ?><p><?=e(t('lifecycle.no_rejoin'))?></p><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($canRoster): ?><a class="back-link" href="club.php?id=<?=e($id)?><?=$history ? '' : '&amp;view=members'?>"><?=ui_icon($history ? 'arrow-left' : 'history','action')?><?=e(t($history ? 'club.back_detail' : 'lifecycle.roster_history'))?></a><?php endif; ?>
<?php endif; ?>
<?php if ($roster !== null): ?>
<section class="panel"><h2><?=ui_icon('history','section')?><?=e(t('lifecycle.roster_history'))?></h2>
<?php if (!$roster['rows']): ?><p><?=e(t('club.none_members'))?></p><?php endif; ?>
<?php foreach ($roster['rows'] as $member):
    $memberId = (int)$member['id_membre']; $field = 'reason-'.$memberId;
    $invalid = $reasonErrorMember === $memberId; ?>
<article class="panel"><h3><bdi><?=e($member['prenom'].' '.$member['nom'])?></bdi></h3>
<p><?=e(localized_role($member['role_membre']))?> · <?=e(t('member.date'))?> <?=e(localized_date($member['date_adhesion']))?></p>
<?php if ($member['ended_at'] !== null): ?>
<p><?=ui_icon($member['action'] === 'remove' ? 'user-x' : 'user-round-minus')?><?=e(t($member['action'] === 'remove' ? 'lifecycle.removed' : 'lifecycle.departed'))?> · <?=e(localized_datetime($member['ended_at']))?></p>
<?php if ($member['reason'] !== null): ?><p><?=e(t('lifecycle.reason'))?> <bdi><?=e($member['reason'])?></bdi></p><?php endif; ?>
<?php elseif ($archived === null): ?>
<details class="lifecycle-confirm"<?=$invalid ? ' open' : ''?>><summary class="icon-disclosure"><?=ui_icon('user-x','action')?><?=e(t('lifecycle.remove'))?><?=ui_icon('chevron-down')?><?=ui_icon('chevron-up')?></summary><form method="post"><?=csrf_field()?>
<input type="hidden" name="member_id" value="<?=e($memberId)?>">
<p><?=e(t('lifecycle.confirm_remove'))?></p>
<label for="<?=e($field)?>"><?=e(t('lifecycle.reason'))?></label>
<textarea name="reason" id="<?=e($field)?>" required maxlength="500"<?=$invalid ? field_error_attributes($field,[$field=>t('lifecycle.reason_required')]) : ''?>></textarea>
<?php if ($invalid) { render_field_error($field,[$field=>t('lifecycle.reason_required')]); } ?>
<button name="lifecycle_action" value="remove"><?=ui_icon('user-x','action')?><span data-ui-label><?=e(t('lifecycle.remove'))?></span></button></form></details>
<?php endif; ?></article>
<?php endforeach; pagination_links($roster,['id'=>$id,'view'=>'members']); ?>
</section>
<?php elseif ($events !== null): ?>
<section class="panel"><h2><?=ui_icon('info','section')?><?=e(t('club.about'))?></h2><p class="prose"><?=e($club['description']?:t('club.no_description'))?></p></section>
<?php if ($eligibleResponsible): ?><p><?=ui_icon('shield-check')?><?=e(t('club.responsible'))?> <bdi><?=e($responsible['prenom'].' '.$responsible['nom'])?></bdi></p>
<?php elseif ($actor['role']==='admin' && $club['responsable_id'] !== null): ?><p role="status"><?=e(t('club.reassignment_required'))?></p><?php endif; ?>
<?php if($actor['role']==='etudiant' && $archived === null && $ownMembership === null):?><section class="panel"><h2><?=ui_icon('clipboard-list','section')?><?=e(t('club.join'))?></h2>
<?php if(MEMBERSHIP_APPLICATIONS_ENABLED):?>
<p><?=e(t('application.track'))?></p><a href="applications.php"><?=ui_icon('clipboard-list','action')?><?=e(t('application.mine'))?></a>
<form method="POST" action="applications.php"><?=csrf_field()?><input type="hidden" name="id_club" value="<?=e($club['id_club'])?>"><button name="action" value="apply"><?=ui_icon('clipboard-list','action')?><span data-ui-label><?=e(t('application.apply'))?></span></button></form>
<?php else:?><p><?=e(t('club.join_help'))?></p><?php endif;?></section><?php endif;?>
<?php if($canRoster):$members=$conn->prepare('SELECT u.nom,u.prenom,m.role_membre FROM membres m JOIN users u ON u.id_user=m.id_user WHERE m.id_club=?'.(MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND m.ended_at IS NULL' : '').' ORDER BY m.id_membre DESC LIMIT 50');$members->execute([$id]);?>
<section class="panel"><h2><?=ui_icon('user-round-check','section')?><?=e(t('club.roster'))?></h2><p><?=e(t('club.roster_help'))?></p><ul class="activity-list"><?php foreach($members as $m):?><li><?=e($m['prenom'].' '.$m['nom'])?> · <?=e(localized_role($m['role_membre']))?></li><?php endforeach;?></ul><?php if(!$memberCount):?><p><?=e(t('club.none_members'))?></p><?php endif;?></section><?php endif;?>
<section class="panel"><h2><?=ui_icon('calendar-days','section')?><?=e(t('club.activities'))?></h2><ul class="activity-list"><?php foreach($events['rows'] as $event):?><li><a href="event.php?id=<?=e($event['id_event'])?>"><?=e($event['titre'])?></a><span><?=e(localized_date($event['date_event']).' · '.localized_event_status(effective_event_status((string)$event['statut'], $event['date_event'], $today)))?></span></li><?php endforeach;?></ul><?php if(!$events['rows']):?><p><?=e(t('club.no_activity'))?></p><?php endif;?><?php pagination_links($events,['id'=>$club['id_club']]);?></section>
<?php endif; ?></main><?php include __DIR__.'/../includes/footer.php';?>
