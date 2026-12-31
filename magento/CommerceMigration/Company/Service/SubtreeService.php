<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Structure;

/**
 * The part of the company tree a user works with: their own place and what is below it. The administrator sits at
 * the top, so theirs is the whole company.
 */
class SubtreeService
{
    /** @var Structure */
    private Structure $structure;

    /** @var Member */
    private Member $members;

    /**
     * Constructor.
     *
     * @param Structure $structure
     * @param Member $members
     */
    public function __construct(
        Structure $structure,
        Member $members
    ) {
        $this->structure = $structure;
        $this->members = $members;
    }

    /**
     * Nodes the subtree service.
     *
     * @param int $customerId
     * @return array<int, array<string, mixed>> Nodes, parents before children.
     */
    public function nodes(int $customerId): array
    {
        $own = $this->structure->findByCustomer($customerId);

        return $own === null ? [] : $this->structure->subtree((string) $own['path']);
    }

    /**
     * User ids.
     *
     * @param int $customerId
     * @return int[] The user and the users below.
     */
    public function userIds(int $customerId): array
    {
        $ids = [];
        foreach ($this->nodes($customerId) as $node) {
            if ((int) $node['entity_type'] === 0) {
                $ids[] = (int) $node['entity_id'];
            }
        }

        return $ids;
    }

    /**
     * A node of the user's part of the tree; their own place when none is named.
     *
     * @param int $customerId
     * @param int $structureId
     * @return array<string, mixed>
     * @throws MembershipException
     */
    public function node(int $customerId, int $structureId): array
    {
        foreach ($this->nodes($customerId) as $node) {
            $isOwn = (int) $node['entity_type'] === 0 && (int) $node['entity_id'] === $customerId;
            if ((int) $node['structure_id'] === $structureId) {
                return $node;
            }

            if ($structureId !== 0) {
                continue;
            }

            if (!$isOwn) {
                continue;
            }

            return $node;
        }

        throw new MembershipException(__('You are not allowed to do this.'));
    }

    /**
     * Another user of the same company, below this one.
     *
     * @param int $customerId
     * @param int $userId
     * @return void
     * @throws MembershipException
     */
    public function assertBelow(int $customerId, int $userId): void
    {
        $actor = $this->members->find($customerId);
        $user = $this->members->find($userId);
        if ($actor === null) {
            throw new MembershipException(__('The user does not belong to your company.'));
        }

        if ($user === null) {
            throw new MembershipException(__('The user does not belong to your company.'));
        }

        if ((int) $actor['company_id'] !== (int) $user['company_id']) {
            throw new MembershipException(__('The user does not belong to your company.'));
        }

        if ($userId === $customerId) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }

        if (!in_array($userId, $this->userIds($customerId), true)) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }
    }
}
