<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\ViewModel;

use Magento\Directory\Helper\Data as DirectoryData;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The countries the store allows.
 */
class Countries implements ArgumentInterface
{
    /** @var CollectionFactory */
    private CollectionFactory $countries;

    /** @var DirectoryData */
    private DirectoryData $directory;

    /**
     * Constructor.
     *
     * @param CollectionFactory $countries
     * @param DirectoryData $directory
     */
    public function __construct(
        CollectionFactory $countries,
        DirectoryData $directory
    ) {
        $this->countries = $countries;
        $this->directory = $directory;
    }

    /**
     * Options the countries.
     *
     * @return array<int, array<string, mixed>>
     */
    public function options(): array
    {
        return $this->countries->create()->loadByStore()->toOptionArray(false);
    }

    /**
     * Region json.
     *
     * @return string The states of every country, for the region field.
     */
    public function regionJson(): string
    {
        return (string) $this->directory->getRegionJson();
    }
}
