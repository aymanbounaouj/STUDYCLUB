<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
final class NotificationLocaleTest extends TestCase
{
    public function testMembershipSystemCopyLocalizesWithoutChangingClub():void{
        $_SESSION['locale']='en';
        $club='<b>Club عربي</b>';
        $message='Votre demande pour « '.$club.' » a été acceptée. Consultez vos demandes d’adhésion.';
        $rendered=localized_notification($message);
        self::assertStringContainsString('approved',$rendered);
        self::assertStringContainsString($club,$rendered);
        self::assertStringNotContainsString('<b>',htmlspecialchars($rendered,ENT_QUOTES,'UTF-8'));
        self::assertStringContainsString('acceptée',$message);
    }
    public function testUnknownNotificationIsPreserved():void{$_SESSION['locale']='ar';self::assertSame('Bonjour club personnel',localized_notification('Bonjour club personnel'));}
    public function testRejectedSystemNotificationUsesArabicCatalog():void{$_SESSION['locale']='ar';self::assertSame(t('notification.membership_rejected',['club'=>'Chess']),localized_notification('Votre demande pour « Chess » a été refusée. Consultez vos demandes d’adhésion.'));}
    protected function tearDown():void{$_SESSION['locale']='fr';}
}
