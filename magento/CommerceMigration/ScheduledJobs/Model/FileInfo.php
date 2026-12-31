<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Model;

use CommerceMigration\ScheduledJobs\Exception\JobException;

/**
 * Where a job's file lies, as stored with the job: on this server (under var) or on an FTP server.
 */
class FileInfo
{
    public const LOCAL = 'file';

    public const FTP = 'ftp';

    /**
     * @param array $info The stored file information.
     * @param string $name The file name; empty to use the stored one.
     * @return string The file with its folder.
     * @throws JobException
     */
    public function path(array $info, string $name = ''): string
    {
        $file = $name === '' ? (string) ($info['file_name'] ?? '') : $name;
        $path = trim(trim((string) ($info['file_path'] ?? ''), '/') . '/' . $file, '/');
        if ($file === '' || str_contains($path, '..')) {
            throw new JobException(__('The file name or folder is not allowed.'));
        }

        return $path;
    }

    /**
     * @param array $info
     * @return string The path under var of a local file.
     * @throws JobException
     */
    public function varPath(array $info, string $name = ''): string
    {
        return (string) preg_replace('#^var/#', '', $this->path($info, $name));
    }

    /**
     * @param array $info
     * @return array How to open the FTP connection.
     * @throws JobException
     */
    public function connection(array $info): array
    {
        [$host, $port] = array_pad(explode(':', (string) ($info['host'] ?? ''), 2), 2, '21');
        if ($host === '') {
            throw new JobException(__('Enter the FTP server.'));
        }

        return [
            'host' => $host,
            'port' => (int) $port,
            'user' => (string) ($info['user'] ?? ''),
            'passive' => !empty($info['passive']),
            'file_mode' => (int) ($info['file_mode'] ?? 0) ?: FTP_BINARY,
        ];
    }
}
