<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Shell;

use CommerceMigration\Command\ShellCommand;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Shell\ServerResource;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Guide\ChecklistView;
use CommerceMigration\Service\Guide\GuideStore;
use CommerceMigration\Service\Guide\Probe;
use CommerceMigration\Service\Guide\StateService;
use CommerceMigration\Service\Guide\StepExecutor;
use CommerceMigration\Service\Guide\StepRunner;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Service\Stage\StageStore;
use Symfony\Component\Console\Command\Command;

/**
 * Wires the conversation window.
 */
class ShellFactory
{
    private const MODEL = 'gpt-oss:20b';

    public function createCommand(ModelClientInterface $model): Command
    {
        $configLoader = new DatabaseConfigLoader(new DatabaseConfigMapper());
        $store = new GuideStore();
        $stageStore = new StageStore();
        $probe = new Probe(new ReaderFactory(), $configLoader);
        $setup = new SetupService(new SystemCheck($configLoader, new ServerResource()), $store);
        $migration = new Migration(
            new StateService($stageStore, $store, $probe),
            new StepExecutor(new StepRunner(), $store, $probe, $stageStore),
            $store,
            new HandoverStore(new HandoverMapper()),
            $setup,
            new ChecklistView()
        );

        return new ShellCommand($setup, $migration, new Understander($model, self::MODEL));
    }
}
