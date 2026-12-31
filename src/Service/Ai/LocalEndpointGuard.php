<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Ai;

use CommerceMigration\Exception\BoundaryException;

/**
 * Keeps the pipeline offline: only a loopback address and a locally stored model are accepted.
 */
class LocalEndpointGuard
{
    private const LOOPBACK_HOSTS = ['127.0.0.1', '[::1]', 'localhost'];

    public function assertLocalUrl(string $url): void
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'http') {
            throw new BoundaryException('The model address must be plain http on this machine.');
        }

        if (isset($parts['user'])) {
            throw new BoundaryException('The model address must not carry credentials.');
        }

        if (!in_array($parts['host'] ?? '', self::LOOPBACK_HOSTS, true)) {
            throw new BoundaryException('The model address must be a loopback address.');
        }
    }

    public function assertLocalName(string $model): void
    {
        if (preg_match('/[:-]cloud$/i', $model) === 1) {
            throw new BoundaryException('Cloud models are not allowed: ' . $model);
        }
    }

    /**
     * @param array<string, mixed> $details Reply of Ollama's /api/show.
     */
    public function assertLocalDetails(array $details): void
    {
        if (!empty($details['remote_host'])) {
            throw new BoundaryException('The model runs on a remote server.');
        }

        if (!empty($details['remote_model'])) {
            throw new BoundaryException('The model is served by a remote model.');
        }
    }
}
