<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Controller;

use CommerceMigration\Returns\Controller\Returns\View;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use PHPUnit\Framework\TestCase;

class OldReturnAddressTest extends TestCase
{
    public function testKeepsTheReturnNumber(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->with('entity_id')->willReturn('7');
        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')
            ->with('returns/request/view', ['id' => '7'])->willReturnSelf();
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);

        (new View($redirects, $request))->execute();
    }
}
