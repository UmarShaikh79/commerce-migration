<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\AssessException;

/**
 * Turns the parsed database configuration file into a DatabaseConfig.
 */
class DatabaseConfigMapper
{
    private const KEYS = ['host', 'port', 'socket', 'database', 'user', 'password', 'password_env', 'table_prefix'];

    /**
     * @param array<string, mixed> $row
     * @return DatabaseConfig
     */
    public function map(array $row): DatabaseConfig
    {
        if (array_diff(array_keys($row), self::KEYS) !== []) {
            throw new AssessException('Unknown key in the database configuration. Allowed: ' . implode(', ', self::KEYS));
        }

        if (empty($row['database'])) {
            throw new AssessException('The database configuration needs "database".');
        }

        if (empty($row['user'])) {
            throw new AssessException('The database configuration needs "user".');
        }

        $password = (string) ($row['password'] ?? '');
        $variable = (string) ($row['password_env'] ?? '');
        if ($variable !== '') {
            $password = (string) getenv($variable);
        }

        $config = new DatabaseConfig();
        $config->setHost((string) ($row['host'] ?? '127.0.0.1'));
        $config->setPort((int) ($row['port'] ?? 3306));
        $config->setSocket((string) ($row['socket'] ?? ''));
        $config->setDatabase((string) $row['database']);
        $config->setUser((string) $row['user']);
        $config->setPassword($password);
        $config->setTablePrefix((string) ($row['table_prefix'] ?? ''));

        return $config;
    }
}
