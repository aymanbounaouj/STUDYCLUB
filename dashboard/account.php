<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn=app_connection();$actor=require_role('admin');
if(!ACCOUNT_MANAGEMENT_ENABLED){app_safe_error_response(404,t('account.disabled'),t('account.disabled_help'));}
if(!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)){handle_submission(fn()=>throw new InvalidSubmission(405));}
handle_submission(fn()=>account_verify_schema($conn));
require_once __DIR__.'/../includes/account-views.php';
$id=handle_submission(fn()=>query_id('id'));
$query=$conn->prepare('SELECT id_user,nom,prenom,role,is_active,session_version FROM users WHERE id_user=?');$query->execute([$id]);$target=$query->fetch(PDO::FETCH_ASSOC);
if(!$target){handle_submission(fn()=>throw new InvalidSubmission(404));}
$errors=[];$values=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_valid_csrf();$actor=require_role('admin');
    [$action,$role,$version,$password]=handle_submission(fn()=>[submitted_text('action'),submitted_text('role'),submitted_text('version'),submitted_text('current_password',false)]);
    $values=['action'=>$action,'role'=>$role];
    $expected=filter_var($version,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($expected===false){$errors['action']=t('account.conflict');}
    if($password===''||strlen($password)>4096){$errors['current_password']=t('account.confirm_failed');}
    if(!$errors){try{account_manage($conn,$actor['id_user'],$id,$action,$role,$expected,$password);$_SESSION['product_notice']=t('account.saved');redirect_internal('/STUDYCLUB/dashboard/account.php?id='.$id);}
        catch(InvalidSubmission $error){if(!in_array($error->status,[400,403,409],true)){handle_submission(fn()=>throw $error);}$errors[$error->status===403?'current_password':'action']=t($error->status===403?'account.confirm_failed':'account.conflict');}
        catch(PDOException $error){handle_submission(fn()=>throw $error);}}
    unset($password);http_response_code(400);
}
$audit=$conn->prepare('SELECT action,created_at FROM account_audit WHERE target_id=? ORDER BY id DESC LIMIT 20');$audit->execute([$id]);$history=$audit->fetchAll(PDO::FETCH_ASSOC);
include __DIR__.'/../includes/header.php'; ?>
<main class="container" id="main-content" tabindex="-1"><a class="back-link" href="users.php"><?=e(t('nav.accounts'))?></a><h1><?=ui_icon('user-round-cog','section')?><?=e(t('account.manage'))?>: <?=e($target['prenom'].' '.$target['nom'])?></h1><?php render_account_manage_form($target,$values,$errors); ?>
<section class="panel"><h2><?=ui_icon('history','section')?><?=e(t('account.history'))?></h2><p><?=e(t('account.history_help'))?></p><ul class="activity-list"><?php foreach($history as $event): ?><li><span><?=e(t('account.action_'.$event['action']))?></span><time><?=e(localized_datetime($event['created_at']))?></time></li><?php endforeach; ?></ul><?php if(!$history): ?><p><?=e(t('account.no_history'))?></p><?php endif; ?></section></main>
<?php include __DIR__.'/../includes/footer.php'; ?>
