<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Structure;
use CommerceMigration\Company\Service\SubtreeService;
use PHPUnit\Framework\TestCase;

/**
 * A user works only with their own part of the tree.
 */
class SubtreeServiceTest extends TestCase
{
    public function testUsersBelowExcludeTeams(): void
    {
        self::assertSame([5, 8], $this->service()->userIds(5));
    }

    public function testOwnPlaceIsUsedWhenNoneIsNamed(): void
    {
        self::assertSame(20, $this->service()->node(5, 0)['structure_id']);
    }

    public function testNodeOutsideTheSubtreeIsRefused(): void
    {
        $this->expectException(MembershipException::class);
        $this->service()->node(5, 99);
    }

    public function testNobodyActsOnThemselves(): void
    {
        $this->expectException(MembershipException::class);
        $this->service()->assertBelow(5, 5);
    }

    private function service(): SubtreeService
    {
        $structure = $this->createMock(Structure::class);
        $structure->method('findByCustomer')->willReturn(['structure_id' => 20, 'path' => '1/20']);
        $structure->method('subtree')->willReturn([
            ['structure_id' => 20, 'entity_type' => 0, 'entity_id' => 5, 'path' => '1/20'],
            ['structure_id' => 21, 'entity_type' => 1, 'entity_id' => 2, 'path' => '1/20/21'],
            ['structure_id' => 22, 'entity_type' => 0, 'entity_id' => 8, 'path' => '1/20/21/22'],
        ]);
        $members = $this->createMock(Member::class);
        $members->method('find')->willReturn(['company_id' => 3]);

        return new SubtreeService($structure, $members);
    }
}
