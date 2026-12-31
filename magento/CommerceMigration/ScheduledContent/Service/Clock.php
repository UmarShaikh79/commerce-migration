<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service;

use CommerceMigration\ScheduledContent\Exception\ChangeException;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * The admin works in the store's time zone; the database holds UTC.
 */
class Clock
{
    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * Constructor.
     *
     * @param TimezoneInterface $timezone
     */
    public function __construct(TimezoneInterface $timezone)
    {
        $this->timezone = $timezone;
    }

    /**
     * The time zone the admin sees.
     *
     * @return string
     */
    public function zone(): string
    {
        return $this->timezone->getConfigTimezone();
    }

    /**
     * What the admin typed, as UTC.
     *
     * @param string $local
     * @return string|null Null when nothing was typed.
     * @throws ChangeException
     */
    public function toUtc(string $local): ?string
    {
        if (trim($local) === '') {
            return null;
        }

        return $this->convert($local, $this->zone(), 'UTC', 'Y-m-d H:i:s');
    }

    /**
     * A stored time, for the admin.
     *
     * @param string|null $utc
     * @param string $format
     * @return string
     * @throws ChangeException
     */
    public function toLocal(?string $utc, string $format = 'Y-m-d H:i'): string
    {
        return $utc === null || $utc === '' ? '' : $this->convert($utc, 'UTC', $this->zone(), $format);
    }

    /**
     * Moves a time from one zone to another.
     *
     * @param string $time
     * @param string $from
     * @param string $to
     * @param string $format
     * @return string
     * @throws ChangeException
     */
    private function convert(string $time, string $from, string $to, string $format): string
    {
        try {
            $moment = new \DateTimeImmutable($time, new \DateTimeZone($from));
        } catch (\Exception $exception) {
            throw new ChangeException(__('"%1" is not a date and time.', $time));
        }

        return $moment->setTimezone(new \DateTimeZone($to))->format($format);
    }
}
