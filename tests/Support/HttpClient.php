<?php

namespace Tests\Support;

final class HttpResponse
{
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
        public readonly string $contentType,
    ) {
    }

    public function header(string $name): ?string
    {
        return $this->headers[\strtolower($name)] ?? null;
    }
}

final class HttpClient
{
    public static function request(string $url, string $method = 'GET'): ?HttpResponse
    {
        $ch = \curl_init($url);
        if (false === $ch) {
            return null;
        }

        \curl_setopt_array($ch, [
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HEADER => true,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_CONNECTTIMEOUT => 2,
            \CURLOPT_TIMEOUT => 10,
            \CURLOPT_CUSTOMREQUEST => $method,
            \CURLOPT_NOBODY => 'HEAD' === $method,
        ]);

        return self::execute($ch);
    }

    public static function postMultipart(string $url, array $fields): ?HttpResponse
    {
        $ch = \curl_init($url);
        if (false === $ch) {
            return null;
        }

        \curl_setopt_array($ch, [
            \CURLOPT_RETURNTRANSFER => true,
            \CURLOPT_HEADER => true,
            \CURLOPT_FOLLOWLOCATION => false,
            \CURLOPT_CONNECTTIMEOUT => 2,
            \CURLOPT_TIMEOUT => 10,
            \CURLOPT_POST => true,
            \CURLOPT_POSTFIELDS => $fields,
        ]);

        return self::execute($ch);
    }

    private static function execute(\CurlHandle $ch): ?HttpResponse
    {
        $response = \curl_exec($ch);
        if (false === $response) {
            return null;
        }

        $status = (int) \curl_getinfo($ch, \CURLINFO_RESPONSE_CODE);
        $headerSize = (int) \curl_getinfo($ch, \CURLINFO_HEADER_SIZE);
        $contentType = (string) \curl_getinfo($ch, \CURLINFO_CONTENT_TYPE);

        $rawHeaders = \substr($response, 0, $headerSize);
        $body = \substr($response, $headerSize);
        $headers = [];
        foreach (\preg_split('/\r?\n/', $rawHeaders) as $line) {
            if (\str_contains($line, ':')) {
                [$key, $value] = \explode(':', $line, 2);
                $headers[\strtolower(\trim($key))] = \trim($value);
            }
        }

        return new HttpResponse($status, $headers, $body, $contentType);
    }

    public static function isAvailable(string $baseUrl): bool
    {
        return null !== self::request($baseUrl.'/');
    }
}
