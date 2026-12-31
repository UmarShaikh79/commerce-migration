<?php
/**
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Convert\PlannedUpdate;
use CommerceMigration\ResourceModel\Convert\RowVersions;

/**
 * Reads the updates still to come from the row versions: what a version holds that the one before it does not.
 */
class PlannedUpdateReader
{
    /** Kind and the columns that can be scheduled, for the entities whose fields are columns. */
    private const COLUMNS = [
        'cms_page' => ['cms_page', [
            'content', 'content_heading', 'is_active', 'title', 'page_layout', 'meta_title', 'meta_keywords',
            'meta_description',
        ]],
        'cms_block' => ['cms_block', ['content', 'is_active', 'title']],
        'catalogrule' => ['catalog_rule', [
            'is_active', 'discount_amount', 'simple_action', 'name', 'description', 'stop_rules_processing',
            'sort_order',
        ]],
        'salesrule' => ['cart_rule', [
            'is_active', 'discount_amount', 'simple_action', 'discount_qty', 'discount_step', 'name', 'description',
            'stop_rules_processing', 'sort_order', 'uses_per_coupon',
        ]],
    ];

    private const EAV = [
        'catalog_product_entity' => ['product', 'catalog_product'],
        'catalog_category_entity' => ['category', 'catalog_category'],
    ];

    private const EAV_TYPES = ['datetime', 'decimal', 'int', 'text', 'varchar'];

    private const NOT_FIELDS = ['url_key', 'url_path', 'has_options', 'required_options'];

    private const VERSION_COLUMNS = ['row_id', 'created_in', 'updated_in', 'updated_at', 'created_at', 'update_time'];

    /** Product data held beside the attributes: what a note calls it, the table, its link and its values. */
    private const RELATED = [
        'tier prices' => [
            'catalog_product_entity_tier_price', 'row_id',
            ['all_groups', 'customer_group_id', 'qty', 'value', 'website_id'],
        ],
        'product links' => ['catalog_product_link', 'product_id', ['linked_product_id', 'link_type_id']],
        'images' => ['catalog_product_entity_media_gallery_value_to_entity', 'row_id', ['value_id']],
    ];

    private RowVersions $versions;

    /**
     * Constructor.
     */
    public function __construct(RowVersions $versions)
    {
        $this->versions = $versions;
    }

    /**
     * Read.
     *
     * @return PlannedUpdate[] The earliest first.
     */
    public function read(Conversion $conversion): array
    {
        $database = $conversion->database;
        if (!$database->hasTable('staging_update')) {
            return [];
        }

        $cutoff = (int) $conversion->reference['cutoff'];
        $stored = $this->versions->updates($database);

        $rollbacks = [];
        foreach ($stored as $id => $row) {
            if (!empty($row['rollback_id'])) {
                $rollbacks[(int) $row['rollback_id']] = $id;
            }
        }

        $updates = [];
        foreach (array_keys($conversion->entities) as $entity) {
            foreach ($this->versions->after($database, $entity, $cutoff) as $version) {
                $createdIn = (int) $version['created_in'];
                $updateId = $rollbacks[$createdIn] ?? $createdIn;
                $source = $stored[$updateId] ?? null;
                // A rollback of an update still to start only repeats what was there before it.
                $isRollback = isset($rollbacks[$createdIn]);
                if ($source === null || !empty($source['moved_to']) || ($isRollback && $updateId > $cutoff)) {
                    continue;
                }

                $updates[$updateId] ??= $this->update($source, $stored, $isRollback);
                $this->compare($conversion, $entity, $version, $updates[$updateId]);
            }
        }

        ksort($updates);

        return array_filter($updates, fn (PlannedUpdate $update) => $update->changes !== [] || $update->notes !== []);
    }

    /**
     * Update.
     */
    private function update(array $source, array $stored, bool $running): PlannedUpdate
    {
        $update = new PlannedUpdate();
        $update->name = (string) ($source['name'] ?? '') !== '' ? (string) $source['name'] : 'Commerce update';
        $update->description = (string) ($source['description'] ?? '');
        $update->startAt = (string) $source['start_time'];
        $end = $stored[(int) ($source['rollback_id'] ?? 0)] ?? null;
        $update->endAt = $end === null ? null : (string) $end['start_time'];
        $update->running = $running;

        return $update;
    }

    /**
     * Adds to the update what differs between a version and the one before it.
     */
    private function compare(Conversion $conversion, string $entity, array $version, PlannedUpdate $update): void
    {
        $database = $conversion->database;
        $id = $conversion->entities[$entity]['id'];
        $entityId = (int) $version[$id];
        $createdIn = (int) $version['created_in'];
        $before = $this->versions->before($database, $entity, $id, $entityId, $createdIn);
        if ($before === null) {
            $update->notes[] = "New in this update and not carried: $entity $entityId.";

            return;
        }

        // For a running update the later version is the rollback: it holds what comes back.
        [$new, $old] = $update->running ? [$before, $version] : [$version, $before];
        if (isset(self::EAV[$entity])) {
            $this->compareAttributes($conversion, $entity, $entityId, $new, $old, $update);
            $this->compareRelated($conversion, $entity, $entityId, $new, $old, $update);

            return;
        }

        [$type, $fields] = self::COLUMNS[$entity] ?? ['', []];
        $other = [];
        foreach ($new as $column => $value) {
            if (in_array($column, self::VERSION_COLUMNS, true) || $value === ($old[$column] ?? null)) {
                continue;
            }

            if (!in_array($column, $fields, true)) {
                $other[] = $column;
                continue;
            }

            $update->changes[] = $this->change($type, $entityId, 0, $column, $value, $old[$column], $update);
        }

        if ($other !== []) {
            $update->notes[] = "Check by hand, $type $entityId also differs in: " . implode(', ', $other) . '.';
        }
    }

    /**
     * Attribute values per store view.
     */
    private function compareAttributes(
        Conversion $conversion,
        string $entity,
        int $entityId,
        array $new,
        array $old,
        PlannedUpdate $update
    ): void {
        $database = $conversion->database;
        [$type, $entityType] = self::EAV[$entity];
        foreach (self::EAV_TYPES as $backend) {
            $table = $entity . '_' . $backend;
            if (!$database->hasTable($table)) {
                continue;
            }

            $values = [];
            foreach ([(int) $new['row_id'], (int) $old['row_id']] as $side => $rowId) {
                foreach ($this->versions->attributeValues($database, $table, $entityType, $rowId) as $row) {
                    $values[$row['attribute_code'] . '|' . $row['store_id']][$side] = $row['value'];
                }
            }

            foreach ($values as $key => $pair) {
                [$code, $storeId] = explode('|', $key);
                // A store view value that only repeats the default changes nothing.
                $effective = fn (int $side) => $pair[$side] ?? $values[$code . '|0'][$side] ?? null;
                if ($effective(0) === $effective(1) || in_array($code, self::NOT_FIELDS, true)) {
                    continue;
                }

                $update->changes[] = $this->change(
                    $type,
                    $entityId,
                    (int) $storeId,
                    $code,
                    $pair[0] ?? null,
                    $pair[1] ?? null,
                    $update
                );
            }
        }
    }

    /**
     * Data a scheduled field cannot hold is named, so it can be entered by hand.
     */
    private function compareRelated(
        Conversion $conversion,
        string $entity,
        int $entityId,
        array $new,
        array $old,
        PlannedUpdate $update
    ): void {
        if ($entity !== 'catalog_product_entity') {
            return;
        }

        $database = $conversion->database;
        foreach (self::RELATED as $label => [$table, $link, $columns]) {
            if (!$database->hasTable($table)) {
                continue;
            }

            $digests = [];
            foreach ([(int) $new['row_id'], (int) $old['row_id']] as $rowId) {
                $digests[] = json_encode($this->versions->related($database, $table, $link, $rowId, $columns));
            }

            if ($digests[0] !== $digests[1]) {
                $update->notes[] = "Check by hand, the $label of product $entityId also differ.";
            }
        }
    }

    /**
     * One row of the change table. A running update also keeps what to put back.
     */
    private function change(
        string $type,
        int $entityId,
        int $storeId,
        string $field,
        mixed $value,
        mixed $old,
        PlannedUpdate $update
    ): array {
        return [
            'entity_type' => $type,
            'entity_id' => $entityId,
            'store_id' => $storeId,
            'field' => $field,
            'value' => $value === null ? null : (string) $value,
            'old_value' => $update->running && $old !== null ? (string) $old : null,
        ];
    }
}
