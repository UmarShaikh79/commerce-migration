<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * The four emails of a return, with Commerce's settings. A mail that fails never stops the change.
 */
class Mailer
{
    /** @var Config */
    private Config $config;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /** @var Returns */
    private Returns $returns;

    /** @var Status */
    private Status $status;

    /** @var ReturnAddress */
    private ReturnAddress $address;

    /** @var TransportBuilder */
    private TransportBuilder $transports;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param OrderRepositoryInterface $orders
     * @param Returns $returns
     * @param Status $status
     * @param ReturnAddress $address
     * @param TransportBuilder $transports
     * @param LoggerInterface $logger
     */
    public function __construct(
        Config $config,
        OrderRepositoryInterface $orders,
        Returns $returns,
        Status $status,
        ReturnAddress $address,
        TransportBuilder $transports,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->orders = $orders;
        $this->returns = $returns;
        $this->status = $status;
        $this->address = $address;
        $this->transports = $transports;
        $this->logger = $logger;
    }

    /**
     * A return was opened.
     *
     * @param Rma $rma
     * @return bool
     */
    public function placed(Rma $rma): bool
    {
        return $this->toCustomer('magento_rma', $rma, '');
    }

    /**
     * Lines were authorised, received, approved, rejected or denied.
     *
     * @param Rma $rma
     * @return bool
     */
    public function authorized(Rma $rma): bool
    {
        return $this->toCustomer('magento_rma_auth', $rma, '');
    }

    /**
     * The store wrote something.
     *
     * @param Rma $rma
     * @param string $comment
     * @return bool
     */
    public function storeComment(Rma $rma, string $comment): bool
    {
        return $this->toCustomer('magento_rma_comment', $rma, $comment);
    }

    /**
     * The customer wrote something.
     *
     * @param Rma $rma
     * @param string $comment
     * @return bool
     */
    public function customerComment(Rma $rma, string $comment): bool
    {
        $root = 'sales_email/magento_rma_customer_comment/';
        $recipient = $this->config->value($root . 'recipient', $rma->storeId) ?: 'sales';
        $email = $this->config->value("trans_email/ident_$recipient/email", $rma->storeId);

        return $this->send($root, 'template', $rma, $comment, [$email]);
    }

    /**
     * To the order's customer, their second address and the copies.
     *
     * @param string $kind
     * @param Rma $rma
     * @param string $comment
     * @return bool
     */
    private function toCustomer(string $kind, Rma $rma, string $comment): bool
    {
        $order = $this->orders->get($rma->orderId);
        $template = $order->getCustomerIsGuest() ? 'guest_template' : 'template';
        $to = array_unique(array_filter([(string) $order->getCustomerEmail(), $rma->customEmail]));

        return $this->send("sales_email/$kind/", $template, $rma, $comment, $to, $order);
    }

    /**
     * Sends one kind of email to each address.
     *
     * @param string $root Settings path of the kind.
     * @param string $templateKey
     * @param Rma $rma
     * @param string $comment
     * @param string[] $to
     * @param OrderInterface|null $order
     * @return bool
     */
    private function send(
        string $root,
        string $templateKey,
        Rma $rma,
        string $comment,
        array $to,
        ?OrderInterface $order = null
    ): bool {
        $storeId = $rma->storeId;
        if (!$this->config->value($root . 'enabled', $storeId)) {
            return false;
        }

        $copies = array_filter(array_map('trim', explode(',', $this->config->value($root . 'copy_to', $storeId))));
        $bcc = $this->config->value($root . 'copy_method', $storeId) === 'bcc';
        if (!$bcc) {
            $to = array_merge($to, $copies);
        }

        try {
            $order = $order ?? $this->orders->get($rma->orderId);
            foreach ($to as $email) {
                $this->transports->setTemplateIdentifier($this->config->value($root . $templateKey, $storeId))
                    ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                    ->setTemplateVars($this->variables($rma, $order, $comment))
                    ->setFromByScope($this->config->value($root . 'identity', $storeId) ?: 'general', $storeId)
                    ->addTo($email);
                if ($bcc) {
                    if ($copies) {
                        $this->transports->addBcc($copies);
                    }
                }

                $this->transports->getTransport()->sendMessage();
            }
        } catch (\Exception $exception) {
            $this->logger->error('Return email not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * What the templates show.
     *
     * @param Rma $rma
     * @param OrderInterface $order
     * @param string $comment
     * @return array<string, string>
     */
    private function variables(Rma $rma, OrderInterface $order, string $comment): array
    {
        $items = [];
        foreach ($this->returns->items($rma->id) as $item) {
            $items[] = sprintf(
                '%s (%s): %s, %s',
                $item->name,
                $item->sku,
                $item->qtyRequested,
                $this->status->label($item->status)
            );
        }

        return [
            'name' => trim($order->getCustomerFirstname() . ' ' . $order->getCustomerLastname()),
            'reference' => $rma->incrementId,
            'order_number' => $rma->orderIncrementId,
            'status' => $this->status->label($rma->status),
            'comment' => $comment,
            'items' => implode('; ', $items),
            'return_address' => implode(', ', $this->address->lines($rma->storeId)),
        ];
    }
}
