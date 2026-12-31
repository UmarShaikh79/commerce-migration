<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The invitation settings, under the paths Commerce uses.
 */
class Config
{
    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $config;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $config
     */
    public function __construct(
        ScopeConfigInterface $config
    ) {
        $this->config = $config;
    }

    private const PREFIX = 'magento_invitation/general/';

    /**
     * Tells whether it is enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->flag('enabled') && $this->flag('enabled_on_front');
    }

    /**
     * Tells whether it is required.
     *
     * @return bool
     */
    public function isRequired(): bool
    {
        return $this->isEnabled() && $this->flag('registration_required_invitation');
    }

    /**
     * Uses inviter group.
     *
     * @return bool
     */
    public function usesInviterGroup(): bool
    {
        return $this->flag('registration_use_inviter_group');
    }

    /**
     * Max per send.
     *
     * @return int
     */
    public function maxPerSend(): int
    {
        $value = $this->config->getValue(self::PREFIX . 'max_invitation_amount_per_send', ScopeInterface::SCOPE_STORE);

        return (int) $value ?: 5;
    }

    /**
     * Flag the config.
     *
     * @param string $name
     * @return bool
     */
    private function flag(string $name): bool
    {
        return $this->config->isSetFlag(self::PREFIX . $name, ScopeInterface::SCOPE_STORE);
    }
}
