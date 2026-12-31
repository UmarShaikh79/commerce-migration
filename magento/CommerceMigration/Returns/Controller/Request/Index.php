<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Request;

use CommerceMigration\Returns\Controller\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The visitor's returns.
 */
class Index extends Action implements HttpGetActionInterface
{
    /**
     * @inheritDoc
     */
    protected function run(): ResultInterface
    {
        return $this->page((string) __('My Returns'));
    }
}
