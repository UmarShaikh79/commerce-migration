<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Service;

use CommerceMigration\ScheduledJobs\Exception\JobException;
use CommerceMigration\ScheduledJobs\Model\FileInfo;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\ImportExport\Model\ExportFactory;

/**
 * Writes one export file under var or to the FTP server.
 */
class Exporter
{
    /** @var \Magento\ImportExport\Model\ExportFactory */
    private ExportFactory $exports;

    /** @var \Magento\Framework\Filesystem */
    private Filesystem $filesystem;

    private RemoteFile $remote;

    private FileInfo $fileInfo;

    /**
     * Constructor.
     *
     * @param ExportFactory $exports
     * @param Filesystem $filesystem
     * @param RemoteFile $remote
     * @param FileInfo $fileInfo
     */
    public function __construct(
        ExportFactory $exports,
        Filesystem $filesystem,
        RemoteFile $remote,
        FileInfo $fileInfo
    ) {
        $this->exports = $exports;
        $this->filesystem = $filesystem;
        $this->remote = $remote;
        $this->fileInfo = $fileInfo;
    }

    /**
     * @param string $entity
     * @param array $info Where the job wants the file.
     * @return string The file name.
     * @throws JobException
     */
    public function export(string $entity, array $info = []): string
    {
        $export = $this->exports->create();
        $export->setData(['entity' => $entity, 'file_format' => 'csv', 'export_filter' => []]);
        $content = (string) $export->export();
        $name = $entity . '_' . gmdate('Ymd_His') . '.csv';
        if (($info['server_type'] ?? '') === FileInfo::FTP) {
            $this->remote->store($info, $name, $content);

            return $name;
        }

        $path = trim((string) ($info['file_path'] ?? ''), '/') === ''
            ? 'export/scheduled/' . $name
            : $this->fileInfo->varPath($info, $name);
        $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR)->writeFile($path, $content);

        return $name;
    }
}
