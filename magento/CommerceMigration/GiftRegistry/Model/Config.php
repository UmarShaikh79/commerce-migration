<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under Commerce's paths.
 */
class Config
{
    private const PATH = 'magento_giftregistry/';

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether customers have registries.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'general/enabled', ScopeInterface::SCOPE_STORE);
    }

    /**
     * How many people a registry may name.
     *
     * @return int
     */
    public function maxRegistrants(): int
    {
        return (int) $this->value('general/max_registrant') ?: 1;
    }

    /**
     * How many invitations go out at once.
     *
     * @return int
     */
    public function sendLimit(): int
    {
        return (int) $this->value('sharing_email/send_limit') ?: 1;
    }

    /**
     * Email template of a kind: "owner_email", "sharing_email" or "update_email".
     *
     * @param string $kind
     * @return string
     */
    public function template(string $kind): string
    {
        return $this->value($kind . '/template');
    }

    /**
     * Sender of a kind of email.
     *
     * @param string $kind
     * @return string
     */
    public function identity(string $kind): string
    {
        return $this->value($kind . '/identity') ?: 'general';
    }

    /**
     * One setting.
     *
     * @param string $path
     * @return string
     */
    private function value(string $path): string
    {
        return (string) $this->scopeConfig->getValue(self::PATH . $path, ScopeInterface::SCOPE_STORE);
    }
}
