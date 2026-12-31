<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Shell;

use CommerceMigration\Data\Assess\DatabaseConfig;

/**
 * Asks a database server whether a database is there.
 */
class ServerResource
{
    /**
     * @throws \PDOException
     */
    public function hasDatabase(DatabaseConfig $config): bool
    {
        $address = $config->getSocket() === ''
            ? 'host=' . $config->getHost() . ';port=' . $config->getPort()
            : 'unix_socket=' . $config->getSocket();
        $connection = new \PDO('mysql:' . $address, $config->getUser(), $config->getPassword(), [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_TIMEOUT => 5,
        ]);
        $statement = $connection->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
        $statement->execute([$config->getDatabase()]);

        return (int) $statement->fetchColumn() > 0;
    }
}
