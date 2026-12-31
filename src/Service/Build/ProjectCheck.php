<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Exception\BuildException;
use CommerceMigration\Service\OutputGuard;

/**
 * Refuses to start unless the old project is only read and the new one is a separate Open Source project.
 */
class ProjectCheck
{
    /** @var \CommerceMigration\Service\OutputGuard */
    private OutputGuard $outputGuard;

    public function __construct(OutputGuard $outputGuard)
    {
        $this->outputGuard = $outputGuard;
    }

    /**
     * @param string $old
     * @param string $new
     * @param string $report Folder for the report.
     * @return void
     * @throws BuildException
     */
    public function execute(string $old, string $new, string $report): void
    {
        if (!is_dir($old . '/app/code')) {
            throw new BuildException('The old project has no app/code folder.');
        }

        if (!is_file($new . '/bin/magento')) {
            throw new BuildException('The new project has no bin/magento. Create a plain Open Source project first.');
        }

        if (!is_file($new . '/app/etc/env.php')) {
            throw new BuildException('The new project is not installed: it has no app/etc/env.php.');
        }

        if (!is_dir($new . '/vendor/magento')) {
            throw new BuildException('The new project has no vendor folder. Run composer install in it first.');
        }

        if (is_dir($new . '/vendor/magento/module-staging')) {
            throw new BuildException('The new project is Adobe Commerce. It has to be Magento Open Source.');
        }

        $this->assertApart($old, $new);
        $this->assertApart($new, $old);
        $this->assertApart($old, $report);
    }

    private function assertApart(string $project, string $folder): void
    {
        try {
            $this->outputGuard->assertOutsideProject($project, $folder);
        } catch (AssessException $exception) {
            throw new BuildException('The old project, the new one and the report must be apart: ' . $folder);
        }
    }
}
