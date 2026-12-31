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
     * @param string $url
     * @return string What is wrong with the page, or empty.
     */
    public function problem(string $url): string
    {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 300]]);
        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            return 'did not answer';
        }

        $status = $http_response_header[0] ?? '';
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
