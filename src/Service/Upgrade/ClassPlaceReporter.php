<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\ClassPlaceResource;
use CommerceMigration\Service\Store\ProjectClassFinder;

/**
 * commerce.dependency.class, outside attributes: widgets, layout updates, entity types and settings that name a
 * class the new project does not have are listed. Nothing is changed: they are content the owner decides about.
 */
class ClassPlaceReporter
{
    private ProjectClassFinder $classFinder;

    public function __construct(ProjectClassFinder $classFinder)
    {
        $this->classFinder = $classFinder;
    }

    /**
     * @param ClassPlaceResource $resource
     * @param string $projectDir
     * @param string $recordFile Gets one line per class and place.
     * @param callable $say
     * @return void
     */
    public function execute(ClassPlaceResource $resource, string $projectDir, string $recordFile, callable $say): void
    {
        $places = $resource->places();
        if ($places === []) {
            return;
        }

        $missing = $this->classFinder->missing($projectDir, array_keys($places));
        $lines = [];
        foreach ($missing as $class) {
            foreach ($places[$class] ?? [] as $place => $rows) {
                $lines[] = implode("\t", [$class, $place, $rows]);
                $say("Names a class this project does not have: $class in $place, $rows rows");
            }
        }

        if ($lines === []) {
            return;
        }

        file_put_contents($recordFile, implode("\n", $lines) . "\n");
        $say('These are left as they are. See ' . basename($recordFile) . '.');
    }
}
