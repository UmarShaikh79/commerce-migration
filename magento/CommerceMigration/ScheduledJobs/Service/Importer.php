<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Service;

use CommerceMigration\ScheduledJobs\Exception\JobException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\ImportExport\Model\ImportFactory;
use Magento\ImportExport\Model\Import\Source\CsvFactory;

/**
 * Imports one file that lies under var.
 */
class Importer
{
    /** @var \Magento\ImportExport\Model\ImportFactory */
    private ImportFactory $imports;

    /** @var \Magento\ImportExport\Model\Import\Source\CsvFactory */
    private CsvFactory $sources;

    /** @var \Magento\Framework\Filesystem */
    private Filesystem $filesystem;

    /**
     * Constructor.
     *
     * @param ImportFactory $imports
     * @param CsvFactory $sources
     * @param Filesystem $filesystem
     */
    public function __construct(
        ImportFactory $imports,
        CsvFactory $sources,
        Filesystem $filesystem
    ) {
        $this->imports = $imports;
        $this->sources = $sources;
        $this->filesystem = $filesystem;
    }

    /**
     * Import the importer.
     *
     * @param string $entity
     * @param string $behavior
     * @param string $path Relative to var.
     * @return void
     * @throws JobException
     */
    public function import(string $entity, string $behavior, string $path): void
    {
        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        if (str_contains($path, '..')) {
            throw new JobException(__('There is no file var/%1.', $path));
        }

        if (!$directory->isFile($path)) {
            throw new JobException(__('There is no file var/%1.', $path));
        }

        $import = $this->imports->create();
        $import->setData([
            'entity' => $entity,
            'behavior' => $behavior,
            'validation_strategy' => 'validation-stop-on-errors',
            'allowed_error_count' => 0,
            '_import_field_separator' => ',',
            '_import_multiple_value_separator' => ',',
        ]);
        $source = $this->sources->create(['file' => $path, 'directory' => $directory]);
        if (!$import->validateSource($source)) {
            $this->refuse($import);
        }

        if (!$import->importSource()) {
            $this->refuse($import);
        }

        $import->invalidateIndex();
    }

    /**
     * Gives up with the first thing the import check found.
     *
     * @param \Magento\ImportExport\Model\Import $import
     * @return void
     * @throws JobException
     */
    private function refuse(\Magento\ImportExport\Model\Import $import): void
    {
        $errors = $import->getErrorAggregator()->getAllErrors();
        $reason = $errors === [] ? '' : $errors[0]->getErrorMessage();

        throw new JobException(__('The file did not pass the import check. %1', $reason));
    }
}
