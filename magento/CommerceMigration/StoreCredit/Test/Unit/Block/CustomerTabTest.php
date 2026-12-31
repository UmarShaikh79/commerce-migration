<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Test\Unit\Block;

use CommerceMigration\StoreCredit\Block\Adminhtml\Customer\Tab;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
use PHPUnit\Framework\TestCase;

class CustomerTabTest extends TestCase
{
    public function testTheCustomerPageCanDrawTheTab(): void
    {
        // Without this interface the whole customer edit page fails to load.
        self::assertContains(TabInterface::class, class_implements(Tab::class));
    }
}
