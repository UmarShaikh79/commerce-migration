<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Framework\App\CacheInterface;

/**
 * Stops codes being guessed: after too many wrong ones, a visitor waits.
 */
class AttemptLimiter
{
    private const LIMIT = 5;

    private const WAIT_SECONDS = 900;

    private const PREFIX = 'commerce_giftcard_attempts_';

    /** @var \Magento\Framework\App\CacheInterface */
    private CacheInterface $cache;

    /**
     * Constructor.
     *
     * @param CacheInterface $cache
     */
    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    /**
     * Is blocked.
     *
     * @param string[] $visitor Anything that identifies the visitor, such as address and customer.
     * @return bool
     */
    public function isBlocked(array $visitor): bool
    {
        foreach ($this->keys($visitor) as $key) {
            if ((int) $this->cache->load($key) >= self::LIMIT) {
                return true;
            }
        }

        return false;
    }

    /**
     * Record a wrong code.
     *
     * @param string[] $visitor
     * @return void
     */
    public function fail(array $visitor): void
    {
        foreach ($this->keys($visitor) as $key) {
            $this->cache->save((string) ((int) $this->cache->load($key) + 1), $key, [], self::WAIT_SECONDS);
        }
    }

    /**
     * Keys.
     *
     * @param string[] $visitor
     * @return string[]
     */
    private function keys(array $visitor): array
    {
        return array_map(
            static fn (string $part): string => self::PREFIX . hash('sha256', $part),
            array_filter($visitor)
        );
    }
}
