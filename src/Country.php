<?php
namespace App;

/**
 * Pure functions: no network, no database – easy to test.
 */
class Country
{
    /**
     * Filter an AvailableCountries list by exact ISO alpha-2 code or case-insensitive name match.
     *
     * @param array<int, mixed> $available
     * @return array<int, array{countryCode: string, name: string}>
     */
    public static function findMatches(array $available, string $query, int $limit = 5): array
    {
        $needle = trim($query);
        if ($needle === '' || $limit <= 0) {
            return [];
        }

        $needleLower = strtolower($needle);
        $normalized = [];
        foreach ($available as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $code = is_string($entry['countryCode'] ?? null) ? strtoupper(trim($entry['countryCode'])) : '';
            $name = is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            if ($code === '' || $name === '') {
                continue;
            }
            $normalized[] = ['countryCode' => $code, 'name' => $name];
        }

        foreach ($normalized as $entry) {
            if (strtolower($entry['countryCode']) === $needleLower || strtolower($entry['name']) === $needleLower) {
                return [$entry];
            }
        }

        $matches = [];
        foreach ($normalized as $entry) {
            if (str_contains(strtolower($entry['name']), $needleLower)) {
                $matches[] = $entry;
                if (count($matches) >= $limit) {
                    break;
                }
            }
        }

        return $matches;
    }

    /**
     * Extract only the fields the page needs from a Nager.Date CountryInfo payload
     * and optional PublicHolidays list.
     *
     * @param array<string, mixed> $info
     * @param array<int, mixed>    $holidays
     * @return array{
     *     name: string,
     *     officialName: string,
     *     code: string,
     *     region: string,
     *     borders: array<int, string>,
     *     holidayCount: int,
     *     holidays: array<int, array{date: string, name: string, localName: string}>
     * }
     */
    public static function summarize(array $info, array $holidays = []): array
    {
        $commonName = $info['commonName'] ?? null;
        if (!is_string($commonName) || trim($commonName) === '') {
            throw new \InvalidArgumentException('The API answer has no country name.');
        }

        $name = trim($commonName);
        $official = is_string($info['officialName'] ?? null) && trim($info['officialName']) !== ''
            ? trim($info['officialName'])
            : $name;

        $code = is_string($info['countryCode'] ?? null) && trim($info['countryCode']) !== ''
            ? strtoupper(trim($info['countryCode']))
            : 'N/A';

        $region = is_string($info['region'] ?? null) && trim($info['region']) !== ''
            ? trim($info['region'])
            : 'Unknown';

        $borders = [];
        if (is_array($info['borders'] ?? null)) {
            foreach ($info['borders'] as $border) {
                if (!is_array($border)) {
                    continue;
                }
                $borderName = is_string($border['commonName'] ?? null) && trim($border['commonName']) !== ''
                    ? trim($border['commonName'])
                    : (is_string($border['countryCode'] ?? null) && trim($border['countryCode']) !== ''
                        ? strtoupper(trim($border['countryCode']))
                        : '');
                if ($borderName !== '' && !in_array($borderName, $borders, true)) {
                    $borders[] = $borderName;
                }
            }
        }

        $validHolidays = [];
        foreach ($holidays as $holiday) {
            if (!is_array($holiday)) {
                continue;
            }
            $date = is_string($holiday['date'] ?? null) ? trim($holiday['date']) : '';
            $holidayName = is_string($holiday['name'] ?? null) ? trim($holiday['name']) : '';
            if ($date === '' || $holidayName === '') {
                continue;
            }
            $localName = is_string($holiday['localName'] ?? null) && trim($holiday['localName']) !== ''
                ? trim($holiday['localName'])
                : $holidayName;
            $validHolidays[] = [
                'date'      => $date,
                'name'      => $holidayName,
                'localName' => $localName,
            ];
        }

        return [
            'name'         => $name,
            'officialName' => $official,
            'code'         => $code,
            'region'       => $region,
            'borders'      => $borders,
            'holidayCount' => count($validHolidays),
            'holidays'     => array_slice($validHolidays, 0, 5),
        ];
    }

    /**
     * Summarize a list of country records (each as ['info' => ..., 'holidays' => ...] or raw info).
     *
     * @param array<int, mixed> $records
     * @return array<int, array{
     *     name: string,
     *     officialName: string,
     *     code: string,
     *     region: string,
     *     borders: array<int, string>,
     *     holidayCount: int,
     *     holidays: array<int, array{date: string, name: string, localName: string}>
     * }>
     */
    public static function summarizeList(array $records): array
    {
        $countries = [];
        foreach ($records as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (isset($item['info']) && is_array($item['info'])) {
                $holidays = is_array($item['holidays'] ?? null) ? $item['holidays'] : [];
                $countries[] = self::summarize($item['info'], $holidays);
            } else {
                $countries[] = self::summarize($item);
            }
        }
        return $countries;
    }
}
