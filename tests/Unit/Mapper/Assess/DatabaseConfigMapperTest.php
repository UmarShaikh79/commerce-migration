<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Mapper\Assess;

use CommerceMigration\Exception\AssessException;
use CommerceMigration\Mapper\Assess\DatabaseConfigMapper;
use PHPUnit\Framework\TestCase;

/**
 * Reading the database configuration.
 */
final class DatabaseConfigMapperTest extends TestCase
{
    public function testPasswordComesFromTheNamedVariable(): void
    {
        putenv('ASSESS_TEST_PASSWORD=made-up');
        $mapper = new DatabaseConfigMapper();
        $config = $mapper->map(['database' => 'shop', 'user' => 'reader', 'password_env' => 'ASSESS_TEST_PASSWORD']);
        putenv('ASSESS_TEST_PASSWORD');

        self::assertSame('made-up', $config->getPassword());
        self::assertSame(3306, $config->getPort());
    }

    public function testUnknownKeyIsRefused(): void
    {
        $mapper = new DatabaseConfigMapper();

        $this->expectException(AssessException::class);
        $mapper->map(['database' => 'shop', 'user' => 'reader', 'pasword' => 'x']);
    }
}
