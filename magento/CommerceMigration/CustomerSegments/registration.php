<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(ComponentRegistrar::MODULE, 'CommerceMigration_CustomerSegments', __DIR__);

// Stored condition types carry the names of the module this one replaces; they are usable unless it is installed.
spl_autoload_register(static function (string $type): void {
    $types = \CommerceMigration\CustomerSegments\Model\ConditionTypes::class;
    if (!str_starts_with($type, 'Magento\\CustomerSegment\\')) {
        return;
    }

    if (!isset($types::MAP[$type])) {
        return;
    }

    class_alias($types::MAP[$type], $type);
});
