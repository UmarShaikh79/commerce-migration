<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * settings.env.target: a test copy's env.php may not point at a server somewhere else.
 */
class EnvironmentAddresses
{
    private const SECTIONS = ['cache', 'session', 'queue', 'db', 'lock', 'remote_storage', 'http_cache_hosts'];
    private const KEYS = ['host', 'server', 'servers', 'endpoint', 'url', 'sentinel_servers', 'redis_host'];

    /**
     * @param array $environment Contents of env.php.
     * @param string[] $allowed Other hosts this machine counts as its own.
     * @return string[] Setting path and host of every address that is not on this machine.
     */
    public function outside(array $environment, array $allowed = [], bool $neighbours = true): array
    {
        $found = [];
        foreach (array_intersect_key($environment, array_flip(self::SECTIONS)) as $section => $values) {
            $address = $section === 'http_cache_hosts';
            $this->walk((array) $values, (string) $section, $address, $allowed, $found, $neighbours);
        }

        return $found;
    }

    private function walk(
        array $values,
        string $path,
        bool $address,
        array $allowed,
        array &$found,
        bool $neighbours
    ): void {
        foreach ($values as $key => $value) {
            $here = $path . '/' . $key;
            $isAddress = $address || in_array($key, self::KEYS, true);
            if (is_array($value)) {
                $this->walk($value, $here, $isAddress, $allowed, $found, $neighbours);
                continue;
            }

            if (!$isAddress || !is_string($value) || in_array($key, ['port', 'http_cache_port'], true)) {
                continue;
            }

            foreach (explode(',', $value) as $one) {
                $host = $this->host(trim($one));
                $near = $neighbours ? $this->isHere($host, $allowed) : $this->isThisMachine($host);
                if ($host !== '' && !$near) {
                    $found[] = $here . ': ' . $host;
                }
            }
        }
    }

    private function host(string $address): string
    {
        // A socket path is on this machine.
        if ($address === '' || str_starts_with($address, '/') || str_starts_with($address, 'unix:')) {
            return '';
        }

        if ($address === '::1' || substr_count($address, ':') > 1 && !str_contains($address, '://')) {
            return trim($address, '[]');
        }

        $url = str_contains($address, '://') ? $address : 'tcp://' . $address;

        return trim((string) parse_url($url, PHP_URL_HOST), '[]');
    }

    private function isThisMachine(string $host): bool
    {
        return $host === 'localhost' || $host === '::1' || str_starts_with($host, '127.');
    }

    private function isHere(string $host, array $allowed): bool
    {
        // A name without a dot is a neighbour, such as a container in the same setup.
        return in_array($host, $allowed, true)
            || $host === '::1'
            || str_starts_with($host, '127.')
            || !str_contains($host, '.') && !str_contains($host, ':')
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.localhost');
    }
}
