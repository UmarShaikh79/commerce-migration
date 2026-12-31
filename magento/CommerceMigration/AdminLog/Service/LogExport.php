<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Service;

use CommerceMigration\AdminLog\Model\ResourceModel\Events;
use Magento\Framework\Filesystem\File\WriteInterface;

/**
 * Writes the log as CSV, with the changes of each line.
 */
class LogExport
{
    private const COLUMNS = ['log_id', 'time', 'user', 'ip', 'event_code', 'action', 'status', 'info', 'changes'];

    private const NOT_XML = '/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u';

    private Events $events;

    public function __construct(Events $events)
    {
        $this->events = $events;
    }

    /**
     * @param WriteInterface $file
     * @param string $user Only this user's lines; empty for all.
     * @return int Lines written.
     */
    public function execute(WriteInterface $file, string $user = ''): int
    {
        $file->writeCsv(self::COLUMNS);

        return $this->each($user, fn (array $event, array $changes) => $file->writeCsv($this->line($event, $changes)));
    }

    /**
     * @param WriteInterface $file
     * @param string $user Only this user's lines; empty for all.
     * @return int Events written.
     */
    public function executeXml(WriteInterface $file, string $user = ''): int
    {
        $file->write('<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<events>' . "\n");
        $written = $this->each($user, function (array $event, array $changes) use ($file): void {
            $xml = new \XMLWriter();
            $xml->openMemory();
            $xml->startElement('event');
            foreach ($this->values($event, $changes) as $column => $value) {
                $xml->writeElement($column, (string) preg_replace(self::NOT_XML, '', $value));
            }

            $xml->endElement();
            $file->write($xml->outputMemory() . "\n");
        });
        $file->write('</events>' . "\n");

        return $written;
    }

    private function each(string $user, callable $write): int
    {
        $written = 0;
        $before = 0;
        while ($events = $this->events->page($user, $before)) {
            $changes = $this->events->changesFor(array_map('intval', array_column($events, 'log_id')));
            foreach ($events as $event) {
                $write($event, $changes[(int) $event['log_id']] ?? []);
                $written++;
            }

            $before = (int) end($events)['log_id'];
        }

        return $written;
    }

    private function line(array $event, array $changes): array
    {
        return array_map([$this, 'safe'], array_values($this->values($event, $changes)));
    }

    private function values(array $event, array $changes): array
    {
        $event['ip'] = $event['ip'] ? (string) long2ip((int) $event['ip']) : '';
        $event['changes'] = implode("\n", array_map(static fn (array $change): string => sprintf(
            '%s #%s before %s after %s',
            $change['source_name'],
            $change['source_id'],
            $change['original_data'],
            $change['result_data']
        ), $changes));

        $values = [];
        foreach (self::COLUMNS as $column) {
            $values[$column] = (string) ($event[$column] ?? '');
        }

        return $values;
    }

    /**
     * A spreadsheet must not read a logged value as a formula.
     */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'" . $value : $value;
    }
}
