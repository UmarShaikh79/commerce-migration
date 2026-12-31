<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Service;

use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use Magento\Config\Model\Config\Backend\Encrypted;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Model\AbstractModel;
use Psr\Log\LoggerInterface;

/**
 * Holds the records saved while one admin request runs, until the request is logged.
 */
class ChangeCollector
{
    private const LIMIT = 100;

    private const LONGEST = 60000;

    private const HOUSEKEEPING = '/^Magento\\\\(Indexer|Framework\\\\(Mview|Flag|Indexer))\\\\|Flag$/';

    private const SECRET_SETTING = '/password|secret|token|key|credential|signature|merchant|login/i';

    private ChangeFilter $filter;

    private Events $events;

    private LoggerInterface $logger;

    private array $changes = [];

    public function __construct(ChangeFilter $filter, Events $events, LoggerInterface $logger)
    {
        $this->filter = $filter;
        $this->events = $events;
        $this->logger = $logger;
    }

    /**
     * @param AbstractModel $model
     * @param bool $deleted
     * @return void
     */
    public function add(AbstractModel $model, bool $deleted): void
    {
        if (count($this->changes) >= self::LIMIT) {
            return;
        }

        if (preg_match(self::HOUSEKEEPING, get_class($model)) === 1) {
            return;
        }

        $original = (array) $model->getOrigData();
        $result = $deleted ? [] : (array) $model->getData();
        $change = $this->filter->execute($original, $result, $this->hidden($model));
        if ($change === null) {
            return;
        }

        $this->changes[] = [
            'source_name' => substr((string) preg_replace('/\\\\Interceptor$/', '', get_class($model)), 0, 150),
            'source_id' => is_numeric($model->getId()) ? (int) $model->getId() : null,
            'original_data' => $this->encode($change[0]),
            'result_data' => $this->encode($change[1]),
        ];
    }

    /**
     * Writes what was collected under a log line. Logging never stops the action.
     *
     * @param int $eventId
     * @return void
     */
    public function flush(int $eventId): void
    {
        $changes = $this->changes;
        $this->changes = [];
        try {
            foreach ($changes as $change) {
                $this->events->insertChange(['event_id' => $eventId] + $change);
            }
        } catch (\Exception $exception) {
            $this->logger->error('Admin changes not logged.', ['exception' => $exception]);
        }
    }

    /**
     * A gift card code is money, and a setting can hold a key of another system.
     */
    private function hidden(AbstractModel $model): array
    {
        if (stripos(get_class($model), 'GiftCard') !== false) {
            return ['code'];
        }

        if (!$model instanceof Value) {
            return [];
        }

        if ($model instanceof Encrypted) {
            return ['value'];
        }

        return preg_match(self::SECRET_SETTING, (string) $model->getData('path')) === 1 ? ['value'] : [];
    }

    private function encode(array $data): string
    {
        $text = (string) json_encode($data, JSON_PARTIAL_OUTPUT_ON_ERROR);

        return strlen($text) > self::LONGEST ? '{"__too_large":true}' : $text;
    }
}
