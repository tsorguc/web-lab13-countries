<?php
namespace Tests;

use App\Country;
use PHPUnit\Framework\TestCase;

class CountryTest extends TestCase
{
    public function test_summarize_extracts_fields_from_normal_nager_date_payload(): void
    {
        $info = [
            'commonName'   => 'Bosnia and Herzegovina',
            'officialName' => 'Bosnia and Herzegovina',
            'countryCode'  => 'ba',
            'region'       => 'Europe',
            'borders'      => [
                ['commonName' => 'Croatia', 'countryCode' => 'HR'],
                ['commonName' => 'Montenegro', 'countryCode' => 'ME'],
                ['commonName' => 'Serbia', 'countryCode' => 'RS'],
            ],
        ];

        $holidays = [
            ['date' => '2026-01-01', 'name' => "New Year's Day", 'localName' => 'Nova Godina'],
            ['date' => '2026-03-01', 'name' => 'Independence Day', 'localName' => 'Dan nezavisnosti'],
        ];

        $this->assertSame([
            'name'         => 'Bosnia and Herzegovina',
            'officialName' => 'Bosnia and Herzegovina',
            'code'         => 'WRONG_CODE',
            'region'       => 'Europe',
            'borders'      => ['Croatia', 'Montenegro', 'Serbia'],
            'holidayCount' => 2,
            'holidays'     => [
                ['date' => '2026-01-01', 'name' => "New Year's Day", 'localName' => 'Nova Godina'],
                ['date' => '2026-03-01', 'name' => 'Independence Day', 'localName' => 'Dan nezavisnosti'],
            ],
        ], Country::summarize($info, $holidays));
    }

    public function test_summarize_uses_safe_defaults_for_missing_or_unexpected_fields(): void
    {
        $info = [
            'commonName' => 'Iceland',
            'borders'    => 'unexpected-string',
        ];

        $holidays = [
            'not-an-array',
            ['date' => '', 'name' => 'Missing Date'],
            ['date' => '2026-06-17', 'name' => 'Icelandic National Day'],
        ];

        $this->assertSame([
            'name'         => 'Iceland',
            'officialName' => 'Iceland',
            'code'         => 'N/A',
            'region'       => 'Unknown',
            'borders'      => [],
            'holidayCount' => 1,
            'holidays'     => [
                ['date' => '2026-06-17', 'name' => 'Icelandic National Day', 'localName' => 'Icelandic National Day'],
            ],
        ], Country::summarize($info, $holidays));
    }

    public function test_summarize_rejects_empty_or_error_payload(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Country::summarize(['status' => 404, 'title' => 'Not Found']);
    }

    public function test_find_matches_supports_code_and_name_queries_safely(): void
    {
        $available = [
            ['countryCode' => 'BA', 'name' => 'Bosnia and Herzegovina'],
            ['countryCode' => 'BB', 'name' => 'Barbados'],
            ['countryCode' => 'HR', 'name' => 'Croatia'],
            'malformed-entry',
        ];

        $this->assertSame(
            [['countryCode' => 'BA', 'name' => 'Bosnia and Herzegovina']],
            Country::findMatches($available, 'ba')
        );

        $this->assertSame(
            [['countryCode' => 'HR', 'name' => 'Croatia']],
            Country::findMatches($available, 'cro')
        );

        $this->assertSame([], Country::findMatches($available, '   '));
    }

    public function test_summarize_list_handles_empty_and_multiple_records(): void
    {
        $this->assertSame([], Country::summarizeList([]));

        $list = Country::summarizeList([
            [
                'info' => [
                    'commonName'  => 'Croatia',
                    'countryCode' => 'HR',
                    'region'      => 'Europe',
                ],
                'holidays' => [],
            ],
            [
                'info' => [
                    'commonName'  => 'Slovenia',
                    'countryCode' => 'SI',
                    'region'      => 'Europe',
                ],
                'holidays' => [
                    ['date' => '2026-06-25', 'name' => 'Statehood Day', 'localName' => 'Dan državnosti'],
                ],
            ],
        ]);

        $this->assertCount(2, $list);
        $this->assertSame('Croatia', $list[0]['name']);
        $this->assertSame(1, $list[1]['holidayCount']);
    }
}
