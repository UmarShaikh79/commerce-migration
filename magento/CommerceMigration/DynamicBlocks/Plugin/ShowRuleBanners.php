<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Plugin;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;

/**
 * Puts the linked blocks into the data of a price rule form.
 */
abstract class ShowRuleBanners
{
    /** @var Banners */
    private Banners $banners;

    /** The kind of price rule of the form. */
    protected const KIND = '';

    /**
     * Constructor.
     *
     * @param Banners $banners
     */
    public function __construct(Banners $banners)
    {
        $this->banners = $banners;
    }

    /**
     * Add the linked block ids to each rule.
     *
     * @param object $subject
     * @param array<mixed>|null $result
     * @return array<mixed>|null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetData($subject, $result)
    {
        foreach ((array) $result as $ruleId => $data) {
            if (!is_numeric($ruleId)) {
                continue;
            }

            if (!is_array($data)) {
                continue;
            }

            $ids = $this->banners->idsOfRule(static::KIND, (int) $ruleId);
            $result[$ruleId]['related_banners'] = array_map('strval', $ids);
        }

        return $result;
    }
}
