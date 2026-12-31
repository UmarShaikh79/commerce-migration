<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Model;

/**
 * The values that widgets and banners store.
 */
class Config
{
    public const MODE_FIXED = 'fixed';

    public const MODE_CART_RULE = 'salesrule';

    public const MODE_CATALOG_RULE = 'catalogrule';

    public const TYPES = [
        'content' => 'Content Area',
        'footer' => 'Footer',
        'header' => 'Header',
        'leftcol' => 'Left Column',
        'rightcol' => 'Right Column',
    ];

    public const RULE_TABLES = [
        'salesrule' => 'magento_banner_salesrule',
        'catalogrule' => 'magento_banner_catalogrule',
    ];
}
