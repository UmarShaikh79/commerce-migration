<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Exception\ConvertException;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\ResourceModel\Convert\PlannedUpdateTables;
use CommerceMigration\ResourceModel\Convert\RowVersions;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\Convert\Step\CleanUp;
use CommerceMigration\Service\Convert\Step\CreateKeys;
use CommerceMigration\Service\Convert\Step\DropOldKeys;
use CommerceMigration\Service\Convert\Step\DropTriggers;
use CommerceMigration\Service\Convert\Step\ExportVersions;
use CommerceMigration\Service\Convert\Step\FillIds;
use CommerceMigration\Service\Convert\Step\KeepPlannedUpdates;
use CommerceMigration\Service\Convert\Step\RemoveVersions;
use CommerceMigration\Service\Convert\Step\ReplaceSequences;
use CommerceMigration\Service\Convert\Step\SaveReferences;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyReportWriter;
use Symfony\Component\Yaml\Yaml;

/**
 * Wires one conversion run together.
 */
class ConvertFactory
{
    /** @var string */
    private string $toolDir;

    /**
     * Takes what the class works with.
     */
    public function __construct(string $toolDir)
    {
        $this->toolDir = $toolDir;
    }

    /**
     * Converts the copy, or lists what would happen.
     */
    public function execute(
        string $copyFile,
        string $openSourceDir,
        string $statusFile,
        bool $approved,
        array $keepNewest,
        string $outputDir,
        callable $say,
        callable $progress,
        string $liveAt = '',
        string $definitions = ''
    ): bool {
        if ($copyFile === '' || $openSourceDir === '') {
            throw new ConvertException('Give --copy a database configuration file and --open-source a project folder.');
        }

        $configLoader = new DatabaseConfigLoader(new DatabaseConfigMapper());
        $config = $configLoader->load($copyFile);
        if ((string) $config->getTablePrefix() !== '') {
            throw new ConvertException('Table prefixes are not supported by the conversion yet.');
        }

        $reader = (new ReaderFactory())->createVerifier($config);
        $mapper = new TableKeyMapper();
        $database = new ConvertDatabase((new ReaderFactory())->createWriter($config), $mapper);
        $schema = (new OpenSourceSchema($mapper))->load($openSourceDir);
        $entities = Yaml::parseFile($this->toolDir . '/config/database/staged_entities.yaml');
        if ($definitions !== '') {
            $entities = (new ProjectDefinitions())->merge($entities, $definitions);
        }

        $workDir = $this->toolDir . '/work/' . $config->getDatabase();
        $conversion = new Conversion($database, $schema, $entities, $workDir . '/convert');
        $conversion->keepNewest = $keepNewest;
        if ($liveAt !== '') {
            $time = strtotime($liveAt . ' UTC');
            if ($time === false) {
                throw new ConvertException('--live-at is not a date and time: ' . $liveAt);
            }

            $conversion->liveAt = $time;
        }

        $statusFile = $statusFile === '' ? $workDir . '/status.yaml' : $statusFile;
        $outputDir = $outputDir === '' ? $workDir . '/convert-' . date('Ymd-His') : $outputDir;

        return $this->createService($mapper)
            ->execute($conversion, $reader, $statusFile, $approved, $outputDir, $say, $progress);
    }

    /**
     * Create service.
     */
    private function createService(TableKeyMapper $mapper): ConvertDatabaseService
    {
        $planner = new Planner();
        $stageStore = new StageStore();
        $steps = [
            new ExportVersions(),
            new KeepPlannedUpdates(new PlannedUpdateReader(new RowVersions()), new PlannedUpdateTables()),
            new DropTriggers(),
            new RemoveVersions(),
            new SaveReferences(),
            new DropOldKeys(),
            new FillIds(),
            new CreateKeys($planner, $mapper),
            new CleanUp(),
            new ReplaceSequences(),
        ];

        return new ConvertDatabaseService(
            $planner,
            new ReferenceRecorder($planner),
            new ConversionCheck(),
            new VerifiedStage(new VerifyReportWriter(), $stageStore),
            $stageStore,
            $steps,
            new HandoverStore(new HandoverMapper())
        );
    }
}
