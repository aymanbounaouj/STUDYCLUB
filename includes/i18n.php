<?php
declare(strict_types=1);
const STUDYCLUB_LOCALES = ['fr','en','ar'];

function initialize_locale(string $default = 'fr'): void
{
    if (!in_array($default,STUDYCLUB_LOCALES,true)) { throw new RuntimeException('Invalid default locale.'); }
    if (isset($_GET['lang'])) {
        if (!is_string($_GET['lang']) || !in_array($_GET['lang'],STUDYCLUB_LOCALES,true)) { throw new InvalidSubmission(); }
        $_SESSION['locale']=$_GET['lang'];
    }
    if (!in_array($_SESSION['locale']??null,STUDYCLUB_LOCALES,true)) { $_SESSION['locale']=$default; }
}

function current_locale(): string
{
    return in_array($_SESSION['locale']??null,STUDYCLUB_LOCALES,true)?$_SESSION['locale']:'fr';
}

function locale_direction(): string { return current_locale()==='ar'?'rtl':'ltr'; }

function translation_catalog(string $locale): array
{
    if (!in_array($locale,STUDYCLUB_LOCALES,true)) { throw new InvalidArgumentException('Unsupported locale.'); }
    static $catalogs=[];
    return $catalogs[$locale]??=require __DIR__.'/../locales/'.$locale.'.php';
}

function t(string $key, array $values = []): string
{
    $text=translation_catalog(current_locale())[$key]??translation_catalog('fr')[$key]??$key;
    $replacements=[];foreach($values as $name=>$value){$replacements['{'.$name.'}']=(string)$value;}
    return strtr($text,$replacements);
}

function locale_link(string $locale): string
{
    if (!in_array($locale,STUDYCLUB_LOCALES,true)) { throw new InvalidArgumentException('Unsupported locale.'); }
    $parameters=[];
    foreach(['id','q','status','box','recipient','page','responsible_q','club_q','view'] as $key){
        if(isset($_GET[$key])&&is_string($_GET[$key])&&strlen($_GET[$key])<=400){$parameters[$key]=$_GET[$key];}
    }
    $parameters['lang']=$locale;
    return '?'.http_build_query($parameters);
}

function language_switcher(): void
{
    echo '<nav class="language-switcher" aria-label="'.e(t('language.label')).'">';
    foreach(['fr'=>'Français','en'=>'English','ar'=>'العربية']as $locale=>$name){
        echo '<a lang="'.e($locale).'" href="'.e(locale_link($locale)).'"'.(current_locale()===$locale?' aria-current="true"':'').'>'.e($name).'</a>';
    }
    echo '</nav>';
}

function localized_number(int $number): string
{
    return current_locale()==='ar'?strtr((string)$number,['0'=>'٠','1'=>'١','2'=>'٢','3'=>'٣','4'=>'٤','5'=>'٥','6'=>'٦','7'=>'٧','8'=>'٨','9'=>'٩']):(string)$number;
}

function localized_date(string $date): string
{
    if (!valid_calendar_date($date)) { return $date; }
    $value=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC'));
    if ($value===false) { return $date; }
    return $value->format(current_locale()==='en'?'m/d/Y':'d/m/Y');
}

/** Translate only known application copy; arbitrary user/stored content is preserved. */
function translated_copy(string $text): string
{
    static $keys = null;
    $keys ??= array_flip(translation_catalog('fr'));
    return isset($keys[$text]) ? t($keys[$text]) : $text;
}

/** Render only exact known system notifications; never rewrite stored messages. */
function localized_notification(string $message): string
{
    if ($message === 'Vous avez reçu un nouveau message. Consultez votre messagerie.') {
        return t('notification.new_message');
    }
    if (preg_match('/^Votre demande pour « (.{1,100}) » a été (acceptée|refusée)\. Consultez vos demandes d’adhésion\.$/usD', $message, $match) === 1) {
        return t($match[2] === 'acceptée' ? 'notification.membership_approved' : 'notification.membership_rejected', ['club' => $match[1]]);
    }
    return $message;
}

function localized_event_status(string $status): string
{
    return match ($status) { 'à venir'=>t('event.upcoming'), 'terminé'=>t('event.completed'), default=>$status };
}

function localized_role(string $role): string
{
    $key=['admin'=>'role.admin','encadrant'=>'role.encadrant','etudiant'=>'role.etudiant','Membre'=>'member.member','Président'=>'member.president','Secrétaire'=>'member.secretary'][$role]??null;
    return $key===null?$role:t($key);
}

/** SQL DATETIME is a local wall time; do not invent a timezone conversion. */
function localized_datetime(string $value): string
{
    $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$value,new DateTimeZone('UTC'));
    if($date===false||$date->format('Y-m-d H:i:s')!==$value){return $value;}
    return localized_date($date->format('Y-m-d')).' '.$date->format('H:i:s');
}
