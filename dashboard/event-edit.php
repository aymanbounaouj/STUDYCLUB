<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();
$actor=require_any_role(['admin','encadrant']);$id=handle_submission(fn()=>query_id('id'));$event=handle_submission(fn()=>event_record($conn,$id));handle_submission(fn()=>authorize_club($conn,$actor,$event['id_club']===null?null:(int)$event['id_club']));if ($event['id_club'] !== null) { handle_submission(fn()=>require_open_club(club_record($conn,(int)$event['id_club']))); }$form=$event;$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();$actor=require_any_role(['admin','encadrant']);
 try{
  $title=submitted_text('titre');$description=submitted_text('description');$date=submitted_text('date_event');$status=submitted_text('statut');$clubId=submitted_id('id_club');$version=submitted_text('version');
  expect_version($event,$version);
  $form=array_replace($event,['titre'=>$title,'description'=>$description,'date_event'=>$date,'statut'=>$status,'id_club'=>$clubId]);
  if(!valid_text($title,150)){$errors['titre']=t('validation.title');}
  if(!valid_text($description,65535,false)){$errors['description']=t('validation.description');$form['description']='';}
  if(!valid_calendar_date($date)){$errors['date_event']=t('validation.date');}
  if(!in_array($status,['à venir','terminé'],true)){$errors['statut']=t('validation.status');}
  if(!$errors&&!event_date_matches_status($date,$status,institution_day())){$errors['date_event']=t('validation.date_status');}
  if(!$errors){update_event($conn,$actor,$id,$title,$description,$date,$status,$clubId,$version);$_SESSION['product_notice']=t('event.updated');redirect_internal('/STUDYCLUB/dashboard/event.php?id='.$id);}
 }catch(InvalidSubmission $error){if($error->status!==400){handle_submission(fn()=>throw $error);}$errors['id_club']=t('validation.event_club');}
 catch(PDOException $error){handle_submission(fn()=>throw $error);}
 http_response_code(400);
}
$clubSearch=handle_submission(fn()=>query_text('club_q'));
$clubWhere="(id_club=? OR nom_club LIKE ? ESCAPE '!')";$clubParams=[(int)$form['id_club'],literal_search($clubSearch)];
if($actor['role']==='encadrant'){$clubWhere.=' AND responsable_id=?';$clubParams[]=$actor['id_user'];}
if (MEMBERSHIP_APPLICATIONS_ENABLED) { $clubWhere.=' AND archived_at IS NULL'; }
$clubParams[]=(int)$form['id_club'];$clubs=$conn->prepare('SELECT id_club,nom_club FROM clubs WHERE '.$clubWhere.' ORDER BY (id_club=?) DESC,nom_club,id_club LIMIT 200');$clubs->execute($clubParams);include __DIR__.'/../includes/header.php';?>
<main class="container" id="main-content" tabindex="-1"><a class="back-link" href="event.php?id=<?=e($id)?>"><?=ui_icon('arrow-left','action')?><?=e(t('event.back'))?></a><h1><?=ui_icon('pencil','section')?><?=e(t('event.edit'))?></h1><form method="GET" class="filter-form"><input type="hidden" name="id" value="<?=e($id)?>"><label for="club_q"><?=e(t('event.search_club'))?></label><input id="club_q" name="club_q" maxlength="100" value="<?=e($clubSearch)?>"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button></form><p><?=e(t('common.reload_help'))?></p><?php render_edit_errors($errors);?>
<form method="POST" class="panel form"><?=csrf_field()?><input type="hidden" name="version" value="<?=e(entity_version($event))?>">
<label for="titre"><?=e(t('common.title'))?></label><input name="titre" id="titre" value="<?=e($form['titre'])?>" maxlength="150" required<?=field_error_attributes('titre',$errors)?>><?php render_field_error('titre',$errors);?>
<label for="description"><?=e(t('common.description'))?></label><textarea name="description" id="description"<?=field_error_attributes('description',$errors)?>><?=e($form['description'])?></textarea><?php render_field_error('description',$errors);?>
<label for="date_event"><?=e(t('common.date'))?></label><input type="date" name="date_event" id="date_event" value="<?=e($form['date_event'])?>" required<?=field_error_attributes('date_event',$errors,'date-rule')?>><?php render_field_error('date_event',$errors);?>
<label for="id_club"><?=e(t('event.organizer'))?></label><select name="id_club" id="id_club" required<?=field_error_attributes('id_club',$errors)?>><option value=""><?=e(t('club.select_plain'))?></option><?php foreach($clubs as $c):?><option value="<?=e($c['id_club'])?>" <?=(int)$form['id_club']===(int)$c['id_club']?'selected':''?>><?=e($c['nom_club'])?></option><?php endforeach;?></select><?php render_field_error('id_club',$errors);?>
<label for="statut"><?=e(t('common.status'))?></label><select name="statut" id="statut"<?=field_error_attributes('statut',$errors,'date-rule')?>><?php foreach(['à venir','terminé'] as $s):?><option value="<?=e($s)?>" <?=$form['statut']===$s?'selected':''?>><?=e(localized_event_status($s))?></option><?php endforeach;?></select><?php render_field_error('statut',$errors);?>
<p id="date-rule"><?=e(t('event.edit_rules'))?></p><p><?=e(t('event.select_help'))?></p><button><?=ui_icon('save','action')?><span data-ui-label><?=e(t('common.save_changes'))?></span></button><?php ui_cancel_link('event.php?id='.$id); ?></form></main><?php include __DIR__.'/../includes/footer.php';?>
