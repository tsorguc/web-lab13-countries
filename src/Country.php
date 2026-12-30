<?php
namespace App;

/**
 * Pure functions: no network, no database – easy to test.
 */
class Country
{
    /** Format a population number for display (e.g. 3280815 -> "3,280,815"). */
    public static function formatPopulation(int $population): string
    {
        return number_format(max(0, $population));
    }

    /**
     * Extract only the fields the page needs from a single raw REST Countries entry.
     *
     * @param array<string, mixed> $raw
     * @return array<string, int|string>
     */
    public static function summarize(array $raw): array
    {
        $commonName = $raw['name']['common'] ?? null;
        if (!is_string($commonName) || trim($commonName) === '') {
            throw new \InvalidArgumentException('The API answer has no country name.');
        }

        $name = trim($commonName);
        $official = is_string($raw['name']['official'] ?? null) && trim($raw['name']['official']) !== ''
            ? trim($raw['name']['official'])
            : $name;

        $capital = 'N/A';
        if (is_array($raw['capital'] ?? null) && isset($raw['capital'][0]) && is_string($raw['capital'][0]) && trim($raw['capital'][0]) !== '') {
            $capital = trim($raw['capital'][0]);
        }

        $region = is_string($raw['region'] ?? null) && trim($raw['region']) !== ''
            ? trim($raw['region'])
            : 'Unknown';

        $code = is_string($raw['cca2'] ?? null) && trim($raw['cca2']) !== ''
            ? strtoupper(trim($raw['cca2']))
            : 'N/A';

        $population = isset($raw['population']) && is_numeric($raw['population'])
            ? max(0, (int) $raw['population'])
            : 0;

        $flag = '';
        if (is_string($raw['flags']['png'] ?? null) && trim($raw['flags']['png']) !== '') {
            $flag = trim($raw['flags']['png']);
        } elseif (is_string($raw['flags']['svg'] ?? null) && trim($raw['flags']['svg']) !== '') {
            $flag = trim($raw['flags']['svg']);
        }

        $flagAlt = is_string($raw['flags']['alt'] ?? null) && trim($raw['flags']['alt']) !== ''
            ? trim($raw['flags']['alt'])
            : 'Flag of ' . $name;

        return [
            'name'                => $name,
            'officialName'        => $official,
            'code'                => $code,
            'capital'             => $capital,
            'region'              => $region,
            'population'          => $population,
            'populationFormatted' => self::formatPopulation($population),
            'flag'                => $flag,
            'flagAlt'             => $flagAlt,
        ];
    }

    /**
     * Summarize a list of raw REST Countries entries.
     *
     * @param array<int, mixed> $rawList
     * @return array<int, array<string, int|string>>
     */
    public static function summarizeList(array $rawList): array
    {
        $countries = [];
        foreach ($rawList as $item) {
            if (!is_array($item)) {
                continue;
            }
            $countries[] = self::summarize($item);
        }
        return $countries;
    }
}
