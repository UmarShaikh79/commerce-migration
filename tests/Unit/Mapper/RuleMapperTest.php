<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Mapper;

use CommerceMigration\Exception\RuleException;
use CommerceMigration\Mapper\RuleMapper;
use CommerceMigration\Service\Rule\RuleLoader;
use PHPUnit\Framework\TestCase;

class RuleMapperTest extends TestCase
{
    public function testShippedRulesLoad(): void
    {
        $mapper = new RuleMapper();
        $loader = new RuleLoader($mapper);
        $files = glob(dirname(__DIR__, 3) . '/rules/code/*.yaml') ?: [];

        $this->assertNotSame([], $files);
        foreach ($files as $file) {
            $this->assertNotSame('', $loader->load($file)->getId());
        }
    }

    public function testRejectsAttemptToSwitchOffApproval(): void
    {
        $mapper = new RuleMapper();
        $this->expectException(RuleException::class);

        $mapper->map(['approval' => 'none']);
    }
}
