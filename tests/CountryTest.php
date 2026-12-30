<?php
namespace Tests;

use App\Country;
use PHPUnit\Framework\TestCase;

class CountryTest extends TestCase
{
    public function test_summarize_extracts_fields_from_a_normal_country(): void
    {
        $raw = [
            'name' => [
                'common'   => 'Bosnia and Herzegovina',
                'official' => 'Bosnia and Herzegovina',
            ],
            'cca2'       => 'ba',
            'capital'    => ['Sarajevo'],
            'region'     => 'Europe',
            'population' => 3280815,
            'flags'      => [
                'png' => 'https://flagcdn.com/w320/ba.png',
                'alt' => 'The flag of Bosnia and Herzegovina.',
            ],
        ];

        $this->assertSame([
            'name'                => 'Bosnia and Herzegovina',
            'officialName'        => 'Bosnia and Herzegovina',
            'code'                => 'BA',
            'capital'             => 'Sarajevo',
            'region'              => 'Europe',
            'population'          => 3280815,
            'populationFormatted' => '3,280,815',
            'flag'                => 'https://flagcdn.com/w320/ba.png',
            'flagAlt'             => 'The flag of Bosnia and Herzegovina.',
        ], Country::summarize($raw));
    }

    public function test_summarize_uses_safe_defaults_when_optional_fields_are_missing(): void
    {
        $raw = [
            'name' => ['common' => 'Antarctica'],
        ];

        $this->assertSame([
            'name'                => 'Antarctica',
            'officialName'        => 'Antarctica',
            'code'                => 'N/A',
            'capital'             => 'N/A',
            'region'              => 'Unknown',
            'population'          => 0,
            'populationFormatted' => '0',
            'flag'                => '',
            'flagAlt'             => 'Flag of Antarctica',
        ], Country::summarize($raw));
    }

    public function test_summarize_rejects_an_empty_or_nameless_country_payload(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Country::summarize([]);
    }

    public function test_summarize_list_handles_empty_list_and_multiple_countries(): void
    {
        $this->assertSame([], Country::summarizeList([]));

        $list = Country::summarizeList([
            [
                'name'       => ['common' => 'Croatia'],
                'cca2'       => 'HR',
                'capital'    => ['Zagreb'],
                'region'     => 'Europe',
                'population' => 3871833,
            ],
            [
                'name'       => ['common' => 'Slovenia'],
                'cca2'       => 'SI',
                'capital'    => ['Ljubljana'],
                'region'     => 'Europe',
                'population' => 2108732,
            ],
        ]);

        $this->assertCount(2, $list);
        $this->assertSame('Croatia', $list[0]['name']);
        $this->assertSame('Ljubljana', $list[1]['capital']);
    }
}
