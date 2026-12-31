<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess\Database;

use CommerceMigration\Data\Assess\DatabaseAssessment;
use CommerceMigration\Data\Assess\VersionCounts;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\Mapper\Assess\VersionCountsMapper;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;
use CommerceMigration\Service\Assess\Database\DatabaseAssessor;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\RuleCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * The findings made from what a database answers.
 */
final class DatabaseAssessorTest extends TestCase
{
    private const TOOL_DIR = __DIR__ . '/../../../../..';

    public function testStagedTableFindings(): void
    {
        $counts = $this->counts(['total_rows' => 5, 'ids' => 3, 'mismatched' => 4, 'not_live' => 2, 'none_live' => 1]);
        $assessment = $this->assess($counts);

        $rules = [];
        foreach ($assessment->getFindings() as $finding) {
            $rules[] = $finding->getRuleId() . ' ' . $finding->getSubject();
        }

        self::assertSame([
            'database.row_id.rekey cms_block',
            'database.versions.remove cms_block',
            'commerce.versions.none_live cms_block',
            'database.preflight.unknown_row_id vendor_table',
        ], $rules);
    }

    public function testOnlyBrokenUniqueKeysAreReported(): void
    {
        $keyMapper = new UniqueKeyMapper();
        $countMapper = new DuplicateCountMapper();
        $keys = [];
        foreach (['broken', 'sound'] as $table) {
            $keys[] = $keyMapper->map(['table' => $table, 'name' => 'U', 'columns' => ['`a`'], 'indexes' => ['U']]);
        }

        $broken = $countMapper->map(['duplicated' => 2, 'extra_rows' => 3]);
        $sound = $countMapper->map(['duplicated' => 0, 'extra_rows' => null]);
        $assessment = $this->assess($this->counts([]), $keys, [$broken, $sound]);

        $found = [];
        foreach ($assessment->getFindings() as $finding) {
            if ($finding->getRuleId() === 'database.preflight.duplicate_key') {
                $found[$finding->getSubject()] = $finding->getDetail();
            }
        }

        self::assertSame(['broken' => 'U: 2 duplicated keys, 3 extra rows'], $found);
    }

    public function testOnlyComponentTablesWithRowsAreListed(): void
    {
        $assessment = $this->assess($this->counts([]));

        $names = [];
        foreach ($assessment->getUsage() as $item) {
            $names[$item->getName()] = $item->getValue();
        }

        self::assertSame('more than 100000', $names['magento_reward']);
        self::assertArrayNotHasKey('magento_rma', $names);
        self::assertSame('on', $names['checkmo']);
    }

    private function assess(VersionCounts $counts, array $keys = [], array $duplicates = []): DatabaseAssessment
    {
        $reader = $this->createStub(DatabaseReaderInterface::class);
        $reader->method('uniqueKeys')->willReturn($keys);
        if ($duplicates !== []) {
            $reader->method('duplicateCount')->willReturnOnConsecutiveCalls(...$duplicates);
        }

        $reader->method('tables')->willReturn(['magento_reward', 'magento_rma', 'other']);
        $reader->method('rowIdTables')->willReturn(['cms_block', 'cms_block_store', 'paypal_settlement_report_row', 'vendor_table']);
        $reader->method('rowIdChildren')->willReturn(['cms_block_store']);
        $reader->method('versionCounts')->willReturn($counts);
        $reader->method('countRows')->willReturnMap([['magento_reward', 100000, 100001], ['magento_rma', 100000, 0]]);
        $reader->method('enabledCodes')->willReturnMap([['payment', ['checkmo']], ['carriers', []]]);

        $ruleMapper = new AssessRuleMapper();
        $catalogue = new RuleCatalogue($ruleMapper, self::TOOL_DIR . '/rules');
        $findingFactory = new FindingFactory($catalogue);
        $usageMapper = new UsageItemMapper();
        $componentsFile = self::TOOL_DIR . '/docs/components.yaml';
        $assessor = new DatabaseAssessor($findingFactory, $usageMapper, $componentsFile);

        return $assessor->execute($reader, 1000);
    }

    /**
     * @param array<string, int> $values
     */
    private function counts(array $values): VersionCounts
    {
        $zero = ['total_rows' => 0, 'ids' => 0, 'mismatched' => 0, 'not_live' => 0];
        $zero += ['multiple_live' => 0, 'none_live' => 0, 'future' => 0];
        $mapper = new VersionCountsMapper();

        return $mapper->map(array_merge($zero, $values));
    }
}
