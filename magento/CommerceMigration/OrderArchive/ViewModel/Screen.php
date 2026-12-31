<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\ViewModel;

use CommerceMigration\OrderArchive\Model\ResourceModel\Archive;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the archive screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\OrderArchive\Model\ResourceModel\Archive */
    private Archive $archive;

    /**
     * Constructor.
     *
     * @param Archive $archive
     */
    public function __construct(
        Archive $archive
    ) {
        $this->archive = $archive;
    }

    /**
     * Get orders.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrders(): array
    {
        return $this->archive->latest();
    }
}
