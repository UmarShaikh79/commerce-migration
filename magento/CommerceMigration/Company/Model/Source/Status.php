<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\StatusPool;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The statuses of this store, standard and the project's own.
 */
class Status implements OptionSourceInterface
{
    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statusPool;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $resource;

    /**
     * Constructor.
     *
     * @param StatusPool $statusPool
     * @param CompanyResource $resource
     */
    public function __construct(
        StatusPool $statusPool,
        CompanyResource $resource
    ) {
        $this->statusPool = $statusPool;
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->statusPool->getLabels() as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => __($label)];
        }

        foreach ($this->resource->getUsedStatuses() as $value) {
            if (!$this->statusPool->isKnown($value)) {
                $options[] = ['value' => (string) $value, 'label' => __('Status %1 (not declared)', $value)];
            }
        }

        return $options;
    }
}
