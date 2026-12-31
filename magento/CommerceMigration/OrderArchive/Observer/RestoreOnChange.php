<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Observer;

use CommerceMigration\OrderArchive\Service\ArchiveService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * An archived order that is saved again goes back to the lists.
 */
class RestoreOnChange implements ObserverInterface
{
    /** @var \CommerceMigration\OrderArchive\Service\ArchiveService */
    private ArchiveService $archive;

    /**
     * Constructor.
     *
     * @param ArchiveService $archive
     */
    public function __construct(
        ArchiveService $archive
    ) {
        $this->archive = $archive;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->archive->restore((int) $observer->getEvent()->getObject()->getId());
    }
}
