<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use CommerceMigration\Command\StartCommand;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\DatabaseConfigLoader;
use Symfony\Component\Console\Command\Command;

/**
 * Wires the guided run.
 */
class GuideFactory
{
    public function createCommand(): Command
    {
        $store = new GuideStore();
        $probe = new Probe(new ReaderFactory(), new DatabaseConfigLoader(new DatabaseConfigMapper()));

        return new StartCommand($store, new StateService(new StageStore(), $store, $probe), new StepRunner(), $probe);
    }
}
