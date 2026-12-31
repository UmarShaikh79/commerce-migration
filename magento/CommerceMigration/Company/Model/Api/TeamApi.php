<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Api;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\HierarchyInterfaceFactory;
use CommerceMigration\Company\Api\Data\TeamInterface;
use CommerceMigration\Company\Api\Data\TeamInterfaceFactory;
use CommerceMigration\Company\Api\Data\TeamSearchResultsInterfaceFactory;
use CommerceMigration\Company\Api\TeamApiInterface;
use CommerceMigration\Company\Exception\StructureException;
use CommerceMigration\Company\Model\ResourceModel\Lists;
use CommerceMigration\Company\Model\ResourceModel\Structure;
use CommerceMigration\Company\Model\ResourceModel\Team;
use CommerceMigration\Company\Service\StructureService;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Teams and the company tree for outside systems.
 */
class TeamApi implements TeamApiInterface
{
    private const TEAM = 1;

    /** @var Team */
    private Team $teams;

    /** @var Structure */
    private Structure $structure;

    /** @var StructureService */
    private StructureService $structureService;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var Lists */
    private Lists $lists;

    /** @var TeamInterfaceFactory */
    private TeamInterfaceFactory $teamFactory;

    /** @var HierarchyInterfaceFactory */
    private HierarchyInterfaceFactory $hierarchyFactory;

    /** @var TeamSearchResultsInterfaceFactory */
    private TeamSearchResultsInterfaceFactory $resultsFactory;

    /**
     * Constructor.
     *
     * @param Team $teams
     * @param Structure $structure
     * @param StructureService $structureService
     * @param CompanyRepositoryInterface $companies
     * @param Lists $lists
     * @param TeamInterfaceFactory $teamFactory
     * @param HierarchyInterfaceFactory $hierarchyFactory
     * @param TeamSearchResultsInterfaceFactory $resultsFactory
     */
    public function __construct(
        Team $teams,
        Structure $structure,
        StructureService $structureService,
        CompanyRepositoryInterface $companies,
        Lists $lists,
        TeamInterfaceFactory $teamFactory,
        HierarchyInterfaceFactory $hierarchyFactory,
        TeamSearchResultsInterfaceFactory $resultsFactory
    ) {
        $this->teams = $teams;
        $this->structure = $structure;
        $this->structureService = $structureService;
        $this->companies = $companies;
        $this->lists = $lists;
        $this->teamFactory = $teamFactory;
        $this->hierarchyFactory = $hierarchyFactory;
        $this->resultsFactory = $resultsFactory;
    }

    /**
     * @inheritdoc
     */
    public function get($teamId)
    {
        return $this->team($this->row((int) $teamId));
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        [$rows, $total] = $this->lists->find('company_team', $searchCriteria);
        $results = $this->resultsFactory->create();
        $results->setSearchCriteria($searchCriteria);
        $results->setTotalCount($total);
        $results->setItems(array_map([$this, 'team'], $rows));

        return $results;
    }

    /**
     * @inheritdoc
     */
    public function create(TeamInterface $team, $companyId)
    {
        $root = $this->root((int) $companyId);
        $teamId = $this->teams->insert((string) $team->getName(), (string) $team->getDescription());
        $this->structureService->addTeam($teamId, (int) $root['structure_id']);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function update(TeamInterface $team, $teamId)
    {
        $row = $this->row((int) $teamId);
        $this->teams->update(
            (int) $teamId,
            (string) ($team->getName() ?? $row['name']),
            (string) ($team->getDescription() ?? $row['description'])
        );

        return true;
    }

    /**
     * @inheritdoc
     */
    public function delete($teamId)
    {
        $this->row((int) $teamId);
        $node = $this->structure->findByTeam((int) $teamId);
        if ($node !== null) {
            $this->structureService->remove((int) $node['structure_id']);
        }

        $this->teams->delete((int) $teamId);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function getHierarchy($id)
    {
        $nodes = [];
        foreach ($this->structure->subtree((string) $this->root((int) $id)['path']) as $row) {
            $node = $this->hierarchyFactory->create();
            $node->setStructureId((int) $row['structure_id']);
            $node->setEntityId((int) $row['entity_id']);
            $node->setEntityType((int) $row['entity_type'] === self::TEAM ? 'team' : 'customer');
            $node->setStructureParentId((int) $row['parent_id']);
            $nodes[] = $node;
        }

        return $nodes;
    }

    /**
     * @inheritdoc
     */
    public function move($id, $newParentId)
    {
        $this->structureService->move((int) $id, (int) $newParentId);

        return true;
    }

    /**
     * Team the team api.
     *
     * @param array<string,mixed> $row
     * @return TeamInterface
     */
    public function team(array $row): TeamInterface
    {
        $team = $this->teamFactory->create();
        $team->setId((int) $row['team_id']);
        $team->setName((string) $row['name']);
        $team->setDescription((string) $row['description']);

        return $team;
    }

    /**
     * Row the team api.
     *
     * @param int $teamId
     * @return array<string, mixed>
     */
    private function row(int $teamId): array
    {
        $row = $this->teams->find($teamId);
        if ($row === null) {
            throw NoSuchEntityException::singleField('teamId', $teamId);
        }

        return $row;
    }

    /**
     * Root the team api.
     *
     * @param int $companyId
     * @return array<string, mixed> The administrator's place, the top of the tree.
     */
    private function root(int $companyId): array
    {
        $root = $this->structure->findByCustomer((int) $this->companies->get($companyId)->getAdministratorId());
        if ($root === null) {
            throw new StructureException(__('The structure has no company.'));
        }

        return $root;
    }
}
