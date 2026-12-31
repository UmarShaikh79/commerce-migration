<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Service;

use CommerceMigration\AdminLog\Model\Groups;
use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Psr\Log\LoggerInterface;

/**
 * Writes one line of the log. Logging never stops the action.
 */
class Recorder
{
    /** @var \CommerceMigration\AdminLog\Model\ResourceModel\Events */
    private Events $events;

    /** @var \Magento\Framework\HTTP\PhpEnvironment\RemoteAddress */
    private RemoteAddress $address;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $config;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    public const SELECTION = 'admin/magento_logging/actions';

    private Groups $groups;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param RemoteAddress $address
     * @param ScopeConfigInterface $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        Events $events,
        RemoteAddress $address,
        ScopeConfigInterface $config,
        LoggerInterface $logger,
        Groups $groups
    ) {
        $this->events = $events;
        $this->address = $address;
        $this->config = $config;
        $this->logger = $logger;
        $this->groups = $groups;
    }

    /**
     * Record the recorder.
     *
     * @param string $code What was touched.
     * @param string $action
     * @param string $fullAction
     * @param bool $success
     * @param string $user
     * @param int|null $userId
     * @param array<string,string> $info Ids only, never posted values.
     * @return int|null The number of the log line; null when it could not be written.
     */
    public function record(
        string $code,
        string $action,
        string $fullAction,
        bool $success,
        string $user,
        ?int $userId,
        array $info = []
    ): ?int {
        if (!$this->groups->isLogged($code, $this->config->getValue(self::SELECTION))) {
            return null;
        }

        try {
            return $this->events->insert([
                'ip' => (int) ip2long((string) $this->address->getRemoteAddress()),
                'event_code' => substr($code, 0, 100),
                'action' => substr($action, 0, 20),
                'fullaction' => substr($fullAction, 0, 200),
                'status' => $success ? 'success' : 'failure',
                'user' => substr($user, 0, 40),
                'user_id' => $userId,
                'info' => $info === [] ? null : (string) json_encode($info),
                'time' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $exception) {
            $this->logger->error('Admin action not logged.', ['exception' => $exception]);

            return null;
        }
    }

    /**
     * Drop entries older than the lifetime set for log rotation.
     *
     * @return int
     */
    public function clean(): int
    {
        $days = (int) $this->config->getValue('system/rotation/lifetime') ?: 60;

        return $this->events->deleteBefore(gmdate('Y-m-d H:i:s', time() - $days * 86400));
    }
}
