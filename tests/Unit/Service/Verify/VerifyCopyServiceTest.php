<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Verify;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\Mapper\Assess\DuplicateCountMapper;
use CommerceMigration\Mapper\Assess\UniqueKeyMapper;
use CommerceMigration\Mapper\Verify\ForeignKeyMapper;
use CommerceMigration\Mapper\Verify\TableHashMapper;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;
use CommerceMigration\Service\Verify\CopyCheckInterface;
use CommerceMigration\Service\Verify\DataCheck;
use CommerceMigration\Service\Verify\HealthCheck;
use CommerceMigration\Service\Verify\RelationCheck;
use CommerceMigration\Service\Verify\StructureCheck;
use CommerceMigration\Service\Verify\TotalsCheck;
use CommerceMigration\Service\Verify\UniqueKeyCheck;
use CommerceMigration\Service\Verify\VerifyCopyService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each layer must notice its own kind of damage, and only that.
 */
final class VerifyCopyServiceTest extends TestCase
{
    private const SOUND = [
        'identity' => 'a',
        'indexes' => ['t | U | 0 | 1 | a'],
        'constraints' => ['t | U | UNIQUE'],
        'create' => "CREATE TABLE `t` (\n  `a` int,\n  UNIQUE KEY `U` (`a`)\n) AUTO_INCREMENT=5",
        'digest' => '1',
        'messages' => [],
        'orphans' => 2,
        'duplicates' => 0,
        'orders' => '3',
    ];

    public function testAFaithfulCopyPasses(): void
    {
        $results = $this->verify(['identity' => 'b'], []);

        foreach ($results as $result) {
            self::assertSame([], $result->getFailures(), $result->getName());
        }
    }

    /**
     * @return array<string, array{CopyCheckInterface, array<string, mixed>}>
     */
    public static function damage(): array
    {
        return [
            'index dropped' => [new StructureCheck(), ['indexes' => []]],
            'column changed' => [new StructureCheck(), ['create' => "CREATE TABLE `t` (\n  `a` bigint\n)"]],
            'content changed' => [new DataCheck(), ['digest' => '2']],
            'broken page' => [new HealthCheck(), ['messages' => ['error: Corrupt']]],
            'lost parent' => [new RelationCheck(), ['orphans' => 3]],
            'new duplicate' => [new UniqueKeyCheck(), ['duplicates' => 1]],
            'order missing' => [new TotalsCheck(), ['orders' => '2']],
        ];
    }

    #[DataProvider('damage')]
    public function testDamageIsReported(CopyCheckInterface $check, array $change): void
    {
        $service = new VerifyCopyService([$check]);
        $source = $this->side(self::SOUND);
        $copy = $this->side(array_merge(self::SOUND, ['identity' => 'b'], $change));
        $results = $service->execute($source, $copy, [], fn () => null);

        self::assertNotSame([], $results[0]->getFailures());
    }

    public function testAnAcceptedKeyIsNotAFailureButOnlyThatOne(): void
    {
        $relaxed = [
            'identity' => 'b',
            'indexes' => ['t | U | 1 | 1 | a'],
            'constraints' => [],
            'create' => "CREATE TABLE `t` (\n  `a` int,\n  KEY `U` (`a`)\n)",
        ];

        self::assertSame([], $this->verify($relaxed, ['t.U'])[0]->getFailures());
        self::assertNotSame([], $this->verify($relaxed, ['t.OTHER'])[0]->getFailures());
    }

    public function testTheSameDatabaseTwiceIsRefused(): void
    {
        $this->expectException(VerifyException::class);
        $this->verify([], []);
    }

    private function verify(array $change, array $accepted): array
    {
        $checks = [new StructureCheck(), new DataCheck(), new HealthCheck(), new RelationCheck(),
            new UniqueKeyCheck(), new TotalsCheck()];
        $service = new VerifyCopyService($checks);
        $source = $this->side(self::SOUND);
        $copy = $this->side(array_merge(self::SOUND, $change));

        return $service->execute($source, $copy, $accepted, fn () => null);
    }

    private function side(array $state): VerifyReaderInterface
    {
        $hash = (new TableHashMapper())->map([
            'table' => 't', 'rows_total' => 1, 'rows_hashed' => 1,
            'digest_sum' => $state['digest'], 'digest_xor' => '0',
        ]);
        $foreignKey = (new ForeignKeyMapper())->map([
            'table' => 't', 'name' => 'F', 'parent' => 'p', 'columns' => ['a'], 'parent_columns' => ['id'],
        ]);
        $uniqueKey = (new UniqueKeyMapper())->map(['table' => 't', 'name' => 'U', 'columns' => ['`a`'], 'indexes' => ['U']]);
        $count = (new DuplicateCountMapper())->map(['duplicated' => $state['duplicates']]);

        $reader = $this->createStub(VerifyReaderInterface::class);
        $reader->method('identity')->willReturn($state['identity']);
        $reader->method('sections')->willReturn(['indexes', 'constraints']);
        $reader->method('structure')->willReturnMap([['indexes', $state['indexes']], ['constraints', $state['constraints']]]);
        $reader->method('fullTables')->willReturn(['t']);
        $reader->method('createStatement')->willReturn($state['create']);
        $reader->method('columns')->willReturn(['a']);
        $reader->method('tableHash')->willReturn($hash);
        $reader->method('checkTable')->willReturn($state['messages']);
        $reader->method('foreignKeys')->willReturn([$foreignKey]);
        $reader->method('orphanCount')->willReturn($state['orphans']);
        $reader->method('uniqueKeys')->willReturn([$uniqueKey]);
        $reader->method('duplicateCount')->willReturn($count);
        $reader->method('indexNames')->willReturn(['U']);
        $reader->method('totals')->willReturn(['orders' => $state['orders']]);

        return $reader;
    }
}
