<?php

namespace App\Libraries;

/**
 * HTTP client for communicating with the Main PMS App's Internal SuperAdmin API.
 * Keeps the standalone SuperAdmin deployment 100% decoupled from the Main App database.
 */
class PmsApiClient
{
    private string $baseUrl;
    private string $apiKey;
    private float $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) (env('PMS_INTERNAL_API_URL') ?: 'http://127.0.0.1:8080/internal/super-admin'), '/');
        $this->apiKey  = trim((string) (env('INTERNAL_API_KEY') ?: ''));
        $this->timeout = max(3.0, (float) (env('PMS_INTERNAL_API_TIMEOUT') ?: 15));
    }

    private function defaultHeaders(): array
    {
        $headers = [
            'Accept'             => 'application/json',
            'X-Internal-Api-Key' => $this->apiKey,
        ];

        $uid  = session('sa_user_id');
        $name = session('sa_user_name');
        if ($uid) {
            $headers['X-SuperAdmin-User-Id'] = (string) $uid;
        }
        if ($name) {
            $headers['X-SuperAdmin-User-Name'] = (string) $name;
        }

        return $headers;
    }

    /**
     * Perform GET request and return ['ok' => bool, 'status' => int, 'data' => array, 'message' => ?string].
     */
    public function get(string $path, array $query = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (! empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        return $this->send('GET', $url);
    }

    /**
     * Perform POST JSON request and return ['ok' => bool, 'status' => int, 'data' => array, 'message' => ?string].
     */
    public function post(string $path, array $payload = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        return $this->send('POST', $url, $payload);
    }

    /**
     * Download binary/SQL file from Internal API.
     */
    public function download(string $path, array $query = []): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (! empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        try {
            $client   = \Config\Services::curlrequest([
                'timeout'     => max($this->timeout, 60.0),
                'http_errors' => false,
                'verify'      => ENVIRONMENT === 'production',
            ]);
            $response = $client->request('GET', $url, [
                'headers' => $this->defaultHeaders(),
            ]);

            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return [
                    'ok'           => true,
                    'status'       => $status,
                    'body'         => (string) $response->getBody(),
                    'content_type' => $response->getHeaderLine('Content-Type') ?: 'application/octet-stream',
                ];
            }

            $decoded = json_decode((string) $response->getBody(), true);
            return [
                'ok'      => false,
                'status'  => $status,
                'message' => $decoded['message'] ?? ('Gagal mengunduh file (HTTP ' . $status . ').'),
            ];
        } catch (\Throwable $e) {
            log_message('error', 'PmsApiClient download error: ' . $e->getMessage());
            return [
                'ok'      => false,
                'status'  => 503,
                'message' => 'Tidak dapat terhubung ke Main PMS Internal API: ' . $e->getMessage(),
            ];
        }
    }

    private function send(string $method, string $url, ?array $payload = null): array
    {
        try {
            $client = \Config\Services::curlrequest([
                'timeout'     => $this->timeout,
                'http_errors' => false,
                'verify'      => ENVIRONMENT === 'production',
            ]);

            $options = [
                'headers' => $this->defaultHeaders(),
            ];
            if ($payload !== null) {
                $options['json'] = $payload;
            }

            $response = $client->request($method, $url, $options);
            $status   = $response->getStatusCode();
            $body     = (string) $response->getBody();
            $decoded  = json_decode($body, true);

            if (! is_array($decoded)) {
                return [
                    'ok'      => false,
                    'status'  => $status,
                    'data'    => [],
                    'message' => "Respons tidak valid dari Main PMS Internal API (HTTP {$status}).",
                ];
            }

            $isOk = $status >= 200 && $status < 300 && (($decoded['status'] ?? '') === 'ok');
            return [
                'ok'      => $isOk,
                'status'  => $status,
                'data'    => is_array($decoded['data'] ?? null) ? $decoded['data'] : [],
                'message' => $decoded['message'] ?? ($isOk ? null : "Permintaan gagal (HTTP {$status})."),
            ];
        } catch (\Throwable $e) {
            log_message('error', 'PmsApiClient error [' . $method . ' ' . $url . ']: ' . $e->getMessage());
            return [
                'ok'      => false,
                'status'  => 503,
                'data'    => [],
                'message' => 'Tidak dapat terhubung ke Main PMS Internal API. Pastikan Main App berjalan & PMS_INTERNAL_API_URL benar.',
            ];
        }
    }
}

