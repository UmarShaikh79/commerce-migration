<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The payment and shipping choice of a company.
 */
class MethodChoice
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Find the method choice.
     *
     * @param string $kind payment or shipping
     * @param int $companyId
     * @return array<string, mixed>
     */
    public function find(string $kind, int $companyId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('company_' . $kind))
            ->where('company_id = ?', $companyId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Save the method choice.
     *
     * @param string $kind
     * @param int $companyId
     * @param int $choice
     * @param string[] $methods
     * @param bool $useConfig
     * @return void
     */
    public function save(string $kind, int $companyId, int $choice, array $methods, bool $useConfig): void
    {
        $this->resource->getConnection()->insertOnDuplicate($this->resource->getTableName('company_' . $kind), [
            'company_id' => $companyId,
            'applicable_' . $kind . '_method' => $choice,
            'available_' . $kind . '_methods' => implode(',', $methods),
            'use_config_settings' => (int) $useConfig,
        ]);
    }
}
