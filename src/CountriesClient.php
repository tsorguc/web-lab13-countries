<?php
namespace App;

/**
 * The only class that talks to the outside world. Nager.Date needs no API key.
 * An API that needs a key: read it with getenv('API_KEY') – never write it into the code.
 */
class CountriesClient
{
    private const BASE_URL = 'https://date.nager.at/api/v3/';

    /**
     * Fetch a JSON endpoint from Nager.Date, following redirects and checking HTTP status.
     * Returns null when the upstream API responds with 404 Not Found.
     *
     * @return array<int|string, mixed>|null
     */
    private function getJson(string $path): ?array
    {
        $url = self::BASE_URL . ltrim($path, '/');
        $context = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => 8,
                'ignore_errors'   => true,
                'follow_location' => 1,
                'max_redirects'   => 5,
                'header'          => "Accept: application/json\r\nUser-Agent: web-lab13-countries/1.0\r\n",
            ],
        ]);

        $http_response_header = [];
        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new \RuntimeException('The countries API cannot be reached.');
        }

        $status = self::extractHttpStatus($http_response_header);
        if ($status === 404) {
            return null;
        }
        if ($status === 204) {
            return [];
        }
        if ($status !== 200) {
            throw new \RuntimeException("The countries API returned HTTP {$status}.");
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('The countries API sent malformed JSON.');
        }

        return $data;
    }

    /**
     * Extract the final HTTP status code from PHP's $http_response_header array.
     *
     * @param array<int, string> $headers
     */
    private static function extractHttpStatus(array $headers): int
    {
        $status = 0;
        foreach ($headers as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $line, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }
        return $status;
    }

    /**
     * Fetch the list of countries supported by Nager.Date.
     *
     * @return array<int, array<string, mixed>>
     */
    public function availableCountries(): array
    {
        $data = $this->getJson('AvailableCountries');
        if (!is_array($data) || !array_is_list($data)) {
            throw new \RuntimeException('The countries API sent an unexpected country list.');
        }
        return $data;
    }

    /**
     * Fetch country metadata by ISO 3166-1 alpha-2 code (e.g. "BA").
     *
     * @return array<string, mixed>|null
     */
    public function countryInfo(string $countryCode): ?array
    {
        $code = strtoupper(trim($countryCode));
        if ($code === '') {
            return null;
        }

        $data = $this->getJson('CountryInfo/' . rawurlencode($code));
        if ($data === null) {
            return null;
        }
        if (array_is_list($data)) {
            throw new \RuntimeException('The countries API sent an unexpected country payload.');
        }
        return $data;
    }

    /**
     * Fetch public holidays for a given year and country code.
     *
     * @return array<int, array<string, mixed>>
     */
    public function publicHolidays(int $year, string $countryCode): array
    {
        $code = strtoupper(trim($countryCode));
        if ($code === '') {
            return [];
        }

        $data = $this->getJson("PublicHolidays/{$year}/" . rawurlencode($code));
        if (!is_array($data) || !array_is_list($data)) {
            return [];
        }
        return $data;
    }

    /**
     * Search countries by name or ISO alpha-2 code and enrich matches with info and holidays.
     *
     * @return array<int, array{info: array<string, mixed>, holidays: array<int, array<string, mixed>>}>
     */
    public function search(string $query, ?int $year = null): array
    {
        $targetYear = $year ?? (int) date('Y');
        $available = $this->availableCountries();
        $matches = Country::findMatches($available, $query, 5);

        $results = [];
        foreach ($matches as $match) {
            $info = $this->countryInfo($match['countryCode']);
            if ($info === null) {
                continue;
            }
            $holidays = $this->publicHolidays($targetYear, $match['countryCode']);
            $results[] = [
                'info'     => $info,
                'holidays' => $holidays,
            ];
        }

        return $results;
    }
}
