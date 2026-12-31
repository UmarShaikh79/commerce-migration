<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Service;

use CommerceMigration\ScheduledJobs\Exception\JobException;
use CommerceMigration\ScheduledJobs\Model\ResourceModel\Jobs;
use CommerceMigration\ScheduledJobs\Model\FileInfo;
use CommerceMigration\ScheduledJobs\Model\Schedule;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Filesystem;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Runs the jobs that are due.
 */
class JobService
{
    /** @var \CommerceMigration\ScheduledJobs\Model\ResourceModel\Jobs */
    private Jobs $jobs;

    /** @var \CommerceMigration\ScheduledJobs\Model\Schedule */
    private Schedule $schedule;

    /** @var \CommerceMigration\ScheduledJobs\Service\Exporter */
    private Exporter $exporter;

    /** @var \CommerceMigration\ScheduledJobs\Service\Importer */
    private Importer $importer;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private Json $json;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    private RemoteFile $remote;

    private FileInfo $fileInfo;

    private Filesystem $filesystem;

    private EncryptorInterface $encryptor;

    private FailureMail $failureMail;

    /**
     * Constructor.
     *
     * @param Jobs $jobs
     * @param Schedule $schedule
     * @param Exporter $exporter
     * @param Importer $importer
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        Jobs $jobs,
        Schedule $schedule,
        Exporter $exporter,
        Importer $importer,
        Json $json,
        LoggerInterface $logger,
        RemoteFile $remote,
        FileInfo $fileInfo,
        Filesystem $filesystem,
        EncryptorInterface $encryptor,
        FailureMail $failureMail
    ) {
        $this->jobs = $jobs;
        $this->schedule = $schedule;
        $this->exporter = $exporter;
        $this->importer = $importer;
        $this->json = $json;
        $this->logger = $logger;
        $this->remote = $remote;
        $this->fileInfo = $fileInfo;
        $this->filesystem = $filesystem;
        $this->encryptor = $encryptor;
        $this->failureMail = $failureMail;
    }

    public const EXPORT = 'export';
    public const IMPORT = 'import';

    /**
     * Run due.
     *
     * @return void
     */
    public function runDue(): void
    {
        foreach ($this->jobs->all() as $job) {
            if ($this->schedule->isDue($job, time())) {
                $this->run((int) $job['id']);
            }
        }
    }

    /**
     * Run the job service.
     *
     * @param int $id
     * @return bool
     */
    public function run(int $id): bool
    {
        $job = $this->jobs->find($id);
        if ($job === []) {
            return false;
        }

        try {
            $this->execute($job);
        } catch (\Exception $exception) {
            $this->logger->error('Scheduled job failed.', ['job' => $id, 'exception' => $exception]);
            $this->jobs->ran($id, false);
            $this->failureMail->send($job, $exception->getMessage());

            return false;
        }

        $this->jobs->ran($id, true);

        return true;
    }

    /**
     * @param array $input The fields of the admin form.
     * @return void
     * @throws JobException
     */
    public function add(array $input): void
    {
        $text = static fn (string $key): string => trim((string) ($input[$key] ?? ''));
        $operation = $text('operation');
        $known = in_array($operation, [self::EXPORT, self::IMPORT], true)
            && in_array($text('freq'), [Schedule::DAILY, Schedule::WEEKLY, Schedule::MONTHLY], true)
            && preg_match('/^[a-z_]+$/', $text('entity')) === 1
            && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $text('time')) === 1;
        if (!$known || $text('name') === '') {
            throw new JobException(__('Enter a name, what to do, how often and a time.'));
        }

        if ($operation === self::IMPORT && $text('file_name') === '') {
            throw new JobException(__('Enter the file to import.'));
        }

        $this->jobs->insert([
            'name' => $text('name'),
            'operation_type' => $operation,
            'entity_type' => $text('entity'),
            'behavior' => $operation === self::IMPORT ? 'append' : '',
            'start_time' => $text('time') . ':00',
            'freq' => $text('freq'),
            'status' => 1,
            'file_info' => $this->json->serialize($this->info($text)),
            'email_receiver' => $text('email') === '' ? '' : 'general',
            'email_sender' => 'general',
            'email_template' => '',
            'email_copy' => $text('email'),
            'email_copy_method' => 'bcc',
        ]);
    }

    /**
     * Delete the job service.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $this->jobs->delete($id);
    }

    /**
     * @return array The file information to store with a new job.
     */
    private function info(callable $text): array
    {
        $info = [
            'server_type' => $text('server_type') === FileInfo::FTP ? FileInfo::FTP : FileInfo::LOCAL,
            'file_path' => $text('file_path'),
            'file_name' => $text('file_name'),
        ];
        if ($info['server_type'] !== FileInfo::FTP) {
            return $info;
        }

        if ($text('host') === '') {
            throw new JobException(__('Enter the FTP server.'));
        }

        return $info + [
            'host' => $text('host'),
            'user' => $text('user'),
            'password' => $text('password') === '' ? '' : $this->encryptor->encrypt($text('password')),
            'passive' => $text('passive') === '' ? '' : '1',
        ];
    }

    /**
     * @param array $job
     * @return void
     * @throws JobException
     */
    private function execute(array $job): void
    {
        $info = json_decode((string) $job['file_info'], true);
        if (!is_array($info)) {
            throw new JobException(__('The job has no file information.'));
        }

        if ($job['operation_type'] === self::EXPORT) {
            $this->exporter->export((string) $job['entity_type'], $info);

            return;
        }

        $this->import($job, $info);
    }

    private function import(array $job, array $info): void
    {
        $entity = (string) $job['entity_type'];
        if (($info['server_type'] ?? '') !== FileInfo::FTP) {
            $this->importer->import($entity, (string) $job['behavior'], $this->fileInfo->varPath($info));

            return;
        }

        $directory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $path = 'import/scheduled/' . $entity . '_' . (int) $job['id'] . '.csv';
        $directory->writeFile($path, $this->remote->fetch($info));
        try {
            $this->importer->import($entity, (string) $job['behavior'], $path);
        } finally {
            $directory->delete($path);
        }
    }
}
