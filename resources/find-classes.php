<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

// Run with the new project's PHP: prints which of the listed classes its autoloader cannot find.
[, $project, $list] = $argv;
$loader = require $project . '/vendor/autoload.php';
$generated = '/(ExtensionInterfaceFactory|ExtensionInterface|ExtensionFactory|Extension|Factory|Proxy|Interceptor)$/';

$exists = static function (string $name) use ($loader, $project): bool {
    if ($loader->findFile($name) !== false) {
        return true;
    }

    if (class_exists($name, false)) {
        return true;
    }

    // A "use" line may import a namespace rather than a class.
    foreach ($loader->getPrefixesPsr4() as $prefix => $folders) {
        if (!str_starts_with($name . '\\', $prefix)) {
            continue;
        }

        $rest = str_replace('\\', '/', substr($name . '\\', strlen($prefix)));
        foreach ($folders as $folder) {
            if (is_dir($folder . '/' . $rest)) {
                return true;
            }
        }
    }

    return is_dir($project . '/app/code/' . str_replace('\\', '/', $name));
};

$missing = [];
foreach ((array) json_decode((string) file_get_contents($list), true) as $name) {
    if ($exists($name)) {
        continue;
    }

    // Factories, proxies and extension classes are generated from the class they are named after.
    $source = (string) preg_replace($generated, '', $name);
    $generatedFrom = $source === $name ? [] : [$source, $source . 'Interface'];
    if (array_filter($generatedFrom, $exists) !== []) {
        continue;
    }

    $missing[] = $name;
}

echo "\n" . json_encode($missing);
