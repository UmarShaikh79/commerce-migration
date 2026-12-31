<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Exception\StructureException;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Structure;
use CommerceMigration\Company\Service\StructureService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The tree stays one tree per company.
 */
class StructureServiceTest extends TestCase
{
    private const NODES = [
        1 => ['structure_id' => 1, 'parent_id' => 0, 'entity_id' => 10, 'path' => '1', 'level' => 0],
        2 => ['structure_id' => 2, 'parent_id' => 1, 'entity_id' => 11, 'path' => '1/2', 'level' => 1],
        3 => ['structure_id' => 3, 'parent_id' => 2, 'entity_id' => 12, 'path' => '1/2/3', 'level' => 2],
        4 => ['structure_id' => 4, 'parent_id' => 0, 'entity_id' => 20, 'path' => '4', 'level' => 0],
        5 => ['structure_id' => 5, 'parent_id' => 4, 'entity_id' => 21, 'path' => '4/5', 'level' => 1],
    ];

    /**
     * Refused moves.
     *
     * @return array<string, array{int, int}>
     */
    public static function refusedMoves(): array
    {
        return ['the root' => [1, 2], 'below itself' => [2, 3], 'to another company' => [3, 5]];
    }

    #[DataProvider('refusedMoves')]
    public function testRefusesMove(int $node, int $parent): void
    {
        $structure = $this->structure();
        $structure->expects(self::never())->method('move');

        $this->expectException(StructureException::class);
        $this->service($structure)->move($node, $parent);
    }

    public function testMovesWithinTheCompany(): void
    {
        $structure = $this->structure();
        $structure->expects(self::once())->method('move')->with(self::NODES[3], self::NODES[1]);

        $this->service($structure)->move(3, 1);
    }

    public function testKeepsANodeThatHasChildren(): void
    {
        $structure = $this->structure();
        $structure->method('hasChildren')->willReturn(true);
        $structure->expects(self::never())->method('delete');

        $this->expectException(StructureException::class);
        $this->service($structure)->remove(2);
    }

    private function structure(): Structure
    {
        $structure = $this->createMock(Structure::class);
        $structure->method('find')->willReturnCallback(static fn (int $id): ?array => self::NODES[$id] ?? null);

        return $structure;
    }

    private function service(Structure $structure): StructureService
    {
        $member = $this->createMock(Member::class);
        $member->method('find')->willReturnCallback(static fn (int $id): array => ['company_id' => intdiv($id, 10)]);
        $service = new StructureService($structure, $member);

        return $service;
    }
}
