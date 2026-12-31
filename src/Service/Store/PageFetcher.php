<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Exception\VerifyException;

/**
 * Opens pages of a store on this machine or a test host, never a live one.
 */
class PageFetcher
{
    private const BROKEN = ['Error filtering template', 'Exception #0', 'There has been an error processing'];

    private const MAX_REDIRECTS = 5;

    /**
     * @param string $url
     * @return void
     * @throws VerifyException
     */
    public function assertLocal(string $url): void
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
            return;
        }

        if (str_ends_with($host, '.test') || str_ends_with($host, '.localhost') || str_ends_with($host, '.loc')) {
            return;
        }

        throw new VerifyException('Pages are only opened on a local address, not ' . $host);
    }

    /**
     * Redirects are followed here, one at a time, so that each target is checked before it is opened.
     *
     * @param string $url
     * @return string What is wrong with the page, or empty.
     */
    public function problem(string $url): string
    {
        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $options = ['ignore_errors' => true, 'timeout' => 300, 'follow_location' => 0];
            $body = @file_get_contents($url, false, stream_context_create(['http' => $options]));
            if ($body === false) {
                return 'did not answer';
            }

            $headers = $http_response_header ?? [];
            $target = $this->redirectTarget($headers);
            if ($target === '') {
                return $this->pageProblem((string) ($headers[0] ?? ''), $body);
            }

            $url = $this->absolute($url, $target);
            try {
                $this->assertLocal($url);
            } catch (VerifyException $exception) {
                return 'redirects away from this machine, to ' . $url;
            }
        }

        return 'redirects more than ' . self::MAX_REDIRECTS . ' times';
    }

    /**
     * @param string[] $headers
     * @return string Where the answer sends the reader, or empty.
     */
    private function redirectTarget(array $headers): string
    {
        if (preg_match('#^\S+\s+30[12378]\b#', (string) ($headers[0] ?? '')) !== 1) {
            return '';
        }

        foreach ($headers as $header) {
            if (stripos($header, 'Location:') === 0) {
                return trim(substr($header, strlen('Location:')));
            }
        }

        return '';
    }

    private function absolute(string $from, string $target): string
    {
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $target) === 1) {
            return $target;
        }

        $parts = (array) parse_url($from);
        $scheme = $parts['scheme'] ?? 'http';
        if (str_starts_with($target, '//')) {
            return $scheme . ':' . $target;
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $origin = $scheme . '://' . ($parts['host'] ?? '') . $port;
        if (str_starts_with($target, '/')) {
            return $origin . $target;
        }

        $folder = preg_replace('#[^/]*$#', '', $parts['path'] ?? '/');

        return $origin . $folder . $target;
    }

    private function pageProblem(string $status, string $body): string
    {
        if (!str_contains($status, ' 200')) {
            return 'answered ' . $status;
        }

        foreach (self::BROKEN as $text) {
            if (str_contains($body, $text)) {
                return 'shows "' . $text . '"';
            }
        }

        return '';
    }
}
