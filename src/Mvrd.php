<?php

/*
 * This file is part of the Mvrd PHP library.
 *
 * (c) Prosper Otemuyiwa <prosperotemuyiwa@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Unicodeveloper\Mvrd;

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Unicodeveloper\Mvrd\Exceptions\InvalidPlateNumberException;
use Unicodeveloper\Mvrd\Exceptions\VerificationFailedException;

class Mvrd
{
    /**
     * FRSC NVIS Portal base URL.
     */
    const BASE_URL = 'https://nvis.frsc.gov.ng';

    /**
     * Verify plate number endpoint.
     */
    const VERIFY_ENDPOINT = '/VehicleManagement/VerifyPlateNo';

    /**
     * The plate number to look up.
     */
    protected string $plateNumber;

    /**
     * Guzzle HTTP client.
     */
    protected Client $client;

    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(string $plateNumber)
    {
        $plateNumber = trim($plateNumber);

        if ($plateNumber === '') {
            throw new \InvalidArgumentException('Please provide a valid plate number.');
        }

        $this->plateNumber = $plateNumber;
        $this->client = new Client([
            'base_uri' => self::BASE_URL,
            'timeout' => 15,
            'verify' => true,
        ]);
    }

    /**
     * Fetch vehicle details from FRSC NVIS.
     *
     * @return array{VehicleMake: string, VehicleColor: string}
     *
     * @throws InvalidPlateNumberException
     * @throws VerificationFailedException
     */
    public function getData(): array
    {
        $cookieJar = new CookieJar();

        $csrfToken = $this->fetchCsrfToken($cookieJar);

        $html = $this->submitPlateNumber($csrfToken, $cookieJar);

        return $this->parseResponse($html);
    }

    /**
     * GET the verification form page and extract the CSRF token.
     *
     * @throws VerificationFailedException
     */
    protected function fetchCsrfToken(CookieJar $cookieJar): string
    {
        $response = $this->client->get(self::VERIFY_ENDPOINT, [
            'cookies' => $cookieJar,
        ]);

        $html = (string) $response->getBody();

        if (preg_match('/name="__RequestVerificationToken"\s+type="hidden"\s+value="([^"]+)"/', $html, $matches)) {
            return $matches[1];
        }

        throw VerificationFailedException::create('Could not extract CSRF token from FRSC portal.');
    }

    /**
     * POST the plate number with the CSRF token.
     */
    protected function submitPlateNumber(string $csrfToken, CookieJar $cookieJar): string
    {
        $response = $this->client->post(self::VERIFY_ENDPOINT, [
            'cookies' => $cookieJar,
            'form_params' => [
                'plateNumber' => $this->plateNumber,
                '__RequestVerificationToken' => $csrfToken,
            ],
            'headers' => [
                'Referer' => self::BASE_URL . self::VERIFY_ENDPOINT,
                'Origin' => self::BASE_URL,
            ],
        ]);

        return (string) $response->getBody();
    }

    /**
     * Parse the HTML response and extract vehicle data.
     *
     * @return array{VehicleMake: string, VehicleColor: string}
     *
     * @throws InvalidPlateNumberException
     * @throws VerificationFailedException
     */
    protected function parseResponse(string $html): array
    {
        if (strpos($html, 'Invalid number plate') !== false) {
            throw InvalidPlateNumberException::create($this->plateNumber);
        }

        if (strpos($html, 'Valid and assigned') === false) {
            throw VerificationFailedException::create('Unexpected response from FRSC portal.');
        }

        libxml_use_internal_errors(true);

        $dom = new \DOMDocument();
        $dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $tableRows = $xpath->query('//table[@id="print"]//tr');

        if ($tableRows === false || $tableRows->length === 0) {
            throw VerificationFailedException::create('Could not find vehicle data table in response.');
        }

        $vehicleData = [];

        foreach ($tableRows as $row) {
            $cells = $row->getElementsByTagName('td');

            if ($cells->length >= 2) {
                $key = trim($cells->item(0)->textContent);
                $value = trim($cells->item(1)->textContent);

                if ($key !== '' && $value !== '') {
                    $vehicleData[$key] = $value;
                }
            }
        }

        return $vehicleData;
    }
}
