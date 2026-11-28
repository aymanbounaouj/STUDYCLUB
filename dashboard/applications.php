<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();
$actor=require_auth();
if (!MEMBERSHIP_APPLICATIONS_ENABLED) { app_safe_error_response(404,t('application.disabled'),t('application.disabled_help')); }
handle_submission(fn()=>membership_require_activation($conn));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_valid_csrf();$actor=require_auth();
    handle_submission(function () use ($conn,$actor): void {
        $action=submitted_text('action');
        if ($action==='apply') { membership_apply($conn,$actor,submitted_id('id_club')); }
        else { membership_decide($conn,$actor,submitted_text('id_application'),$action,submitted_text('version')); }
    });
    $_SESSION['product_notice']=t('application.saved');
    redirect_internal('/STUDYCLUB/dashboard/applications.php');
}
$where='1=1';$params=[];
if ($actor['role']==='etudiant') {$where='a.id_user=?';$params=[$actor['id_user']];}
elseif ($actor['role']==='encadrant') {$where='c.responsable_id=?';$params=[$actor['id_user']];}
$list=handle_submission(fn()=>paginated($conn,'FROM membership_applications a JOIN clubs c ON c.id_club=a.id_club JOIN users u ON u.id_user=a.id_user',
    'a.*,c.nom_club,c.archived_at,u.nom,u.prenom',$where,$params,"(a.statut='pending') DESC,a.requested_at DESC,a.id_application DESC"));
include __DIR__.'/../includes/header.php'; ?>
<main class="container" id="main-content" tabindex="-1"><h1><?=ui_icon('clipboard-list','section')?><?=e(t('nav.applications'))?></h1>
<p><?=e(t('application.help'))?></p>
<?php if (!$list['rows']):?><p><?=e(t('application.empty'))?></p><?php endif;?>
<?php foreach ($list['rows'] as $application):
    $record=array_intersect_key($application,array_flip(['id_application','id_user','id_club','statut','requested_at','reviewed_at','reviewed_by'])); ?>
<section class="panel"><h2><a href="club.php?id=<?=e($application['id_club'])?>"><?=e($application['nom_club'])?></a></h2>
<?php if ($actor['role']!=='etudiant'):?><p><?=e($application['prenom'].' '.$application['nom'])?></p><?php endif;?>
<p><span class="status-label" data-state="<?=e($application['statut'])?>"><?=ui_application_icon($application['statut'])?><?=e(application_status_label($application['statut']))?></span><?php if ($application['archived_at'] !== null): ?> · <?=e(t('lifecycle.archived'))?><?php endif; ?> · <?=e(localized_datetime($application['requested_at']))?></p>
<?php if ($application['statut']==='pending' && ($application['archived_at'] === null || $actor['role'] === 'etudiant')):?><form method="POST"><?=csrf_field()?><input type="hidden" name="id_application" value="<?=e($application['id_application'])?>"><input type="hidden" name="version" value="<?=e(entity_version($record))?>">
<?php if ($actor['role']==='etudiant'):?><button name="action" value="cancel"><?=ui_icon('ban','action')?><span data-ui-label><?=e(t('application.cancel'))?></span></button><?php else:?><button name="action" value="approve"><?=ui_icon('check','action')?><span data-ui-label><?=e(t('application.approve'))?></span></button><button name="action" value="reject"><?=ui_icon('circle-x','action')?><span data-ui-label><?=e(t('application.reject'))?></span></button><?php endif;?></form><?php endif;?></section>
<?php endforeach; pagination_links($list);?></main><?php include __DIR__.'/../includes/footer.php';?>
