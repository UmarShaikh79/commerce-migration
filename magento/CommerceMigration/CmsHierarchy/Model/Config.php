<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of the page tree, at the paths Commerce stored them.
 */
class Config
{
    public const SCOPE_DEFAULT = 'default';

    public const SCOPE_WEBSITE = 'website';

    public const SCOPE_STORE = 'store';

    public const MENU_LAYOUTS = [
        'content' => ['label' => 'Content', 'handle' => 'magento_versionscms_hierarchy_menu_content', 'pages' => []],
        'left_column' => [
            'label' => 'Left Column',
            'handle' => 'magento_versionscms_hierarchy_menu_left_column',
            'pages' => ['2columns-left', '3columns'],
        ],
        'right_column' => [
            'label' => 'Right Column',
            'handle' => 'magento_versionscms_hierarchy_menu_right_column',
            'pages' => ['2columns-right', '3columns'],
        ],
    ];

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
     * Whether the page tree is switched on.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag('cms/hierarchy/enabled', ScopeInterface::SCOPE_STORE);
    }

    /**
     * Whether chapter, section, next, previous and first links are written into pages.
     *
     * @return bool
     */
    public function isMetadataEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag('cms/hierarchy/metadata_enabled', ScopeInterface::SCOPE_STORE);
    }

    /**
     * The menu layout used when a tree names none.
     *
     * @return string
     */
    public function getDefaultMenuLayout(): string
    {
        return (string) $this->scopeConfig->getValue('cms/hierarchy/menu_layout', ScopeInterface::SCOPE_STORE);
    }
}
