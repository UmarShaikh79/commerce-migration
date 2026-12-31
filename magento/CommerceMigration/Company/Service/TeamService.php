<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Team;

/**
 * Teams and places in the company tree, changed by a company user.
 */
class TeamService
{
    private const TEAM = 1;

    /** @var AccountService */
    private AccountService $accounts;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var StructureService */
    private StructureService $structureService;

    /** @var Team */
    private Team $teams;

    /**
     * Constructor.
     *
     * @param AccountService $accounts
     * @param SubtreeService $subtree
     * @param StructureService $structureService
     * @param Team $teams
     */
    public function __construct(
        AccountService $accounts,
        SubtreeService $subtree,
        StructureService $structureService,
        Team $teams
    ) {
        $this->accounts = $accounts;
        $this->subtree = $subtree;
        $this->structureService = $structureService;
        $this->teams = $teams;
    }

    /**
     * Create the team service.
     *
     * @param int $actorId
     * @param int $parentId Node to add below; 0 for the actor's own place.
     * @param string $name
     * @param string $description
     * @return int Team id.
     */
    public function create(int $actorId, int $parentId, string $name, string $description): int
    {
        $this->accounts->require($actorId, 'users_edit');
        $this->assertName($name);
        $parent = $this->subtree->node($actorId, $parentId);
        $teamId = $this->teams->insert(trim($name), trim($description));
        $this->structureService->addTeam($teamId, (int) $parent['structure_id']);

        return $teamId;
    }

    /**
     * Update the team service.
     *
     * @param int $actorId
     * @param int $structureId
     * @param string $name
     * @param string $description
     * @return void
     */
    public function update(int $actorId, int $structureId, string $name, string $description): void
    {
        $this->accounts->require($actorId, 'users_edit');
        $this->assertName($name);
        $this->teams->update($this->teamId($actorId, $structureId), trim($name), trim($description));
    }

    /**
     * Only an empty team can be removed.
     *
     * @param int $actorId
     * @param int $structureId
     * @return void
     */
    public function delete(int $actorId, int $structureId): void
    {
        $this->accounts->require($actorId, 'users_edit');
        $teamId = $this->teamId($actorId, $structureId);
        $this->structureService->remove($structureId);
        $this->teams->delete($teamId);
    }

    /**
     * Moves a user or team, with everything below it.
     *
     * @param int $actorId
     * @param int $structureId
     * @param int $parentId
     * @return void
     */
    public function move(int $actorId, int $structureId, int $parentId): void
    {
        $this->accounts->require($actorId, 'users_edit');
        $node = $this->subtree->node($actorId, $structureId);
        if ((int) $node['entity_type'] === 0) {
            if ((int) $node['entity_id'] === $actorId) {
                throw new MembershipException(__('You cannot move yourself.'));
            }
        }

        $this->subtree->node($actorId, $parentId);
        $this->structureService->move($structureId, $parentId);
    }

    /**
     * Team id.
     *
     * @param int $actorId
     * @param int $structureId
     * @return int
     */
    private function teamId(int $actorId, int $structureId): int
    {
        $node = $this->subtree->node($actorId, $structureId);
        if ((int) $node['entity_type'] !== self::TEAM) {
            throw new MembershipException(__('This is not a team.'));
        }

        return (int) $node['entity_id'];
    }

    /**
     * Assert name.
     *
     * @param string $name
     * @return void
     */
    private function assertName(string $name): void
    {
        if (trim($name) === '') {
            throw new MembershipException(__('Enter a team name of up to 40 characters.'));
        }

        if (mb_strlen(trim($name)) > 40) {
            throw new MembershipException(__('Enter a team name of up to 40 characters.'));
        }
    }
}
