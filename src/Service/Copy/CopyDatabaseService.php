<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Copy;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\Copy\MysqlCopyTarget;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\DatabaseConfigLoader;
use CommerceMigration\Service\Stage\StageStore;
use CommerceMigration\Service\Verify\VerifiedStage;
use CommerceMigration\Service\Verify\VerifyCopyService;

/**
 * The copy stage: check the source can be copied, copy it, and verify it before calling it done.
 */
class CopyDatabaseService
{
    /** @var \CommerceMigration\Service\DatabaseConfigLoader */
    private DatabaseConfigLoader $configLoader;

    /** @var \CommerceMigration\ResourceModel\ReaderFactory */
    private ReaderFactory $readerFactory;

    /** @var \CommerceMigration\ResourceModel\Copy\MysqlCopyTarget */
    private MysqlCopyTarget $copyTarget;

    /** @var \CommerceMigration\Service\Copy\DumpTransfer */
    private DumpTransfer $transfer;

    /** @var \CommerceMigration\Service\Verify\VerifiedStage */
    private VerifiedStage $verifiedStage;

    /** @var \CommerceMigration\Service\Verify\VerifyCopyService */
    private VerifyCopyService $verifyCopy;

    /** @var \CommerceMigration\Service\Stage\StageStore */
    private StageStore $stageStore;

    /** @var string */
    private string $workDir;

    public function __construct(
        DatabaseConfigLoader $configLoader,
        ReaderFactory $readerFactory,
        MysqlCopyTarget $copyTarget,
        DumpTransfer $transfer,
        VerifiedStage $verifiedStage,
        StageStore $stageStore,
        VerifyCopyService $verifyCopy,
        string $workDir
    ) {
        $this->configLoader = $configLoader;
        $this->readerFactory = $readerFactory;
        $this->copyTarget = $copyTarget;
        $this->transfer = $transfer;
        $this->verifiedStage = $verifiedStage;
        $this->stageStore = $stageStore;
        $this->verifyCopy = $verifyCopy;
        $this->workDir = $workDir;
    }

    /**
     * @return bool True when the copy passed verification.
     * @throws VerifyException
     */
    public function execute(
        string $sourceFile,
        string $copyFile,
        array $accepted,
        string $toolPath,
        bool $skipBinlog,
        string $statusFile,
        string $outputDir,
        callable $progress
    ): bool {
        if ($sourceFile === '' || $copyFile === '') {
            throw new VerifyException('Give --source and --copy a database configuration file each.');
        }

        $sourceConfig = $this->configLoader->load($sourceFile);
        $copyConfig = $this->configLoader->load($copyFile);
        if ($sourceConfig->getDatabase() === $copyConfig->getDatabase()) {
            throw new VerifyException('The copy must not have the source database\'s name.');
        }

        $source = $this->readerFactory->createVerifier($sourceConfig);
        $this->assertCopyable($source, $accepted);
        [$charset, $collation] = explode(' | ', $source->structure('database')[0]);
        $this->copyTarget->create($copyConfig, $charset, $collation);
        $copy = $this->readerFactory->createVerifier($copyConfig);
        if ($statusFile === '') {
            $statusFile = $this->workDir . '/' . $copyConfig->getDatabase() . '/status.yaml';
        }

        // Marked before the import, so an older "done" for this name cannot survive a failed one.
        $this->stageStore->record($statusFile, 'copy', StageStore::RUNNING, $copy->identity());
        try {
            $this->transfer->execute($sourceConfig, $copyConfig, $accepted, $toolPath, $skipBinlog);
        } catch (VerifyException $exception) {
            $this->stageStore->record($statusFile, 'copy', StageStore::FAILED, $copy->identity());
            throw $exception;
        }

        $work = fn (): array => $this->verifyCopy->execute($source, $copy, $accepted, $progress);

        return $this->verifiedStage->execute('copy', $copy->identity(), $statusFile, $outputDir, $work);
    }

    /**
     * A broken unique key stops an import hours in, so it is found first.
     */
    private function assertCopyable(VerifyReaderInterface $source, array $accepted): void
    {
        $broken = [];
        foreach ($source->uniqueKeys() as $key) {
            $name = $key->getTable() . '.' . $key->getName();
            if (in_array($name, $accepted, true)) {
                continue;
            }

            if ($source->duplicateCount($key)->getKeys() > 0) {
                $broken[] = $name;
            }
        }

        if ($broken !== []) {
            throw new VerifyException(
                'The source has duplicated rows under these unique keys: ' . implode(', ', $broken)
                . '. To keep every row, run again with --accept-non-unique=<key> for each.'
            );
        }
    }
}
