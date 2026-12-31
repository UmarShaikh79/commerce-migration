<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

/**
 * What the company user forms send.
 */
class UserInput
{
    /** @var string */
    private string $email;

    /** @var string */
    private string $firstname;

    /** @var string */
    private string $lastname;

    /** @var string */
    private string $jobTitle;

    /** @var string */
    private string $telephone;

    /** @var int */
    private int $roleId;

    /** @var bool */
    private bool $active;

    /** @var int */
    private int $targetId;

    /**
     * Constructor.
     *
     * @param string $email
     * @param string $firstname
     * @param string $lastname
     * @param string $jobTitle
     * @param string $telephone
     * @param int $roleId
     * @param bool $active
     * @param int $targetId Place in the company tree; 0 for below the person adding.
     */
    public function __construct(
        string $email = '',
        string $firstname = '',
        string $lastname = '',
        string $jobTitle = '',
        string $telephone = '',
        int $roleId = 0,
        bool $active = true,
        int $targetId = 0
    ) {
        $this->email = $email;
        $this->firstname = $firstname;
        $this->lastname = $lastname;
        $this->jobTitle = $jobTitle;
        $this->telephone = $telephone;
        $this->roleId = $roleId;
        $this->active = $active;
        $this->targetId = $targetId;
    }

    /**
     * Get email.
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Get firstname.
     *
     * @return string
     */
    public function getFirstname(): string
    {
        return $this->firstname;
    }

    /**
     * Get lastname.
     *
     * @return string
     */
    public function getLastname(): string
    {
        return $this->lastname;
    }

    /**
     * Get job title.
     *
     * @return string
     */
    public function getJobTitle(): string
    {
        return $this->jobTitle;
    }

    /**
     * Get telephone.
     *
     * @return string
     */
    public function getTelephone(): string
    {
        return $this->telephone;
    }

    /**
     * Get role id.
     *
     * @return int
     */
    public function getRoleId(): int
    {
        return $this->roleId;
    }

    /**
     * Tells whether it is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Get target id.
     *
     * @return int
     */
    public function getTargetId(): int
    {
        return $this->targetId;
    }
}
