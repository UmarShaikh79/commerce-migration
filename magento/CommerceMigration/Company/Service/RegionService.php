<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Exception\MembershipException;
use Magento\Directory\Helper\Data as DirectoryData;
use Magento\Directory\Model\RegionFactory;

/**
 * Makes the state of a company address match the directory, as a customer address does.
 */
class RegionService
{
    /** @var DirectoryData */
    private DirectoryData $directory;

    /** @var RegionFactory */
    private RegionFactory $regions;

    /**
     * Constructor.
     *
     * @param DirectoryData $directory
     * @param RegionFactory $regions
     */
    public function __construct(
        DirectoryData $directory,
        RegionFactory $regions
    ) {
        $this->directory = $directory;
        $this->regions = $regions;
    }

    /**
     * Apply the region service.
     *
     * @param array $values Form values; untouched when they name no country.
     * @return array
     * @throws MembershipException
     */
    public function apply(array $values): array
    {
        $countryId = (string) ($values['country_id'] ?? '');
        if ($countryId === '') {
            return $values;
        }

        $region = $this->regions->create()->load((int) ($values['region_id'] ?? 0));
        if ($region->getId()) {
            if ($region->getCountryId() === $countryId) {
                $values['region_id'] = (string) $region->getId();
                $values['region'] = (string) $region->getName();

                return $values;
            }
        }

        if ($this->directory->isRegionRequired($countryId)) {
            throw new MembershipException(__('Choose a state or province.'));
        }

        $values['region_id'] = '0';

        return $values;
    }
}
