<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * What the resource models share.
 */
abstract class Connection
{
    /** @var ResourceConnection */
    protected ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * The connection.
     *
     * @return AdapterInterface
     */
    protected function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Runs writes that only make sense together.
     *
     * @param callable $work
     * @return void
     * @throws \Exception
     */
    public function transaction(callable $work): void
    {
        $this->db()->beginTransaction();
        try {
            $work();
        } catch (\Exception $exception) {
            $this->db()->rollBack();

            throw $exception;
        }

        $this->db()->commit();
    }

    /**
     * A table's real name.
     *
     * @param string $name
     * @return string
     */
    protected function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
