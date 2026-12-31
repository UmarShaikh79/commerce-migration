<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Mapper;

use CommerceMigration\RequisitionList\Data\Line;

/**
 * Reads lines of "SKU,quantity", typed or uploaded as a CSV file.
 */
class QuickOrderMapper
{
    /** The most lines taken from one request. */
    public const MAX_LINES = 500;

    /**
     * Lines with the same SKU are added together. A heading line and empty lines are skipped.
     *
     * @param string $text
     * @return \CommerceMigration\RequisitionList\Data\Line[]
     */
    public function map(string $text): array
    {
        $quantities = [];
        $rows = preg_split('/\R/', $text) ?: [];
        foreach (array_slice($rows, 0, self::MAX_LINES) as $row) {
            $quantities = $this->add($quantities, trim($row));
        }

        $lines = [];
        foreach ($quantities as $sku => $qty) {
            $line = new Line((string) $sku, $qty);
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * Add one row to the quantities.
     *
     * @param array<string,float> $quantities
     * @param string $row
     * @return array<string, float>
     */
    private function add(array $quantities, string $row): array
    {
        if ($row === '') {
            return $quantities;
        }

        $cells = array_map('trim', explode(',', str_replace([';', "\t"], ',', $row)));
        $sku = trim($cells[0], "\"\xEF\xBB\xBF ");
        $qty = trim($cells[1] ?? '1', '" ');
        if ($sku === '') {
            return $quantities;
        }

        if (strtolower($sku) === 'sku') {
            return $quantities;
        }

        $quantity = is_numeric($qty) ? (float) $qty : 0.0;
        $quantities[$sku] = ($quantities[$sku] ?? 0.0) + $quantity;

        return $quantities;
    }
}
