<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Test\Unit\Controller;

use CommerceMigration\Invitations\Controller\Customer\Account\Create;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Url\DecoderInterface;
use PHPUnit\Framework\TestCase;

class OldInvitationLinkTest extends TestCase
{
    public function testSplitsTheOldCodeIntoIdAndCode(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturn('encoded');
        $decoder = $this->createMock(DecoderInterface::class);
        $decoder->method('decode')->willReturn('12:abc');
        $redirect = $this->createMock(Redirect::class);
        $redirect->expects($this->once())->method('setPath')
            ->with('invitation/invite/accept', ['id' => 12, 'code' => 'abc'])->willReturnSelf();
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);

        (new Create($redirects, $request, $decoder))->execute();
    }
}
