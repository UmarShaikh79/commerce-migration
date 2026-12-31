<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * Tells which hosts in a piece of text are outside this machine.
 */
class OutsideAddress
{
    public const URL = '(?:https?|s?ftps?|wss?|amqps?|tcp|ssl|rediss?)://([^/\\s"\'<>:?\\#]+)';

    /** An address without a scheme, as a script tag may write it. */
    private const RELATIVE = '(?<![:\\w/])//([a-z0-9-]+(?:\\.[a-z0-9-]+)+)';

    public function isLocal(string $host): bool
    {
        $host = strtolower(preg_replace('#:\\d+$#', '', $host) ?? $host);

        return in_array($host, ['localhost', '127.0.0.1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.test');
    }

    /**
     * @param string $text
     * @return string[] Outside hosts named anywhere in the text.
     */
    public function hosts(string $text): array
    {
        preg_match_all('#' . self::URL . '#i', $text, $full);
        preg_match_all('#' . self::RELATIVE . '#i', $text, $relative);
        $hosts = array_map('strtolower', array_merge($full[1], $relative[1]));

        return array_values(array_unique(array_filter($hosts, fn (string $host): bool => !$this->isLocal($host))));
    }
}
