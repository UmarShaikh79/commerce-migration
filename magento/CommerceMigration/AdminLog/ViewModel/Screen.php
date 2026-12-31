<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\ViewModel;

use CommerceMigration\AdminLog\Model\Groups;
use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use CommerceMigration\AdminLog\Service\Recorder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the log screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\AdminLog\Model\ResourceModel\Events */
    private Events $events;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    private Groups $groups;

    private ScopeConfigInterface $config;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param RequestInterface $request
     */
    public function __construct(
        Events $events,
        RequestInterface $request,
        Groups $groups,
        ScopeConfigInterface $config
    ) {
        $this->events = $events;
        $this->request = $request;
        $this->groups = $groups;
        $this->config = $config;
    }

    /**
     * Get events.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEvents(): array
    {
        return $this->events->latest($this->getUser());
    }

    /**
     * @param array $events
     * @return array The changes of each shown line, by its number.
     */
    public function getChanges(array $events): array
    {
        return $this->events->changesFor(array_map('intval', array_column($events, 'log_id')));
    }

    /**
     * Get user.
     *
     * @return string
     */
    public function getUser(): string
    {
        return trim((string) $this->request->getParam('user'));
    }

    /**
     * @return array Each part of the admin with "label" and "logged", by code.
     */
    public function getGroups(): array
    {
        $selection = $this->config->getValue(Recorder::SELECTION);
        $groups = [];
        foreach ($this->groups->labels() as $code => $label) {
            $groups[$code] = ['label' => $label, 'logged' => $this->groups->isLogged($code, $selection)];
        }

        return $groups;
    }
}
