<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

/**
 * The Commerce company team and hierarchy API.
 */
interface TeamApiInterface
{
    /**
     * One team.
     *
     * @param int $teamId
     * @return \CommerceMigration\Company\Api\Data\TeamInterface
     */
    public function get(int $teamId);

    /**
     * Teams matching the criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\Company\Api\Data\TeamSearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Adds a team to a company.
     *
     * @param \CommerceMigration\Company\Api\Data\TeamInterface $team
     * @param int $companyId
     * @return bool
     */
    public function create(\CommerceMigration\Company\Api\Data\TeamInterface $team, int $companyId);

    /**
     * Changes a team.
     *
     * @param \CommerceMigration\Company\Api\Data\TeamInterface $team
     * @param int $teamId
     * @return bool
     */
    public function update(\CommerceMigration\Company\Api\Data\TeamInterface $team, int $teamId);

    /**
     * Removes an empty team.
     *
     * @param int $teamId
     * @return bool
     */
    public function delete(int $teamId);

    /**
     * The tree of a company.
     *
     * @param int $id
     * @return \CommerceMigration\Company\Api\Data\HierarchyInterface[]
     */
    public function getHierarchy(int $id);

    /**
     * Moves a place below another.
     *
     * @param int $id
     * @param int $newParentId
     * @return bool
     */
    public function move(int $id, int $newParentId);
}
