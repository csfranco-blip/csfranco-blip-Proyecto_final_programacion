<?php

namespace App\Support;

class HttpClient
{
    public static function serviceUrl(string $environmentVariable, string $default): string
    {
        $url = getenv($environmentVariable);
        return rtrim(trim($url !== false && $url !== '' ? $url : $default), '/');
    }

    public static function get(string $url, string $token): array
    {
        $handle = curl_init($url);

        if ($handle === false) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => null,
                'error' => 'No se pudo iniciar la petición al microservicio.',
            ];
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Authorization: Bearer ' . $token,
            ],
        ]);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $transportError = $body === false ? curl_error($handle) : null;
        curl_close($handle);

        if ($body === false) {
            return [
                'ok' => false,
                'status' => 0,
                'data' => null,
                'error' => 'No se pudo conectar con el microservicio: ' . $transportError,
            ];
        }

        $decoded = json_decode($body, true);
        $data = is_array($decoded) ? $decoded : null;
        $ok = $status >= 200 && $status < 300;
        $error = is_string($data['error'] ?? null) ? $data['error'] : null;

        if (!$ok && $error === null) {
            $error = 'El microservicio respondió con HTTP ' . $status . '.';
        }

        return [
            'ok' => $ok,
            'status' => $status,
            'data' => $data,
            'error' => $error,
        ];
    }
}
