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

/**
 * What the set-up looks at outside its own folder.
 */
interface SystemCheckInterface
{
    /**
     * @param string $file A database settings file.
     * @param bool $mustExist Whether the database is read, or one that the tool will create.
     * @return string What is wrong, or nothing.
     */
    public function database(string $file, bool $mustExist): string;

    /**
     * @return string The folder of mysqldump, or nothing when it is not found.
     */
    public function mysqlPath(): string;

    public function isListening(int $port): bool;
}
