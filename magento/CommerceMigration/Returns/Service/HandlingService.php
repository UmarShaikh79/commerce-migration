<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;

/**
 * What happens to a return after it was opened.
 */
class HandlingService
{
    private const QUANTITIES = [
        'qty_authorized' => ['qtyAuthorized', Status::AUTHORIZED],
        'qty_returned' => ['qtyReturned', Status::RECEIVED],
        'qty_approved' => ['qtyApproved', Status::APPROVED],
    ];

    /** @var Returns */
    private Returns $returns;

    /** @var Status */
    private Status $status;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Returns $returns
     * @param Status $status
     * @param Mailer $mailer
     * @param Config $config
     */
    public function __construct(Returns $returns, Status $status, Mailer $mailer, Config $config)
    {
        $this->returns = $returns;
        $this->status = $status;
        $this->mailer = $mailer;
        $this->config = $config;
    }

    /**
     * Takes the store's statuses and quantities; the return follows its lines.
     *
     * @param int $returnId
     * @param array<int,mixed> $lines Per line id: status and quantities.
     * @return Rma
     * @throws ReturnException
     */
    public function update(int $returnId, array $lines): Rma
    {
        $rma = $this->open($returnId);
        $changed = [];
        $announce = false;
        $statuses = [];
        foreach ($this->returns->items($returnId) as $item) {
            $before = clone $item;
            $this->apply($item, (array) ($lines[$item->id] ?? []));
            $statuses[] = $item->status;
            $changed[] = [$before, $item];
            $announce = $announce
                || ($item->status !== $before->status && in_array($item->status, Status::ANNOUNCED, true));
        }

        $was = $rma->status;
        $rma->status = $this->status->ofReturn($statuses);
        $this->returns->transaction(function () use ($changed, $rma, $was) {
            foreach ($changed as [$before, $item]) {
                $this->returns->updateItem($item);
                $this->countReturned($before, $item);
            }

            $this->returns->setStatus($rma->id, $rma->status);
            if ($rma->status !== $was) {
                $this->note($rma);
            }
        });
        if ($announce) {
            $this->mailer->authorized($rma);
        }

        return $rma;
    }

    /**
     * Ends a return without working it through.
     *
     * @param int $returnId
     * @return void
     * @throws ReturnException
     */
    public function close(int $returnId): void
    {
        $rma = $this->open($returnId);
        $rma->status = Status::CLOSED;
        $this->returns->setStatus($returnId, Status::CLOSED);
        $this->note($rma);
    }

    /**
     * A message from the store.
     *
     * @param int $returnId
     * @param string $comment
     * @param bool $visible
     * @param bool $notify
     * @return void
     * @throws ReturnException
     */
    public function comment(int $returnId, string $comment, bool $visible, bool $notify): void
    {
        $rma = $this->returns->find($returnId);
        if ($rma === null) {
            throw new ReturnException(__('Enter a comment.'));
        }

        if (trim($comment) === '') {
            throw new ReturnException(__('Enter a comment.'));
        }

        $sent = $notify && $this->mailer->storeComment($rma, trim($comment));
        $this->returns->addComment($returnId, trim($comment), $rma->status, true, $visible, $sent);
    }

    /**
     * A message from the customer.
     *
     * @param Rma $rma
     * @param string $comment
     * @return void
     * @throws ReturnException
     */
    public function customerComment(Rma $rma, string $comment): void
    {
        $comment = trim(strip_tags($comment));
        if ($comment === '') {
            throw new ReturnException(__('Please enter a valid message.'));
        }

        $this->mailer->customerComment($rma, $comment);
        $this->returns->addComment($rma->id, $comment, $rma->status, false);
    }

    /**
     * Whether the customer may say how the goods come back: authorised and waiting.
     *
     * @param Rma $rma
     * @return bool
     */
    public function acceptsTracking(Rma $rma): bool
    {
        if (!$this->status->isOpen($rma->status)) {
            return false;
        }

        if ($rma->status === Status::PENDING) {
            return false;
        }

        $any = false;
        foreach ($this->returns->items($rma->id) as $item) {
            if (!in_array($item->status, [Status::AUTHORIZED, Status::DENIED], true)) {
                return false;
            }

            $any = $any || ($item->status === Status::AUTHORIZED && $item->qtyAuthorized > 0);
        }

        return $any;
    }

    /**
     * Adds a parcel number.
     *
     * @param Rma $rma
     * @param string $carrier
     * @param string $number
     * @param bool $byAdmin
     * @return void
     * @throws ReturnException
     */
    public function addTrack(Rma $rma, string $carrier, string $number, bool $byAdmin): void
    {
        $carriers = $this->config->carriers($rma->storeId);
        if ($byAdmin) {
            $carriers += ['custom' => (string) __('Other')];
        }

        if (!$byAdmin) {
            if (!$this->acceptsTracking($rma)) {
                throw new ReturnException(__('A tracking number cannot be added to this return.'));
            }
        }

        if (!isset($carriers[$carrier])) {
            throw new ReturnException(__('Please select a valid carrier.'));
        }

        $number = trim(strip_tags($number));
        if ($number === '') {
            throw new ReturnException(__('Please enter a valid tracking number.'));
        }

        $track = new Track();
        $track->rmaId = $rma->id;
        $track->number = $number;
        $track->carrierCode = $carrier;
        $track->carrierTitle = $carriers[$carrier];
        $track->byAdmin = $byAdmin;
        $this->returns->addTrack($track);
    }

    /**
     * A return that can still be changed.
     *
     * @param int $returnId
     * @return Rma
     * @throws ReturnException
     */
    private function open(int $returnId): Rma
    {
        $rma = $this->returns->find($returnId);
        if ($rma === null) {
            throw new ReturnException(__('The return is closed or does not exist.'));
        }

        if (!$this->status->isOpen($rma->status)) {
            throw new ReturnException(__('The return is closed or does not exist.'));
        }

        return $rma;
    }

    /**
     * One line's new status and quantities, with Commerce's rules.
     *
     * A new stage needs its quantity, and each stage is at most the one before.
     *
     * @param RmaItem $item
     * @param array<string,mixed> $line
     * @return void
     * @throws ReturnException
     */
    private function apply(RmaItem $item, array $line): void
    {
        $was = $item->status;
        if (in_array($line['status'] ?? '', Status::ITEM, true)) {
            $item->status = (string) $line['status'];
        }

        $limit = $item->qtyRequested;
        foreach (self::QUANTITIES as $name => [$property, $stage]) {
            if (isset($line[$name])) {
                if ($line[$name] !== '') {
                    $qty = (float) $line[$name];
                    if ($qty <= 0) {
                        throw new ReturnException(__('There is an error in quantities for item %1.', $item->name));
                    }

                    if (!$item->decimal) {
                        if (floor($qty) !== $qty) {
                            throw new ReturnException(__('There is an error in quantities for item %1.', $item->name));
                        }
                    }

                    $item->{$property} = $qty;
                }
            }

            if (!$item->{$property}) {
                $this->assertNotEntering($item, $stage, $was);
            }

            if ($item->{$property} === null) {
                continue;
            }

            if ($item->{$property} > $limit) {
                throw new ReturnException(__('There is an error in quantities for item %1.', $item->name));
            }

            $limit = $item->{$property};
        }
    }

    /**
     * Keeps the order line's count of approved units.
     *
     * @param RmaItem $before
     * @param RmaItem $after
     * @return void
     */
    private function countReturned(RmaItem $before, RmaItem $after): void
    {
        $was = $before->status === Status::APPROVED ? (float) $before->qtyApproved : 0.0;
        $now = $after->status === Status::APPROVED ? (float) $after->qtyApproved : 0.0;
        if ($now !== $was) {
            $this->returns->addReturnedToOrder($after->orderItemId, $now - $was);
        }
    }

    /**
     * Writes the new status into the history.
     *
     * @param Rma $rma
     * @return void
     */
    private function note(Rma $rma): void
    {
        $text = (string) __('Your return is now: %1', $this->status->label($rma->status));
        $this->returns->addComment($rma->id, $text, $rma->status, true);
    }

    /**
     * An item moving into a stage needs its quantity.
     *
     * @param RmaItem $item
     * @param string $stage
     * @param string $was
     * @return void
     * @throws ReturnException
     */
    private function assertNotEntering(RmaItem $item, string $stage, string $was): void
    {
        if ($item->status !== $stage) {
            return;
        }

        if ($was === $stage) {
            return;
        }

        throw new ReturnException(__('Enter the quantity for item %1.', $item->name));
    }
}
