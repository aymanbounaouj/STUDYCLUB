<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn=app_connection();$actor=require_role('admin');
if(!ACCOUNT_MANAGEMENT_ENABLED){app_safe_error_response(404,t('account.disabled'),t('account.disabled_help'));}
if(!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)){handle_submission(fn()=>throw new InvalidSubmission(405));}
handle_submission(fn()=>account_verify_schema($conn));
require_once __DIR__.'/../includes/account-views.php';
$values=[];$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_valid_csrf();$actor=require_role('admin');
    [$name,$firstName,$email,$password,$role,$confirmation]=handle_submission(fn()=>[submitted_text('nom'),submitted_text('prenom'),strtolower(submitted_text('email')),submitted_text('mot_de_passe',false),submitted_text('role'),submitted_text('current_password',false)]);
    $values=['nom'=>valid_text($name,100,false)?$name:'','prenom'=>valid_text($firstName,100,false)?$firstName:'','email'=>valid_text($email,150,false)?$email:'','role'=>in_array($role,STUDYCLUB_ROLES,true)?$role:'etudiant'];
    $errors=array_map(fn($key)=>t($key),account_provision_errors($name,$firstName,$email,$password,$role));
    if($confirmation===''||strlen($confirmation)>4096){$errors['current_password']=t('account.confirm_failed');}
    if(!$errors){
        try{$id=account_provision($conn,$actor['id_user'],$name,$firstName,$email,$password,$role,$confirmation);$_SESSION['product_notice']=t('account.created');redirect_internal('/STUDYCLUB/dashboard/account.php?id='.$id);}
        catch(InvalidSubmission $error){if($error->status!==403){handle_submission(fn()=>throw $error);}$errors['current_password']=t('account.confirm_failed');}
        catch(PDOException $error){if((string)$error->getCode()!=='23000'){handle_submission(fn()=>throw $error);}$errors['email']=t('account.duplicate');}
    }
    unset($password,$confirmation);http_response_code($errors?400:200);
}
include __DIR__.'/../includes/header.php'; ?>
<main class="container" id="main-content" tabindex="-1"><a class="back-link" href="users.php"><?=e(t('nav.accounts'))?></a><h1><?=ui_icon('user-round-cog','section')?><?=e(t('account.create'))?></h1><?php render_account_provision_form($values,$errors); ?></main>
<?php include __DIR__.'/../includes/footer.php'; ?>
