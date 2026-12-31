<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Handover\Note;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Service\Upgrade\Module\HandoverInterface;
use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\Mapper\Safety\SettingEntryMapper;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\ResourceModel\Copy\MysqlCopyTarget;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Safety\SafetyResource;
use CommerceMigration\ResourceModel\Upgrade\AclResource;
use CommerceMigration\ResourceModel\Upgrade\ClassPlaceResource;
use CommerceMigration\ResourceModel\Upgrade\ClassReferenceResource;
use CommerceMigration\ResourceModel\Upgrade\TriggerResource;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\Convert\OpenSourceSchema;
use CommerceMigration\Service\Copy\DumpTransfer;
use CommerceMigration\Service\Database\DiskSpace;
use CommerceMigration\Service\Safety\EnvironmentAddresses;
use CommerceMigration\Service\Safety\NetworkBlock;
use CommerceMigration\Service\Safety\SafetyService;
use CommerceMigration\Service\Stage\BaselineRecheck;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use CommerceMigration\Service\Upgrade\Module\CompatibilityModuleInterface;
use CommerceMigration\Service\Upgrade\Module\ProjectSettingsInterface;
use CommerceMigration\Service\Upgrade\Module\WebsiteSettingsInterface;
use CommerceMigration\Service\Verify\DataCheck;
use CommerceMigration\Service\Verify\VerifiedStage;

/**
 * The upgrade stage: duplicate the converted copy, then let Magento Open Source upgrade the duplicate.
 */
class UpgradeDatabaseService
{
    private ReaderFactory $readerFactory;

    private MysqlCopyTarget $copyTarget;

    private DumpTransfer $transfer;

    private DataCheck $dataCheck;

    private MagentoProject $project;

    private DryRunReader $dryRunReader;

    private UpgradeCheck $upgradeCheck;

    private VerifiedStage $verifiedStage;

    private StageStore $stageStore;

    private KeyPreparer $keyPreparer;

    private OpenSourceSchema $schema;

    private SettingPreparer $settingPreparer;

    private AclRemapper $aclRemapper;

    private SafetyService $safety;

    private AttributeClassCleaner $classCleaner;

    private ClassPlaceReporter $placeReporter;

    private HandoverStore $handover;

    private string $modulesDir;

    /** @var \CommerceMigration\Service\Upgrade\Module\CompatibilityModuleInterface[] */
    private array $modules;

    public function __construct(
        ReaderFactory $readerFactory,
        MysqlCopyTarget $copyTarget,
        DumpTransfer $transfer,
        DataCheck $dataCheck,
        MagentoProject $project,
        DryRunReader $dryRunReader,
        UpgradeCheck $upgradeCheck,
        VerifiedStage $verifiedStage,
        StageStore $stageStore,
        KeyPreparer $keyPreparer,
        OpenSourceSchema $schema,
        SettingPreparer $settingPreparer,
        AclRemapper $aclRemapper,
        string $modulesDir,
        array $modules,
        SafetyService $safety,
        AttributeClassCleaner $classCleaner,
        ClassPlaceReporter $placeReporter,
        HandoverStore $handover
    ) {
        $this->readerFactory = $readerFactory;
        $this->copyTarget = $copyTarget;
        $this->transfer = $transfer;
        $this->dataCheck = $dataCheck;
        $this->project = $project;
        $this->dryRunReader = $dryRunReader;
        $this->upgradeCheck = $upgradeCheck;
        $this->verifiedStage = $verifiedStage;
        $this->stageStore = $stageStore;
        $this->keyPreparer = $keyPreparer;
        $this->schema = $schema;
        $this->settingPreparer = $settingPreparer;
        $this->aclRemapper = $aclRemapper;
        $this->modulesDir = $modulesDir;
        $this->modules = $modules;
        $this->safety = $safety;
        $this->classCleaner = $classCleaner;
        $this->placeReporter = $placeReporter;
        $this->handover = $handover;
    }

    /**
     * @param DatabaseConfig $from The converted copy. Only read.
     * @param DatabaseConfig $to The database Magento upgrades.
     * @param string $projectDir
     * @param string $toolPath Folder of mysqldump and mysql.
     * @param bool $approved Whether the owner agreed to what the dry run would drop.
     * @param string $statusFile
     * @param string $outputDir
     * @param callable $say
     * @param string $baseUrl Address the test copy answers on.
     * @param bool $forCutover Whether this copy goes live, and so keeps the real settings.
     * @param bool $classesApproved Whether classes of other vendors may be cleared from attributes.
     * @return bool True when the database is upgraded and verified.
     * @throws UpgradeException
     */
    public function execute(
        DatabaseConfig $from,
        DatabaseConfig $to,
        string $projectDir,
        string $toolPath,
        bool $approved,
        string $statusFile,
        string $outputDir,
        callable $say,
        string $baseUrl,
        bool $forCutover,
        bool $classesApproved
    ): bool {
        $source = $this->readerFactory->createVerifier($from);
        $this->stageStore->assertMayStart($statusFile, 'upgrade', $source->identity());
        $this->project->open($projectDir, $to);
        if (!$forCutover) {
            $this->project->cutOff(new NetworkBlock(new EnvironmentAddresses()), $say);
        }

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0700, true);
        }

        $convert = $this->stageStore->read($statusFile)['convert'] ?? [];
        $converted = (string) ($convert['at'] ?? '');
        $say('Checking the converted copy has not changed since it was verified.');
        (new BaselineRecheck())->execute($source, (string) ($convert['report'] ?? ''));
        $space = (new DiskSpace())->problem(new ConvertDatabase(
            $this->readerFactory->createWriter($from),
            new TableKeyMapper()
        ));
        if ($space !== '') {
            throw new UpgradeException($space);
        }

        $target = $this->duplicate($source, $from, $to, $toolPath, $outputDir, $converted, $say);
        // Before the first bin/magento run, so nothing of the copy can act with the live settings.
        $this->makeSafe($to, $projectDir, $baseUrl, $forCutover, $outputDir, $say);
        $log = $outputDir . '/magento.log';
        $needed = $this->neededModules($to, $say);
        $this->recordQuestions($needed, $to, $projectDir, $statusFile);
        $this->assertDecided($needed, $to, $projectDir, $say);
        $modules = array_map(static fn (CompatibilityModuleInterface $module): string => $module->path(), $needed);
        $this->project->addModules($this->modulesDir, $modules, $log);
        $references = new ClassReferenceResource(
            new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper())
        );
        $record = $outputDir . '/cleared-classes.tsv';
        if (!$this->classCleaner->execute($references, $projectDir, $classesApproved, $record, $say)) {
            $say('Nothing was upgraded.');

            return false;
        }

        $places = new ClassPlaceResource(
            new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper())
        );
        $this->placeReporter->execute($places, $projectDir, $outputDir . '/missing-classes.tsv', $say);
        $say('Asking Magento what the upgrade would do.');
        $dryRun = $this->withPausedViews(
            new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper()),
            $projectDir,
            fn (): string => $this->project->dryRun($log)
        );
        $drops = $this->dryRunReader->execute($dryRun);
        foreach ($drops as $drop) {
            $say('The upgrade would drop ' . $drop);
        }

        $listed = (new WhitelistCheck())->execute($projectDir, function (string $table, string $column) use ($to): bool {
            $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());

            return $database->hasTable($table) && ($column === '' || isset($database->columns($table)[$column]));
        });
        foreach ($listed as $item) {
            $say('A whitelist of the project lists what no module declares: ' . $item);
        }

        if (($drops !== [] || $listed !== []) && !$approved) {
            $say('Nothing was upgraded. Run again with --approve-drops to accept these.');

            return false;
        }

        $work = function () use ($source, $target, $from, $to, $projectDir, $needed, $modules, $drops, $log, $say): array {
            $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());
            $keys = $this->schema->without($this->schema->load($projectDir), $this->modulesDir, $modules);
            $this->keyPreparer->execute($database, $keys, $say);
            // setup:upgrade also works through modules of the tool that the project already held.
            $installed = array_values(array_unique(array_merge($modules, $this->installedModules($projectDir))));
            $declared = $this->schema->loadModules($this->modulesDir, $installed);
            $this->keyPreparer->dropTextKeys($database, $declared, $say);
            $this->settingPreparer->execute($database, $say);
            $this->withPausedViews($database, $projectDir, fn () => $this->timed('setup:upgrade', $log, $say));
            $this->saveSettings($needed, $database, $projectDir);
            $this->aclRemapper->execute(
                new AclResource($database),
                $this->installedModules($projectDir),
                $outputDir . '/acl-unmapped.txt',
                $say
            );
            $this->timed('cache:flush', $log, $say);
            // Before the reindex: changing an indexer's mode marks it invalid again.
            $say('Restoring the triggers of scheduled indexers.');
            $triggers = (new TriggerRestorer())->execute(
                new TriggerResource($database),
                fn (array $arguments) => $this->project->run($arguments, $log),
                (new ViewSubscriptions())->tableless($projectDir)
            );
            $this->timed('indexer:reindex', $log, $say);

            $results = $this->upgradeCheck->execute($source, $target, $drops);
            $results[] = (new SettingsKept())->execute(
                new ConvertDatabase($this->readerFactory->createWriter($from), new TableKeyMapper()),
                $database
            );
            $results[] = $triggers;
            foreach ($results as $result) {
                $say(sprintf('%-16s %s', $result->getName(), $result->getFailures() === [] ? 'passed' : 'FAILED'));
            }

            return $results;
        };

        // The record names the converted copy, which is what the gate before this stage checked.
        return $this->verifiedStage->execute('upgrade', $source->identity(), $statusFile, $outputDir, $work);
    }

    /**
     * @throws UpgradeException
     */
    private function makeSafe(
        DatabaseConfig $to,
        string $projectDir,
        string $baseUrl,
        bool $forCutover,
        string $outputDir,
        callable $say
    ): void {
        $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());
        $resource = new SafetyResource($database, new SettingEntryMapper());
        if ($forCutover) {
            $this->safety->assertNeverSecured($resource, $projectDir);
            $this->safety->assertKeyOpensSecrets($resource, $projectDir, $say);
            $say('For cutover: the store settings stay as they are.');

            return;
        }

        $this->safety->secure($resource, $projectDir, $baseUrl, $outputDir, $say);
    }

    /**
     * @return CompatibilityModuleInterface[] The modules this database calls for.
     */
    private function neededModules(DatabaseConfig $to, callable $say): array
    {
        $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());
        $needed = [];
        foreach ($this->modules as $module) {
            $reason = $module->reason($database);
            if ($reason === '') {
                continue;
            }

            $say('Adding the module ' . $module->path() . ' for ' . $reason);
            $needed[] = $module;
        }

        return $needed;
    }

    /**
     * A module that would leave data unusable stops the upgrade until the project has decided.
     *
     * @param CompatibilityModuleInterface[] $modules
     * @throws UpgradeException
     */
    private function assertDecided(array $modules, DatabaseConfig $to, string $projectDir, callable $say): void
    {
        $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());
        $problems = [];
        foreach ($modules as $module) {
            if (!$module instanceof ProjectSettingsInterface) {
                continue;
            }

            foreach ($module->notes($database, $this->modulesDir) as $note) {
                $say($note);
            }

            array_push($problems, ...$module->problems($database, $projectDir));
        }

        if ($problems !== []) {
            array_unshift($problems, 'The project has to decide these in ' . CompanySettingsLoader::FILE . ':');

            throw new UpgradeException(implode("\n", $problems));
        }
    }

    private function recordQuestions(array $modules, DatabaseConfig $to, string $projectDir, string $statusFile): void
    {
        $database = new ConvertDatabase($this->readerFactory->createWriter($to), new TableKeyMapper());
        $questions = [];
        $notes = [];
        foreach ($modules as $module) {
            if ($module instanceof HandoverInterface) {
                array_push($questions, ...$module->questions($database, $projectDir));
            }

            if (!$module instanceof ProjectSettingsInterface) {
                continue;
            }

            foreach ($module->notes($database, $this->modulesDir) as $found) {
                $notes[] = (new Note())->setStep('upgrade')->setFound($found);
            }
        }

        $this->handover->replaceStep($statusFile, 'upgrade', $questions, $notes);
    }

    private function installedModules(string $projectDir): array
    {
        return array_values(array_filter(
            array_map(static fn (CompatibilityModuleInterface $module): string => $module->path(), $this->modules),
            static fn (string $path): bool => is_dir($projectDir . '/app/code/' . $path)
        ));
    }

    /**
     * @param CompatibilityModuleInterface[] $modules
     */
    private function saveSettings(array $modules, ConvertDatabase $database, string $projectDir): void
    {
        foreach ($modules as $module) {
            if (!$module instanceof ProjectSettingsInterface) {
                continue;
            }

            foreach ($module->settings($projectDir) as $path => $value) {
                $database->saveSetting($path, $value);
                $database->removeWebsiteSettings($path);
            }

            $this->saveWebsiteSettings($module, $database, $projectDir);
        }
    }

    private function saveWebsiteSettings(object $module, ConvertDatabase $database, string $projectDir): void
    {
        if (!$module instanceof WebsiteSettingsInterface) {
            return;
        }

        $ids = $database->websiteIds();
        foreach ($module->websiteSettings($projectDir) as $code => $settings) {
            foreach ($settings as $path => $value) {
                $database->saveSetting($path, $value, $ids[$code]);
            }
        }
    }

    /**
     * Copy once and check it. A duplicate of the same conversion is used again, so a failed upgrade can resume.
     */
    private function duplicate(
        VerifyReaderInterface $source,
        DatabaseConfig $from,
        DatabaseConfig $to,
        string $toolPath,
        string $outputDir,
        string $converted,
        callable $say
    ): VerifyReaderInterface {
        $marker = dirname($outputDir) . '/duplicated-' . $to->getDatabase();
        if (is_file($marker) && trim((string) file_get_contents($marker)) === $converted) {
            return $this->readerFactory->createVerifier($to);
        }

        $say('Duplicating the converted copy.');
        [$charset, $collation] = explode(' | ', $source->structure('database')[0]);
        $this->copyTarget->create($to, $charset, $collation);
        $this->transfer->execute($from, $to, [], $toolPath, true);
        $target = $this->readerFactory->createVerifier($to);
        $failures = $this->dataCheck->execute($source, $target, [])->getFailures();
        if ($failures !== []) {
            throw new UpgradeException('The duplicate differs from the converted copy: ' . $failures[0]);
        }

        file_put_contents($marker, $converted . "\n");

        return $target;
    }

    /**
     * Runs one setup:upgrade, real or dry, with the indexers paused that watch a table still to be created.
     */
    private function withPausedViews(ConvertDatabase $database, string $projectDir, callable $work): mixed
    {
        $subscriptions = (new ViewSubscriptions())->tables($projectDir);

        return (new ViewPauser())->during(new TriggerResource($database), $subscriptions, $work);
    }

    /**
     * Runs one command of the project and says how long it took; the sum is the downtime to plan for.
     */
    private function timed(string $command, string $log, callable $say): void
    {
        $say('Running ' . $command);
        $started = time();
        $this->project->run([$command], $log);
        $say(sprintf('%s took %s', $command, gmdate('H:i:s', time() - $started)));
    }
}
