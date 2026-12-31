<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Service;

/**
 * The segments of the person looking at the store, for the modules that show things by segment.
 */
class VisitorSegments
{
    public const CONTEXT = 'commerce_segments';

    /** @var MembershipService */
    private MembershipService $membership;

    /**
     * Constructor.
     *
     * @param MembershipService $membership
     */
    public function __construct(MembershipService $membership)
    {
        $this->membership = $membership;
    }

    /**
     * Segment ids.
     *
     * @return int[]
     */
    public function get(): array
    {
        return $this->membership->current();
    }
}
