<?php

namespace Webrek\MxValidation\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Webrek\MxValidation\Exceptions\InvalidIdentifierException;
use Webrek\MxValidation\Tests\TestCase;
use Webrek\MxValidation\ValueObjects\Curp;
use Webrek\MxValidation\ValueObjects\Rfc;

class CalendarDateTest extends TestCase
{
    public static function impossibleDates(): array
    {
        return [['230231'], ['230229'], ['240431'], ['240000'], ['241301']];
    }

    #[DataProvider('impossibleDates')]
    public function test_identifiers_reject_impossible_dates_even_with_a_valid_check_digit(string $date): void
    {
        $curp = 'TEST' . $date . 'HDFBCDA';
        $rfc = 'TEST' . $date . 'AB';

        $this->assertNull(Curp::tryParse($curp . Curp::checkDigit($curp)));
        $this->assertNull(Rfc::tryParse($rfc . Rfc::checkDigit($rfc)));
    }

    public function test_curp_uses_its_century_marker_for_leap_centuries(): void
    {
        $nineteenHundred = 'TEST000229HDFBCD0';
        $twoThousand = 'TEST000229HDFBCDA';

        $this->assertFalse(Curp::isValid($nineteenHundred . Curp::checkDigit($nineteenHundred)));
        $curp = Curp::parse($twoThousand . Curp::checkDigit($twoThousand));
        $this->assertSame('2000-02-29', $curp->birthDate()->toDateString());
    }

    public function test_rfc_preserves_possible_leap_centuries_and_generic_identifiers(): void
    {
        foreach (['TEST000229AB', 'TEST240229AB', 'TES240229AB'] as $body) {
            $this->assertTrue(Rfc::isValid($body . Rfc::checkDigit($body)));
        }

        foreach (Rfc::GENERIC as $rfc) {
            $this->assertTrue(Rfc::parse($rfc)->isGeneric());
        }
    }

    public function test_curp_generation_does_not_normalize_an_impossible_birth_date(): void
    {
        $this->expectException(InvalidIdentifierException::class);
        Curp::fromName('Fixture', 'Fixture', 'Fixture', '2023-02-31', 'H', 'DF');
    }

    public function test_rfc_generation_does_not_normalize_an_impossible_birth_date(): void
    {
        $this->expectException(InvalidIdentifierException::class);
        Rfc::fromName('Fixture', 'Fixture', 'Fixture', '2023-02-31');
    }
}
