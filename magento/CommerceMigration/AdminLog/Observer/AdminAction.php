<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Observer;

use CommerceMigration\AdminLog\Model\Groups;
use CommerceMigration\AdminLog\Service\ChangeCollector;
use CommerceMigration\AdminLog\Service\Recorder;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;

/**
 * Records every change an admin user submits.
 */
class AdminAction implements ObserverInterface
{
    /** @var \CommerceMigration\AdminLog\Service\Recorder */
    private Recorder $recorder;

    /** @var \Magento\Backend\Model\Auth\Session */
    private Session $session;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    private Groups $groups;

    private const VIEWS = ['edit', 'view', 'print'];

    /**
     * Constructor.
     *
     * @param Recorder $recorder
     * @param Session $session
     * @param ManagerInterface $messages
     */
    public function __construct(
        Recorder $recorder,
        Session $session,
        ManagerInterface $messages,
        ChangeCollector $changes,
        Groups $groups
    ) {
        $this->recorder = $recorder;
        $this->session = $session;
        $this->messages = $messages;
        $this->changes = $changes;
        $this->groups = $groups;
    }

    private ChangeCollector $changes;

    private const KEPT = ['id', 'entity_id', 'order_id', 'customer_id', 'product_id', 'block_id', 'page_id', 'rule_id'];

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $request = $observer->getEvent()->getRequest();
        $user = $this->session->getUser();
        if (!$user) {
            return;
        }

        if ($request->getRouteName() === 'mui') {
            return;
        }

        $code = $this->groups->codeFor($request->getRouteName() . '_' . $request->getControllerName());
        $isView = !$request->isPost();
        if ($isView && !$this->isPageView($request, $code)) {
            return;
        }

        $info = [];
        foreach (self::KEPT as $key) {
            $value = $request->getParam($key);
            if (!is_scalar($value)) {
                continue;
            }

            if ($value === '') {
                continue;
            }

            $info[$key] = (string) $value;
        }

        $errors = $this->messages->getMessages()->getItemsByType(MessageInterface::TYPE_ERROR);
        $eventId = $this->recorder->record(
            $code,
            $isView ? $this->viewName((string) $request->getActionName()) : (string) $request->getActionName(),
            (string) $request->getFullActionName(),
            $errors === [],
            (string) $user->getUserName(),
            (int) $user->getId(),
            $info
        );
        if ($eventId === null || $isView) {
            return;
        }

        $this->changes->flush($eventId);
    }

    /**
     * Opening a record or a report is logged; lists and background requests are not.
     */
    private function isPageView($request, string $code): bool
    {
        if ($code === Groups::OTHER || $request->isAjax()) {
            return false;
        }

        return $code === 'reports' || in_array($request->getActionName(), self::VIEWS, true);
    }

    private function viewName(string $action): string
    {
        return $action === 'print' ? 'print' : 'view';
    }
}
