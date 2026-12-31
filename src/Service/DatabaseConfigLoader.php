<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\AssessException;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads a database configuration file without ever showing its content.
 */
class DatabaseConfigLoader
{
    /** @var \CommerceMigration\Mapper\Assess\DatabaseConfigMapper */
    private DatabaseConfigMapper $configMapper;

    public function __construct(DatabaseConfigMapper $configMapper)
    {
        $this->configMapper = $configMapper;
    }

    /**
     * @param string $file
     * @return DatabaseConfig
     * @throws AssessException
     */
    public function load(string $file): DatabaseConfig
    {
        if (!is_file($file)) {
            throw new AssessException('Database configuration not found: ' . $file);
        }

        try {
            $row = (array) Yaml::parseFile($file);
        } catch (ParseException $exception) {
            // The parser's message quotes the line, which may hold the password.
            $line = $exception->getParsedLine();
            throw new AssessException('The database configuration is not valid YAML, near line ' . $line . '.');
        }

        return $this->configMapper->map($row);
    }
}
