<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Test\Unit\Plugin;

use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Plugin\AddToNewList;
use CommerceMigration\MultipleWishlist\Service\ListService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Message\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A list is created only for a signed in customer's request that carries a valid form key.
 */
class AddToNewListTest extends TestCase
{
    public function testNothingIsCreatedWithoutAFormKey(): void
    {
        $lists = $this->createMock(ListService::class);
        $lists->expects($this->never())->method('create');

        self::assertSame('added', $this->plugin($lists, false)->aroundExecute(null, fn () => 'added'));
    }

    public function testTheProductGoesToTheNewList(): void
    {
        $lists = $this->createMock(ListService::class);
        $lists->expects($this->once())->method('create')->with(7, 'Garden', false)->willReturn(12);

        self::assertSame('added', $this->plugin($lists, true)->aroundExecute(null, fn () => 'added'));
    }

    private function plugin(ListService $lists, bool $validFormKey): AddToNewList
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['getCustomerId'])->getMock();
        $session->method('getCustomerId')->willReturn(7);
        $request = $this->getMockBuilder(RequestInterface::class)->getMock();
        $request->method('getParam')->willReturnCallback(
            static fn (string $key) => $key === 'new_wishlist' ? ' Garden ' : null
        );
        $formKeys = $this->createStub(Validator::class);
        $formKeys->method('validate')->willReturn($validFormKey);
        $redirects = $this->getMockBuilder(RedirectFactory::class)->disableOriginalConstructor()
            ->onlyMethods(['create'])->getMock();

        return new AddToNewList(
            $config,
            $session,
            $lists,
            $request,
            $formKeys,
            $redirects,
            $this->createStub(ManagerInterface::class)
        );
    }
}
