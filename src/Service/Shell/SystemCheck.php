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

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\ResourceModel\Shell\ServerResource;
use CommerceMigration\Service\DatabaseConfigLoader;

/**
 * Looks at the database server and the programs the steps need.
 */
class SystemCheck implements SystemCheckInterface
{
    private const USUAL_FOLDERS = ['/opt/homebrew/opt/mysql@8.4/bin', '/opt/homebrew/bin', '/usr/bin'];

    private DatabaseConfigLoader $configLoader;

    private ServerResource $server;

    public function __construct(DatabaseConfigLoader $configLoader, ServerResource $server)
    {
        $this->configLoader = $configLoader;
        $this->server = $server;
    }

    public function database(string $file, bool $mustExist): string
    {
        try {
            $config = $this->configLoader->load($file);
        } catch (AssessException $exception) {
            return $exception->getMessage();
        }

        return $this->judge($config, $mustExist);
    }

    private function judge(DatabaseConfig $config, bool $mustExist): string
    {
        try {
            $exists = $this->server->hasDatabase($config);
        } catch (\PDOException $exception) {
            return 'cannot connect: check host, port, user and password (code ' . $exception->getCode() . ')';
        }

        if ($mustExist && !$exists) {
            return 'there is no database "' . $config->getDatabase() . '" on that server';
        }

        if (!$mustExist && $exists) {
            return 'the database "' . $config->getDatabase() . '" already exists; name one that does not, I create it';
        }

        return '';
    }

    public function mysqlPath(): string
    {
        $path = explode(PATH_SEPARATOR, (string) getenv('PATH'));
        foreach (array_merge($path, self::USUAL_FOLDERS) as $folder) {
            if (is_executable("$folder/mysqldump")) {
                return $folder;
            }
        }

        return '';
    }

    public function isListening(int $port): bool
    {
        $socket = @fsockopen('127.0.0.1', $port, $code, $message, 1);
        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }
}
