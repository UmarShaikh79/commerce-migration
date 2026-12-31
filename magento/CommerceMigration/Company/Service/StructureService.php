<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Exception\StructureException;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use CommerceMigration\Company\Model\ResourceModel\Structure as StructureResource;

/**
 * Changes to the company tree that keep it one tree per company.
 */
class StructureService
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Structure */
    private StructureResource $structureResource;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /**
     * Add team.
     *
     * @param int $teamId
     * @param int $parentId
     * @return int
     */
    public function addTeam(int $teamId, int $parentId): int
    {
        $parent = $this->node($parentId);

        return $this->structureResource->insert([
            'parent_id' => $parentId,
            'entity_id' => $teamId,
            'entity_type' => 1,
            'level' => (int) $parent['level'] + 1,
        ], (string) $parent['path']);
    }

    /**
     * Moves a user's node below another one; nothing happens when it is already there.
     *
     * @param int $customerId
     * @param int $parentId
     * @return void
     */
    public function place(int $customerId, int $parentId): void
    {
        $node = $this->structureResource->findByCustomer($customerId);
        if ($node === null) {
            return;
        }

        if ((int) $node['parent_id'] === $parentId) {
            return;
        }

        $this->move((int) $node['structure_id'], $parentId);
    }

    /**
     * Constructor.
     *
     * @param StructureResource $structureResource
     * @param MemberResource $memberResource
     */
    public function __construct(
        StructureResource $structureResource,
        MemberResource $memberResource
    ) {
        $this->structureResource = $structureResource;
        $this->memberResource = $memberResource;
    }

    /**
     * Add customer.
     *
     * @param int $customerId A member of the same company as the parent.
     * @param int $parentId
     * @return int The new node.
     * @throws StructureException
     */
    public function addCustomer(int $customerId, int $parentId): int
    {
        $parent = $this->node($parentId);
        if ($this->structureResource->findByCustomer($customerId) !== null) {
            throw new StructureException(__('The user is already in a company structure.'));
        }

        $member = $this->memberResource->find($customerId);
        if ($member === null) {
            throw new StructureException(__('The user does not belong to this company.'));
        }

        if ((int) $member['company_id'] !== $this->companyOf($parent)) {
            throw new StructureException(__('The user does not belong to this company.'));
        }

        return $this->structureResource->insert([
            'parent_id' => $parentId,
            'entity_id' => $customerId,
            'entity_type' => 0,
            'level' => (int) $parent['level'] + 1,
        ], (string) $parent['path']);
    }

    /**
     * Move.
     *
     * @param int $structureId
     * @param int $parentId
     * @return void
     * @throws StructureException
     */
    public function move(int $structureId, int $parentId): void
    {
        $node = $this->node($structureId);
        $parent = $this->node($parentId);
        if ((int) $node['parent_id'] === 0) {
            throw new StructureException(__('The company administrator cannot be moved.'));
        }

        if (str_starts_with($parent['path'] . '/', $node['path'] . '/')) {
            throw new StructureException(__('A node cannot be moved below itself.'));
        }

        if ($this->companyOf($node) !== $this->companyOf($parent)) {
            throw new StructureException(__('Nodes cannot be moved to another company.'));
        }

        $this->structureResource->move($node, $parent);
    }

    /**
     * Remove.
     *
     * @param int $structureId
     * @return void
     * @throws StructureException
     */
    public function remove(int $structureId): void
    {
        $node = $this->node($structureId);
        if ((int) $node['parent_id'] === 0) {
            throw new StructureException(__('The company administrator cannot be removed.'));
        }

        if ($this->structureResource->hasChildren($structureId)) {
            throw new StructureException(__('Move the users and teams below this one first.'));
        }

        $this->structureResource->delete($structureId);
    }

    /**
     * A node that must exist.
     *
     * @param int $structureId
     * @return array
     * @throws StructureException
     */
    private function node(int $structureId): array
    {
        $node = $this->structureResource->find($structureId);
        if ($node === null) {
            throw new StructureException(__('The structure node does not exist.'));
        }

        return $node;
    }

    /**
     * The root of a tree is the administrator, whose membership names the company.
     *
     * @param array $node
     * @return int
     * @throws StructureException
     */
    private function companyOf(array $node): int
    {
        $rootId = (int) explode('/', (string) $node['path'])[0];
        $root = $this->node($rootId);
        $member = $this->memberResource->find((int) $root['entity_id']);
        if ($member === null) {
            throw new StructureException(__('The structure has no company.'));
        }

        return (int) $member['company_id'];
    }
}
