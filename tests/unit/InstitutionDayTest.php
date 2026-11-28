<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class InstitutionDayTest extends TestCase
{
    public function testInstitutionDayAtMonthYearAndDaylightSavingBoundaries(): void
    {
        $prior = getenv('APP_TIMEZONE');
        $priorPhp = date_default_timezone_get();
        putenv('APP_TIMEZONE=Europe/Paris');
        date_default_timezone_set('Pacific/Honolulu');
        try {
            foreach ([
                '2026-12-31T22:59:59Z'=> '2026-12-31',
                '2026-12-31T23:00:00Z'=> '2027-01-01',
                '2026-03-31T21:59:59Z'=> '2026-03-31',
                '2026-03-31T22:00:00Z'=> '2026-04-01',
                '2026-03-29T00:59:59Z'=> '2026-03-29',
                '2026-03-29T01:00:00Z'=> '2026-03-29',
                '2026-10-25T00:59:59Z'=> '2026-10-25',
                '2026-10-25T01:00:00Z'=> '2026-10-25',
            ] as $instant=>$expected) {
                self::assertSame($expected, institution_day(new DateTimeImmutable($instant)), $instant);
            }
        } finally {
            putenv($prior === false ? 'APP_TIMEZONE' : 'APP_TIMEZONE='.$prior);
            date_default_timezone_set($priorPhp);
        }
    }

    public function testDayBasedStatusAndOverdueDisplay(): void
    {
        $day = '2026-11-15';
        self::assertTrue(event_date_matches_status($day, 'à venir', $day));
        self::assertTrue(event_date_matches_status($day, 'terminé', $day));
        self::assertFalse(event_date_matches_status('2026-11-14', 'à venir', $day));
        self::assertFalse(event_date_matches_status('2026-11-16', 'terminé', $day));
        self::assertSame('terminé', effective_event_status('à venir', '2026-11-14', $day));
        self::assertSame('à venir', effective_event_status('à venir', $day, $day));
    }
}
