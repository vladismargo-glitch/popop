<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Popop\Statistics\AgeStatistics;

final class AgeStatisticsTest extends TestCase
{
    #[DataProvider('scenarios')]
    public function testAverageUsesCompletedYears(array $birthDates, int $count, ?float $average): void
    {
        $result = (new AgeStatistics())->summarize($birthDates, new DateTimeImmutable('2026-12-01'));

        self::assertSame($count, $result['count']);
        self::assertSame($average, $result['average']);
    }

    public static function scenarios(): array
    {
        return [
            'AGE-01 completed years' => [['2000-12-01', '2000-12-02'], 2, 25.5],
            'AGE-02 no staff' => [[], 0, null],
            'AGE-03 invalid data' => [['2000-01-01', '2020-02-30', '2030-01-01', null], 1, 26.0],
            'AGE-04 rounding' => [['2000-12-01', '1998-12-01', '1999-12-02'], 3, 26.7],
        ];
    }
}
