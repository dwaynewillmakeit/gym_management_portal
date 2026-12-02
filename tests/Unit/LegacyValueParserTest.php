<?php

namespace Tests\Unit;

use App\Support\Assessments\LegacyValueParser as P;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LegacyValueParserTest extends TestCase
{
    public static function cases(): array
    {
        return [
            // metric, raw, status, value
            'plain number' => ['weight', '180', P::OK, '180.00'],
            'decimal' => ['weight', '180.5', P::OK, '180.50'],
            'rounded to 2dp' => ['weight', '180.555', P::OK, '180.56'],
            'lbs suffix' => ['weight', '180 lbs', P::OK, '180.00'],
            'lb no space, caps' => ['weight', '180LB', P::OK, '180.00'],
            'padded' => ['weight', '  175  ', P::OK, '175.00'],
            'inches' => ['waist', '32in', P::OK, '32.00'],
            'inch mark' => ['waist', '32"', P::OK, '32.00'],
            'inches word' => ['arm', '12.5 inches', P::OK, '12.50'],
            'percent' => ['body_fat', '24%', P::OK, '24.00'],
            'bmi plain' => ['bmi', '24.3', P::OK, '24.30'],
            'blank' => ['weight', '', P::BLANK, null],
            'null' => ['weight', null, P::BLANK, null],
            'dash' => ['waist', '-', P::BLANK, null],
            'n/a' => ['waist', 'N/A', P::BLANK, null],
            'zero' => ['muscle', '0', P::BLANK, null],
            'kg not converted' => ['weight', '80kg', P::UNPARSED, null],
            'cm not converted' => ['waist', '81 cm', P::UNPARSED, null],
            'unit for wrong metric' => ['waist', '32 lbs', P::UNPARSED, null],
            'comma decimal' => ['weight', '80,5', P::UNPARSED, null],
            'words' => ['weight', 'about 180', P::UNPARSED, null],
            'range' => ['waist', '32-34', P::UNPARSED, null],
            'too big (typo)' => ['weight', '1800', P::UNPARSED, null],
            'too small' => ['waist', '1', P::UNPARSED, null],
            'negative' => ['weight', '-180', P::UNPARSED, null],
        ];
    }

    #[DataProvider('cases')]
    public function test_parse(string $metric, ?string $raw, string $status, ?string $value): void
    {
        $result = P::parse($metric, $raw);

        $this->assertSame($status, $result['status']);
        $this->assertSame($value, $result['value']);
        if ($status === P::UNPARSED) {
            $this->assertNotEmpty($result['reason']);
        }
    }
}
