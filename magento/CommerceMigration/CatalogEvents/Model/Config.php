<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under Commerce's paths.
 */
class Config
{
    private const PATH = 'catalog/magento_catalogevent/';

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
     * Whether sale events apply.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'enabled', ScopeInterface::SCOPE_STORE);
    }

    /**
     * Whether the carousel widget prints.
     *
     * @return bool
     */
    public function isListerOutput(): bool
    {
        return $this->scopeConfig->isSetFlag(self::PATH . 'lister_output', ScopeInterface::SCOPE_STORE);
    }

    /**
     * How many events the carousel shows at once.
     *
     * @return int
     */
    public function listerLimit(): int
    {
        return (int) $this->value('lister_widget_limit');
    }

    /**
     * How many the carousel moves per click.
     *
     * @return int
     */
    public function listerScroll(): int
    {
        return (int) $this->value('lister_widget_scroll');
    }

    /**
     * One setting.
     *
     * @param string $field
     * @return string
     */
    private function value(string $field): string
    {
        return (string) $this->scopeConfig->getValue(self::PATH . $field, ScopeInterface::SCOPE_STORE);
    }
}
