<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model;

/**
 * The type names stored with existing rules, and the class that reads each.
 */
class ConditionTypes
{
    public const PREFIX = 'Magento\\TargetRule\\Model\\';

    public const SOURCE_GROUP = self::PREFIX . 'Rule\\Condition\\Combine';

    public const SOURCE_ATTRIBUTE = self::PREFIX . 'Rule\\Condition\\Product\\Attributes';

    public const TARGET_GROUP = self::PREFIX . 'Actions\\Condition\\Combine';

    public const TARGET_ATTRIBUTE = self::PREFIX . 'Actions\\Condition\\Product\\Attributes';

    public const TARGET_PRICE = self::PREFIX . 'Actions\\Condition\\Product\\Special\\Price';

    public const MAP = [
        self::SOURCE_GROUP => Condition\Combine::class,
        self::SOURCE_ATTRIBUTE => Condition\Attributes::class,
        self::TARGET_GROUP => Action\Combine::class,
        self::TARGET_ATTRIBUTE => Action\Attributes::class,
        self::TARGET_PRICE => Action\Price::class,
    ];
}
