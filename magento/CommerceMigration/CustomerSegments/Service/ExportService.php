<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Service;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Membership;

/**
 * The customers of a segment as a CSV file.
 */
class ExportService
{
    private const COLUMNS = ['entity_id', 'firstname', 'lastname', 'email', 'group_id', 'website_id', 'created_at'];

    /** @var Membership */
    private Membership $membership;

    /**
     * Constructor.
     *
     * @param Membership $membership
     */
    public function __construct(Membership $membership)
    {
        $this->membership = $membership;
    }

    /**
     * The file content.
     *
     * @param int $segmentId
     * @return string
     */
    public function csv(int $segmentId): string
    {
        $lines = [$this->line(['ID', 'First Name', 'Last Name', 'Email', 'Group', 'Website', 'Customer Since'])];
        foreach ($this->membership->customers($segmentId) as $customer) {
            $values = [];
            foreach (self::COLUMNS as $column) {
                $values[] = (string) ($customer[$column] ?? '');
            }

            $lines[] = $this->line($values);
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * One line. A value that a spreadsheet would run as a formula is written as text.
     *
     * @param string[] $values
     * @return string
     */
    private function line(array $values): string
    {
        $cells = [];
        foreach ($values as $value) {
            if ($value !== '') {
                if (str_contains("=+-@\t\r", $value[0])) {
                    $value = "'" . $value;
                }
            }

            $cells[] = '"' . str_replace('"', '""', $value) . '"';
        }

        return implode(',', $cells);
    }
}
