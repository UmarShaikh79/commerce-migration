<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Team;
use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\StructureService;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\Company\Service\TeamService;
use PHPUnit\Framework\TestCase;

/**
 * Teams are changed only inside the user's part of the tree.
 */
class TeamServiceTest extends TestCase
{
    public function testTeamNameIsLimited(): void
    {
        $teams = $this->createMock(Team::class);
        $teams->expects(self::never())->method('insert');

        $this->expectException(MembershipException::class);
        $this->service($teams, [])->create(5, 0, str_repeat('a', 41), '');
    }

    public function testUserCannotMoveThemselves(): void
    {
        $this->expectException(MembershipException::class);
        $this->service($this->createMock(Team::class), ['entity_type' => 0, 'entity_id' => 5])->move(5, 20, 21);
    }

    public function testRenamingNeedsATeam(): void
    {
        $this->expectException(MembershipException::class);
        $this->service($this->createMock(Team::class), ['entity_type' => 0, 'entity_id' => 8])
            ->update(5, 22, 'Sales', '');
    }

    private function service(Team $teams, array $node): TeamService
    {
        $subtree = $this->createMock(SubtreeService::class);
        $subtree->method('node')->willReturn($node);

        return new TeamService(
            $this->createMock(AccountService::class),
            $subtree,
            $this->createMock(StructureService::class),
            $teams
        );
    }
}
