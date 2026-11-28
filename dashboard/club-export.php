<?php
require_once __DIR__.'/../includes/bootstrap.php';
$conn = app_connection();
$actor=require_any_role(['admin','encadrant']);
if($_SERVER['REQUEST_METHOD']!=='GET'){header('Allow: GET');app_safe_error_response(405,'Méthode refusée','Utilisez le lien d’export.');}
$search=handle_submission(fn()=>query_text('q'));
$where="c.nom_club LIKE ? ESCAPE '!'";$params=[literal_search($search)];
if($actor['role']==='encadrant'){$where.=' AND c.responsable_id=?';$params[]=$actor['id_user'];}
$activeMembers = MEMBERSHIP_APPLICATIONS_ENABLED ? ' AND m.ended_at IS NULL' : '';
$statement=$conn->prepare('SELECT c.nom_club,
 (SELECT COUNT(DISTINCT m.id_user) FROM membres m WHERE m.id_club=c.id_club'.$activeMembers.') membres,
 (SELECT COUNT(*) FROM evenements e WHERE e.id_club=c.id_club) evenements
 FROM clubs c WHERE '.$where.' ORDER BY c.nom_club,c.id_club LIMIT 501');
$statement->execute($params);$rows=$statement->fetchAll();
if(count($rows)>500){app_safe_error_response(413,'Export trop volumineux','Affinez la recherche : 500 clubs maximum par export.');}
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="studyclub-clubs.csv"');
echo "\xEF\xBB\xBF";
$output=fopen('php://output','wb');
fputcsv($output,[t('export.club'),t('export.members'),t('export.events')],',','"','');
foreach($rows as $row){fputcsv($output,[csv_cell($row['nom_club']),(string)$row['membres'],(string)$row['evenements']],',','"','');}
fclose($output);
