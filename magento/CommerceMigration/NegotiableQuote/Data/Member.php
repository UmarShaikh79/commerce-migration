<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Data;

/**
 * The signed in customer as a member of a company.
 */
class Member
{
    /** @var int */
    private int $customerId;

    /** @var int */
    private int $companyId;

    /** @var int */
    private int $roleId;

    /** @var bool */
    private bool $admin;

    /** @var int */
    private int $managerId;

    /**
     * Constructor.
     *
     * @param int $customerId
     * @param int $companyId Zero without a company.
     * @param int $roleId
     * @param bool $admin Whether the customer is the company's administrator.
     * @param int $managerId The customer above in the company structure.
     */
    public function __construct(
        int $customerId,
        int $companyId = 0,
        int $roleId = 0,
        bool $admin = false,
        int $managerId = 0
    ) {
        $this->customerId = $customerId;
        $this->companyId = $companyId;
        $this->roleId = $roleId;
        $this->admin = $admin;
        $this->managerId = $managerId;
    }

    /**
     * The customer.
     *
     * @return int
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * The company, zero without one.
     *
     * @return int
     */
    public function getCompanyId(): int
    {
        return $this->companyId;
    }

    /**
     * The customer's company role.
     *
     * @return int
     */
    public function getRoleId(): int
    {
        return $this->roleId;
    }

    /**
     * Whether the customer administers the company.
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return $this->admin;
    }

    /**
     * The customer's manager, zero without one.
     *
     * @return int
     */
    public function getManagerId(): int
    {
        return $this->managerId;
    }
}
