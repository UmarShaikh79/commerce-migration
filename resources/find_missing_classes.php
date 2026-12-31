<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

use Magento\Framework\App\Bootstrap;
use Magento\Framework\ObjectManager\ConfigInterface;

// Run with the project's PHP. Reads class names, prints those the project cannot create.
require $argv[1] . '/app/bootstrap.php';

$config = Bootstrap::create(BP, $_SERVER)->getObjectManager()->get(ConfigInterface::class);
foreach (array_filter(explode("\n", (string) stream_get_contents(STDIN))) as $name) {
    try {
        $type = $config->getInstanceType($config->getPreference(ltrim($name, '\\')));
        $found = class_exists($type) || interface_exists($type);
    } catch (\Error $error) {
        // A class whose parent is missing cannot be loaded either.
        $found = false;
    }

    if (!$found) {
        echo $name, "\n";
    }
}
