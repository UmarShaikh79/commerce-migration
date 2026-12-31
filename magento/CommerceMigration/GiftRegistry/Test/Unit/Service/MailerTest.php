<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Test\Unit\Service;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\Config;
use CommerceMigration\GiftRegistry\Service\Mailer;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class MailerTest extends TestCase
{
    /**
     * No more invitations at once than the setting allows.
     *
     * @return void
     */
    public function testSendLimit(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('sendLimit')->willReturn(1);
        $mailer = new Mailer(
            $config,
            $this->createMock(TransportBuilder::class),
            $this->createMock(CustomerRepositoryInterface::class),
            $this->createMock(StoreManagerInterface::class),
            $this->createMock(UrlInterface::class),
            $this->createMock(LoggerInterface::class)
        );
        $guest = ['name' => 'A', 'email' => 'a@example.com'];

        $this->expectException(RegistryException::class);
        $mailer->share(new Registry(), [$guest, $guest], 'Jo', 'Come');
    }
}
