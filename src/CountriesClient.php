<?php
namespace App;

/**
 * The only class that talks to the outside world. REST Countries needs no API key.
 * An API that needs a key: read it with getenv('API_KEY') – never write it into the code.
 */
class CountriesClient
{
    private const URL = 'https://restcountries.com/v3.1/name/';

    /**
     * Fetch raw country records matching a name from REST Countries v3.1.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $name): array
    {
        $url = self::URL . rawurlencode(trim($name));
        $context = stream_context_create([
            'http' => [
                'timeout' => 8,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nUser-Agent: web-lab13-countries/1.0\r\n",
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new \RuntimeException('The countries API cannot be reached.');
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('The countries API sent no JSON.');
        }

        if (isset($data['status']) && (int) $data['status'] === 404) {
            return [];
        }

        if (isset($data['status']) && (int) $data['status'] >= 400) {
            throw new \RuntimeException('The countries API returned an error.');
        }

        if (!array_is_list($data)) {
            throw new \RuntimeException('The countries API sent an unexpected response.');
        }

        return $data;
    }
}
