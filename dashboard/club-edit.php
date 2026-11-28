<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();$actor=require_role('admin');
$id=handle_submission(fn()=>query_id('id'));
$savedClub=handle_submission(fn()=>club_record($conn,$id));handle_submission(fn()=>require_open_club($savedClub));$errors=[];$submittedName=null;$submittedDescription=null;$selectedResponsible=(int)$savedClub['responsable_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();$actor=require_role('admin');
 try{$responsible=submitted_text('responsable_id');$name=submitted_text('nom_club', false);$description=submitted_text('description');$version=submitted_text('version');expect_version($savedClub,$version);$submittedName=$name;$submittedDescription=$description;
 $candidateResponsible=$responsible==='0'?0:submitted_id('responsable_id');
 if($candidateResponsible!==0&&$candidateResponsible!==(int)$savedClub['responsable_id']){
     $eligible=$conn->prepare("SELECT id_user FROM users WHERE id_user=? AND role IN ('admin','encadrant')"
         . (ACCOUNT_MANAGEMENT_ENABLED ? ' AND is_active=1' : ''));
     $eligible->execute([$candidateResponsible]);validate_submission($eligible->fetchColumn()!==false);
 }
 $selectedResponsible=$candidateResponsible;
 if(!valid_text(normalized_club_name($name),100)){$errors['nom_club']=t('validation.name');}
 if(!valid_text($description,65535,false)){$errors['description']=t('validation.description');$submittedDescription='';}
 if(!$errors){update_club($conn,$actor,$id,$name,$description,$responsible==='0'?null:submitted_id('responsable_id'),$version);$_SESSION['product_notice']=t('club.updated');redirect_internal('/STUDYCLUB/dashboard/club.php?id='.$id);}
 }catch(InvalidSubmission $error){
     if ($error->translationKey === 'club.name_duplicate') {
         $errors['nom_club'] = t('club.name_duplicate');
         http_response_code(409);
     } else {
         if($error->status!==400){handle_submission(fn()=>throw $error);}
         $errors['responsable_id']=t('validation.owner');
     }
 }catch(PDOException $error){handle_submission(fn()=>throw $error);}
 if (http_response_code() !== 409) { http_response_code(400); }
}

$club=$savedClub;$displayName=$submittedName??$club['nom_club'];$displayDescription=$submittedDescription??$club['description'];$responsibleSearch=handle_submission(fn()=>query_text('responsible_q'));
$storedResponsible = club_responsible($conn, $savedClub['responsable_id'] === null ? null : (int)$savedClub['responsable_id']);
$historicalResponsible = $storedResponsible !== null && !eligible_club_responsible($storedResponsible);
$eligibleRole = "role IN ('admin','encadrant')" . (ACCOUNT_MANAGEMENT_ENABLED ? ' AND is_active=1' : '');
$usersQuery=$conn->prepare("SELECT id_user,nom,prenom FROM users WHERE ($eligibleRole) AND (id_user=? OR nom LIKE ? ESCAPE '!' OR prenom LIKE ? ESCAPE '!') ORDER BY (id_user=?) DESC,nom,prenom,id_user LIMIT 200");$usersQuery->execute([(int)$selectedResponsible,literal_search($responsibleSearch),literal_search($responsibleSearch),(int)$selectedResponsible]);$users=$usersQuery->fetchAll();include __DIR__.'/../includes/header.php';?>
<main class="container" id="main-content" tabindex="-1"><a class="back-link" href="club.php?id=<?=e($id)?>"><?=ui_icon('arrow-left','action')?><?=e(t('club.back_detail'))?></a><h1><?=ui_icon('pencil','section')?><?=e(t('club.edit_title'))?></h1><p><?=e(t('club.assignment_help'))?></p>
<form method="GET" class="filter-form"><input type="hidden" name="id" value="<?=e($id)?>"><label for="responsible_q"><?=e(t('club.search_owner'))?></label><input name="responsible_q" id="responsible_q" value="<?=e($responsibleSearch)?>" maxlength="100"><button><?=ui_icon('search','action')?><span data-ui-label><?=e(t('common.search'))?></span></button></form><p><?=e(t('club.owner_help'))?></p><?php render_edit_errors($errors);?><form method="POST" class="panel form"><?=csrf_field()?><input type="hidden" name="version" value="<?=e(entity_version($club))?>">
<label for="nom_club"><?=e(t('club.name'))?></label><input id="nom_club" name="nom_club" value="<?=e($displayName)?>" required maxlength="100"<?=field_error_attributes('nom_club',$errors)?>><?php render_field_error('nom_club',$errors);?>
<label for="description"><?=e(t('common.description'))?></label><textarea id="description" name="description"<?=field_error_attributes('description',$errors)?>><?=e($displayDescription)?></textarea><?php render_field_error('description',$errors);?>
<label for="responsable_id"><?=e(t('club.responsible'))?></label><select id="responsable_id" name="responsable_id" required<?=field_error_attributes('responsable_id',$errors,$historicalResponsible?'responsibility-status':'')?>><option value="0" <?=$selectedResponsible===0?'selected':''?>><?=e(t('club.unassigned'))?></option><?php if($historicalResponsible): ?><option value="<?=e($savedClub['responsable_id'])?>" <?=$selectedResponsible===(int)$savedClub['responsable_id']?'selected':''?>><?=e(t('club.historical_responsible',['name'=>$storedResponsible['prenom'].' '.$storedResponsible['nom']]))?></option><?php endif; ?><?php foreach($users as $u):?><option value="<?=e($u['id_user'])?>" <?=(int)$selectedResponsible===(int)$u['id_user']?'selected':''?>><?=e($u['prenom'].' '.$u['nom'])?></option><?php endforeach;?></select><?php render_field_error('responsable_id',$errors);?><?php if($historicalResponsible): ?><p id="responsibility-status" role="status"><?=e(t('club.reassignment_required'))?></p><?php endif; ?>
<p><?=e(t('club.preserve_help'))?></p><button><?=ui_icon('save','action')?><span data-ui-label><?=e(t('common.save_changes'))?></span></button><?php ui_cancel_link('club.php?id='.$id); ?></form></main><?php include __DIR__.'/../includes/footer.php';?>
