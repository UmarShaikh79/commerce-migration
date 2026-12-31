<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Copy;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\VerifyException;

/**
 * The only place that writes: it creates an empty database for a copy. It never drops one.
 */
class MysqlCopyTarget
{
    /**
     * @param DatabaseConfig $config
     * @param string $charset
     * @param string $collation
     * @return void
     * @throws VerifyException
     */
    public function create(DatabaseConfig $config, string $charset, string $collation): void
    {
        foreach ([$config->getDatabase(), $charset, $collation] as $name) {
            if (preg_match('/^[A-Za-z0-9_$-]+$/D', (string) $name) !== 1) {
                throw new VerifyException('A database, charset or collation name has unexpected characters.');
            }
        }

        $address = $config->getSocket() === ''
            ? 'host=' . $config->getHost() . ';port=' . $config->getPort()
            : 'unix_socket=' . $config->getSocket();
        try {
            $options = [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION];
            $connection = new \PDO('mysql:' . $address, $config->getUser(), $config->getPassword(), $options);
            $exists = $connection->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
            $exists->execute([$config->getDatabase()]);
            if ((int) $exists->fetchColumn() !== 0) {
                throw new VerifyException('The copy database already exists. Remove it yourself, or name another.');
            }

            $connection->exec(sprintf(
                'CREATE DATABASE `%s` CHARACTER SET %s COLLATE %s',
                $config->getDatabase(),
                $charset,
                $collation
            ));
        } catch (\PDOException $exception) {
            throw new VerifyException('Cannot create the copy database (code ' . $exception->getCode() . ').');
        }
    }
}
