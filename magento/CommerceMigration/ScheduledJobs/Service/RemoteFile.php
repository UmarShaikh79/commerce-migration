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
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Filesystem\Io\Ftp;
use Magento\Framework\Filesystem\Io\FtpFactory;

/**
 * Fetches and stores a job's file on an FTP server.
 */
class RemoteFile
{
    private FtpFactory $ftp;

    private FileInfo $fileInfo;

    private EncryptorInterface $encryptor;

    public function __construct(FtpFactory $ftp, FileInfo $fileInfo, EncryptorInterface $encryptor)
    {
        $this->ftp = $ftp;
        $this->fileInfo = $fileInfo;
        $this->encryptor = $encryptor;
    }

    /**
     * @param array $info The stored file information.
     * @return string The content of the file.
     * @throws JobException
     */
    public function fetch(array $info): string
    {
        $path = '/' . $this->fileInfo->path($info);
        $client = $this->open($info);
        $content = $client->read($path);
        $client->close();
        // Magento gives an empty string, not false, for a file the server does not have.
        if ((string) $content === '') {
            throw new JobException(__('The file %1 is missing or empty on the FTP server.', $path));
        }

        return (string) $content;
    }

    /**
     * @param array $info The stored file information.
     * @param string $name File name.
     * @param string $content
     * @return void
     * @throws JobException
     */
    public function store(array $info, string $name, string $content): void
    {
        $path = '/' . $this->fileInfo->path($info, $name);
        $client = $this->open($info);
        $written = $client->write($path, $content);
        $client->close();
        if (!$written) {
            throw new JobException(__('The file %1 could not be written to the FTP server.', $path));
        }
    }

    /**
     * A password added here is stored encrypted; one that came with the store is stored as it was.
     */
    private function open(array $info): Ftp
    {
        $password = (string) ($info['password'] ?? '');
        if (preg_match('/^\d+:\d+:/', $password) === 1) {
            $password = $this->encryptor->decrypt($password);
        }

        $client = $this->ftp->create();
        $client->open($this->fileInfo->connection($info) + ['password' => $password]);

        return $client;
    }
}
