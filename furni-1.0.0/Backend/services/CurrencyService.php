<?php

class CurrencyService
{
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../config/config.php';
    }

    public function getExchangeRate($from, $to): array
    {
        // 1. Validate currency codes
        if (!is_string($from) || !is_string($to)) {
            throw new InvalidArgumentException(
                'Invalid currency codes.'
            );
        }

        $from = strtoupper(trim($from));
        $to = strtoupper(trim($to));

        if (!preg_match('/^[A-Z]{3}$/', $from) ||
            !preg_match('/^[A-Z]{3}$/', $to)) {
            throw new InvalidArgumentException(
                'Currency codes must contain three letters.'
            );
        }

        // 2. Read API configuration
        $apiKey = $this->config['exchange_api_key'] ?? '';
        $baseUrl = $this->config['exchange_api_url'];

        if (empty($apiKey)) {
            throw new RuntimeException(
                'Currency service is not configured.'
            );
        }

        $url = rtrim($baseUrl, '/') . '/'
             . rawurlencode($apiKey)
             . '/pair/' . $from . '/' . $to;

        // 3. Configure cURL
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT =>
                $this->config['exchange_connect_timeout'] ?? 3,
            CURLOPT_TIMEOUT =>
                $this->config['exchange_timeout'] ?? 5,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json'
            ]
        ]);

        // 4. Execute external API request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_errno($ch);

        curl_close($ch);

        // 5. Handle connection errors
        if ($response === false || $curlError !== 0) {
            error_log('Currency API connection error: ' . $curlError);

            throw new RuntimeException(
                'Currency service is temporarily unavailable.'
            );
        }

        // 6. Decode and validate JSON
        $data = json_decode($response, true);

        if (is_array($data) &&
            ($data['error-type'] ?? '') === 'unsupported-code') {
            throw new InvalidArgumentException(
                'Unsupported currency code.'
            );
        }

        if ($httpCode !== 200 ||
            !is_array($data) ||
            ($data['result'] ?? '') !== 'success' ||
            !isset($data['conversion_rate']) ||
            !is_numeric($data['conversion_rate'])) {

            error_log('Currency API failed. HTTP status: ' . $httpCode);

            throw new RuntimeException(
                'Currency service is temporarily unavailable.'
            );
        }

        // 7. Return only the required information
        return [
            'from' => $from,
            'to' => $to,
            'rate' => (float) $data['conversion_rate'],
            'last_updated' => $data['time_last_update_utc'] ?? null
        ];
    }
}