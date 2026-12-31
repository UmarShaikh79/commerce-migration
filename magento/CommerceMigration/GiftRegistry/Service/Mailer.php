<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\Config;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * The three registry emails: created, invitation and bought.
 */
class Mailer
{
    /** @var Config */
    private Config $config;

    /** @var TransportBuilder */
    private TransportBuilder $transport;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var UrlInterface */
    private UrlInterface $url;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param TransportBuilder $transport
     * @param CustomerRepositoryInterface $customers
     * @param StoreManagerInterface $stores
     * @param UrlInterface $url
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        TransportBuilder $transport,
        CustomerRepositoryInterface $customers,
        StoreManagerInterface $stores,
        UrlInterface $url,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->transport = $transport;
        $this->customers = $customers;
        $this->stores = $stores;
        $this->url = $url;
        $this->logger = $logger;
    }

    /**
     * Address of a registry's public page, as Commerce's emails gave it.
     *
     * @param Registry $registry
     * @return string
     */
    public function link(Registry $registry): string
    {
        return $this->url->getUrl('giftregistry/view/index', ['_query' => ['id' => $registry->key]]);
    }

    /**
     * Tells the owner a registry was made.
     *
     * @param Registry $registry
     * @return void
     */
    public function created(Registry $registry): void
    {
        $owner = $this->customers->getById($registry->customerId);
        $name = $owner->getFirstname() . ' ' . $owner->getLastname();
        $this->send('owner_email', [$owner->getEmail(), $name], [
            'name' => $name,
            'title' => $registry->title,
            'url' => $this->link($registry),
        ]);
    }

    /**
     * Sends invitations in the owner's name.
     *
     * @param Registry $registry
     * @param array<int,array<string,string>> $recipients Each with "name" and "email".
     * @param string $senderName
     * @param string $message
     * @return int How many went out.
     * @throws RegistryException
     */
    public function share(Registry $registry, array $recipients, string $senderName, string $message): int
    {
        if (trim($senderName) === '') {
            throw new RegistryException(__('You need to enter sender data.'));
        }

        if (trim($message) === '') {
            throw new RegistryException(__('You need to enter sender data.'));
        }

        $recipients = array_filter($recipients, static function (array $recipient): bool {
            return trim(($recipient['name'] ?? '') . ($recipient['email'] ?? '')) !== '';
        });
        if ($recipients === []) {
            throw new RegistryException(__('Please add invitees.'));
        }

        if (count($recipients) > $this->config->sendLimit()) {
            throw new RegistryException(
                __('You cannot send emails to more than %1 recipients at once', $this->config->sendLimit())
            );
        }

        foreach ($recipients as $recipient) {
            if (!filter_var(trim($recipient['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
                throw new RegistryException(__('Please enter a valid invitee email address.'));
            }

            if (trim($recipient['name'] ?? '') === '') {
                throw new RegistryException(__('Please enter an invitee name.'));
            }
        }

        $owner = $this->customers->getById($registry->customerId);
        $sent = 0;
        foreach ($recipients as $recipient) {
            $sent += (int) $this->send('sharing_email', [trim($recipient['email']), trim($recipient['name'])], [
                'name' => trim($recipient['name']),
                'sender' => trim($senderName),
                'message' => trim($message),
                'title' => $registry->title,
                'url' => $this->link($registry),
            ], ['name' => trim($senderName), 'email' => $owner->getEmail()]);
        }

        return $sent;
    }

    /**
     * Tells the owner what was bought.
     *
     * @param Registry $registry
     * @param string $bought One line per product.
     * @return void
     */
    public function bought(Registry $registry, string $bought): void
    {
        $owner = $this->customers->getById($registry->customerId);
        $name = $owner->getFirstname() . ' ' . $owner->getLastname();
        $this->send('update_email', [$owner->getEmail(), $name], [
            'name' => $name,
            'title' => $registry->title,
            'bought' => $bought,
        ]);
    }

    /**
     * Sends one email; a mail failure is logged and does not stop the shopper.
     *
     * @param string $kind
     * @param array{0:string,1:string} $to
     * @param array<string,string> $variables
     * @param array<string,string>|null $from
     * @return bool
     */
    private function send(string $kind, array $to, array $variables, ?array $from = null): bool
    {
        try {
            $storeId = (int) $this->stores->getStore()->getId();
            $this->transport->setTemplateIdentifier($this->config->template($kind))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($variables)
                ->setFromByScope($from ?? $this->config->identity($kind), $storeId)
                ->addTo($to[0], $to[1])
                ->getTransport()
                ->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Gift registry email not sent: ' . $exception->getMessage());

            return false;
        }

        return true;
    }
}
