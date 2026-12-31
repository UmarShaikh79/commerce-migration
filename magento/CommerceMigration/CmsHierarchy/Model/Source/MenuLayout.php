<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Model\Source;

use CommerceMigration\CmsHierarchy\Model\Config;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The columns a tree's menu can sit in.
 */
class MenuLayout implements OptionSourceInterface
{
    /**
     * Options.
     *
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray()
    {
        $options = [];
        foreach (Config::MENU_LAYOUTS as $code => $layout) {
            $options[] = ['value' => $code, 'label' => __($layout['label'])];
        }

        return $options;
    }
}
