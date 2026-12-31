<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Convert;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Mapper\Convert\TableKeyMapper;

/**
 * Every query of the conversion. This is the one connection that changes data, and only in the copy.
 * Table and column names reach SQL only through name().
 */
class ConvertDatabase
{
    /** @var \PDO */
    private \PDO $connection;

    /** @var TableKeyMapper */
    private TableKeyMapper $keyMapper;

    /**
     * Takes what the class works with.
     */
    public function __construct(\PDO $connection, TableKeyMapper $keyMapper)
    {
        $this->connection = $connection;
        $this->keyMapper = $keyMapper;
    }

    /**
     * Name of the step, as written in the run record.
     */
    public function name(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    /**
     * Quote.
     */
    public function quote(string $value): string
    {
        return (string) $this->connection->quote($value);
    }

    /**
     * Runs a statement and returns the number of rows it changed.
     */
    public function execute(string $sql): int
    {
        return (int) $this->connection->exec($sql);
    }

    /**
     * Value.
     */
    public function value(string $sql): string
    {
        return (string) $this->connection->query($sql)->fetchColumn();
    }

    /**
     * @return \PDOStatement Rows as name => value.
     */
    public function rows(string $sql): \PDOStatement
    {
        return $this->connection->query($sql, \PDO::FETCH_ASSOC);
    }

    /**
     * Has table.
     */
    public function hasTable(string $table): bool
    {
        return $this->value(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()'
            . " AND table_type = 'BASE TABLE' AND table_name = " . $this->quote($table)
        ) !== '0';
    }

    /**
     * @return array<string, array<string, mixed>> Column => type, nullable, extra, default and comment.
     */
    public function columns(string $table): array
    {
        $sql = 'SELECT column_name AS c, column_type AS t, is_nullable AS n, extra AS e, column_default AS d,'
            . ' column_comment AS m'
            . ' FROM information_schema.columns WHERE table_schema = DATABASE()'
            . ' AND table_name = ' . $this->quote($table) . ' ORDER BY ordinal_position';
        $columns = [];
        foreach ($this->rows($sql) as $row) {
            $columns[$row['c']] = [
                'type' => $row['t'],
                'nullable' => $row['n'] === 'YES',
                'extra' => $row['e'],
                'default' => $row['d'],
                'comment' => $row['m'],
            ];
        }

        return $columns;
    }

    /**
     * @return string[] Tables that have a column of this name.
     */
    public function tablesWithColumn(string $column): array
    {
        $sql = 'SELECT table_name AS t FROM information_schema.columns WHERE table_schema = DATABASE()'
            . ' AND column_name = ' . $this->quote($column) . ' ORDER BY table_name';

        return array_column($this->rows($sql)->fetchAll(), 't');
    }

    /**
     * @return array<int, array{0: string, 1: string}> Table and column of every whole number column.
     */
    public function integerColumns(): array
    {
        $sql = 'SELECT c.table_name AS t, c.column_name AS c FROM information_schema.columns c'
            . ' JOIN information_schema.tables b ON b.table_schema = c.table_schema AND b.table_name = c.table_name'
            . " WHERE c.table_schema = DATABASE() AND b.table_type = 'BASE TABLE'"
            . " AND c.data_type IN ('int', 'bigint', 'mediumint', 'smallint') ORDER BY c.table_name, c.column_name";

        return array_map(static fn (array $row): array => [$row['t'], $row['c']], $this->rows($sql)->fetchAll());
    }

    /**
     * @return TableKey[] Every primary key, unique key and index of the table.
     */
    public function indexes(string $table): array
    {
        $sql = 'SELECT index_name AS k, non_unique AS n, column_name AS c FROM information_schema.statistics'
            . ' WHERE table_schema = DATABASE() AND table_name = ' . $this->quote($table)
            . ' ORDER BY index_name, seq_in_index';
        $found = [];
        foreach ($this->rows($sql) as $row) {
            $type = (int) $row['n'] === 0 ? TableKey::UNIQUE : TableKey::INDEX;
            $type = $row['k'] === 'PRIMARY' ? TableKey::PRIMARY : $type;
            $found[$row['k']] ??= ['table' => $table, 'name' => $row['k'], 'type' => $type];
            $found[$row['k']]['columns'][] = $row['c'];
        }

        return array_values(array_map([$this->keyMapper, 'map'], $found));
    }

    /**
     * @return TableKey[]
     */
    public function foreignKeys(): array
    {
        $sql = 'SELECT k.table_name AS t, k.constraint_name AS k, k.column_name AS c, k.referenced_table_name AS rt,'
            . ' k.referenced_column_name AS rc, r.delete_rule AS d FROM information_schema.key_column_usage k'
            . ' JOIN information_schema.referential_constraints r ON r.constraint_schema = k.table_schema'
            . ' AND r.constraint_name = k.constraint_name AND r.table_name = k.table_name'
            . ' WHERE k.table_schema = DATABASE() ORDER BY k.table_name, k.constraint_name, k.ordinal_position';
        $found = [];
        foreach ($this->rows($sql) as $row) {
            $id = $row['t'] . '.' . $row['k'];
            $found[$id] ??= ['table' => $row['t'], 'name' => $row['k'], 'type' => TableKey::FOREIGN];
            $found[$id]['parent'] = $row['rt'];
            $found[$id]['on_delete'] = $row['d'];
            $found[$id]['columns'][] = $row['c'];
            $found[$id]['parent_columns'][] = $row['rc'];
        }

        return array_values(array_map([$this->keyMapper, 'map'], $found));
    }

    /**
     * @return string[] Foreign keys, as table.name, over a column that has a character set.
     */
    public function textForeignKeys(): array
    {
        $sql = 'SELECT DISTINCT k.table_name AS t, k.constraint_name AS k FROM information_schema.key_column_usage k'
            . ' JOIN information_schema.columns c ON c.table_schema = k.table_schema'
            . ' AND c.table_name = k.table_name AND c.column_name = k.column_name'
            . ' WHERE k.table_schema = DATABASE() AND k.referenced_table_name IS NOT NULL'
            . ' AND c.character_set_name IS NOT NULL ORDER BY k.table_name, k.constraint_name';

        return array_map(static fn (array $row): string => $row['t'] . '.' . $row['k'], $this->rows($sql)->fetchAll());
    }

    /**
     * @return int Companies of a store that used company accounts.
     */
    public function countCompanies(): int
    {
        if (!$this->hasTable('company')) {
            return 0;
        }

        return (int) $this->value('SELECT COUNT(*) FROM company');
    }

    /**
     * @return int Admin roles limited to some websites or store groups.
     */
    public function countLimitedRoles(): int
    {
        if (!$this->hasTable('authorization_role') || !isset($this->columns('authorization_role')['gws_is_all'])) {
            return 0;
        }

        return (int) $this->value("SELECT COUNT(*) FROM authorization_role WHERE role_type = 'G' AND gws_is_all = 0");
    }

    /**
     * @return int Segments, and the dynamic blocks and product rules that need them.
     */
    public function countSegmentUse(): int
    {
        return $this->countRows(['magento_customersegment_segment' => '']) + $this->countDynamicBlockUse()
            + $this->countTargetRuleUse();
    }

    /**
     * @return int Related product rules.
     */
    public function countTargetRuleUse(): int
    {
        return $this->countRows(['magento_targetrule' => '']);
    }

    /**
     * @return int Dynamic blocks.
     */
    public function countDynamicBlockUse(): int
    {
        return $this->countRows(['magento_banner' => '']);
    }

    /**
     * @return int Returns, and the setting switched on.
     */
    public function countReturnUse(): int
    {
        return $this->countRows(['magento_rma' => '']) + $this->countSwitchedOn('sales/magento_rma/enabled');
    }

    /**
     * @return int Nodes of the CMS page tree.
     */
    public function countHierarchyUse(): int
    {
        return $this->countRows(['magento_versionscms_hierarchy_node' => '']);
    }

    /**
     * @return int Content updates still to come.
     */
    public function countScheduledUse(): int
    {
        return $this->countRows(['staging_update' => 'start_time > NOW()']);
    }

    /**
     * @return int Sale events.
     */
    public function countEventUse(): int
    {
        // Content that shows the events needs the module too, even while there are none.
        $named = "content LIKE '%CatalogEvent%'";

        return $this->countRows(['magento_catalogevent_event' => '', 'cms_block' => $named, 'cms_page' => $named]);
    }

    /**
     * @return int Gift registries.
     */
    public function countRegistryUse(): int
    {
        return $this->countRows(['magento_giftregistry_entity' => '']);
    }

    /**
     * @return int Wrappings and wrapped orders.
     */
    public function countWrappingUse(): int
    {
        return $this->countRows(['magento_giftwrapping' => '']);
    }

    /**
     * @return int Invitations.
     */
    public function countInvitationUse(): int
    {
        return $this->countRows(['magento_invitation' => '']);
    }

    /**
     * @return int Reminder rules.
     */
    public function countReminderUse(): int
    {
        return $this->countRows(['magento_reminder_rule' => '']);
    }

    /**
     * @return int Logged admin actions.
     */
    public function countLogUse(): int
    {
        return $this->countRows(['magento_logging_event' => '']);
    }

    /**
     * @return int Archived orders.
     */
    public function countArchiveUse(): int
    {
        return $this->countRows(['magento_sales_order_grid_archive' => '']);
    }

    /**
     * @return int Categories filled by a rule.
     */
    public function countCategoryRuleUse(): int
    {
        return $this->countRows(['visual_merchandiser_rule' => 'is_active = 1']);
    }

    /**
     * @return int Scheduled import and export jobs.
     */
    public function countScheduledJobUse(): int
    {
        return $this->countRows(['magento_scheduled_operations' => '']);
    }

    /**
     * @return int Category permission rows, and the setting switched on.
     */
    public function countCategoryPermissionUse(): int
    {
        return $this->countRows(['magento_catalogpermissions' => ''])
            + $this->countSwitchedOn('catalog/magento_catalogpermissions/enabled');
    }

    /**
     * @return int Catalogs of companies, listed products, and the setting switched on.
     */
    public function countSharedCatalogUse(): int
    {
        return $this->countRows(['shared_catalog' => 'type = 0', 'shared_catalog_product_item' => ''])
            + $this->countSwitchedOn('btob/website_configuration/sharedcatalog_active');
    }

    /**
     * @return int Purchase orders, rules, companies using them, and the setting switched on.
     */
    public function countPurchaseOrderUse(): int
    {
        $rows = ['purchase_order' => '', 'purchase_order_rule' => ''];
        $rows['purchase_order_company_config'] = 'is_purchase_order_enabled = 1';

        return $this->countRows($rows) + $this->countSwitchedOn('btob/website_configuration/purchaseorder_enabled');
    }

    /**
     * @return int Quotes, companies that may ask for them, and the setting switched on.
     */
    public function countNegotiableQuoteUse(): int
    {
        $rows = ['negotiable_quote' => '', 'negotiable_quote_company_config' => 'is_quote_enabled = 1'];

        return $this->countRows($rows) + $this->countSwitchedOn('btob/website_configuration/negotiablequote_active');
    }

    /**
     * @param array<string, string> $tables Table => condition, empty for every row. A missing table counts nothing.
     */
    private function countRows(array $tables): int
    {
        $count = 0;
        foreach ($tables as $table => $where) {
            if (!$this->hasTable($table)) {
                continue;
            }

            $sql = 'SELECT COUNT(*) FROM ' . $table . ($where === '' ? '' : ' WHERE ' . $where);
            $count += (int) $this->value($sql);
        }

        return $count;
    }

    private function countSwitchedOn(string $path): int
    {
        $where = 'path = ' . $this->quote($path) . " AND value = '1'";

        return (int) $this->value('SELECT COUNT(*) FROM core_config_data WHERE ' . $where);
    }

    /**
     * @return int Customer and address attributes added by the store.
     */
    public function countCustomerAttributes(): int
    {
        return (int) $this->value(
            'SELECT COUNT(*) FROM eav_attribute a JOIN eav_entity_type t ON t.entity_type_id = a.entity_type_id'
            . " WHERE t.entity_type_code IN ('customer', 'customer_address') AND a.is_user_defined = 1"
        );
    }

    /**
     * @return int Requisition lists, and websites that have them or quick order switched on.
     */
    public function countRequisitionListUse(): int
    {
        $count = 0;
        if ($this->hasTable('requisition_list')) {
            $count = (int) $this->value('SELECT COUNT(*) FROM requisition_list');
        }

        $paths = "'btob/website_configuration/requisition_list_active', 'btob/website_configuration/quickorder_active'";
        $where = "path IN ($paths) AND value = '1'";

        return $count + (int) $this->value('SELECT COUNT(*) FROM core_config_data WHERE ' . $where);
    }

    /**
     * @return int Companies with a credit limit or balance, and credit history.
     */
    public function countCompanyCreditUse(): int
    {
        $count = 0;
        if ($this->hasTable('company_credit')) {
            $where = 'credit_limit > 0 OR balance <> 0';
            $count += (int) $this->value('SELECT COUNT(*) FROM company_credit WHERE ' . $where);
        }

        if ($this->hasTable('company_credit_history')) {
            $count += (int) $this->value('SELECT COUNT(*) FROM company_credit_history');
        }

        return $count;
    }

    /**
     * @return int Accounts with points, exchange rates and orders paid partly with points.
     */
    public function countRewardPointUse(): int
    {
        $count = 0;
        if ($this->hasTable('magento_reward')) {
            $count += (int) $this->value('SELECT COUNT(*) FROM magento_reward WHERE points_balance > 0');
        }

        if ($this->hasTable('magento_reward_rate')) {
            $count += (int) $this->value('SELECT COUNT(*) FROM magento_reward_rate');
        }

        if ($this->hasTable('sales_order') && isset($this->columns('sales_order')['base_reward_currency_amount'])) {
            $count += (int) $this->value('SELECT COUNT(*) FROM sales_order WHERE base_reward_currency_amount > 0');
        }

        return $count;
    }

    /**
     * @return int Balances with money and orders paid partly with store credit.
     */
    public function countStoreCreditUse(): int
    {
        $count = 0;
        if ($this->hasTable('magento_customerbalance')) {
            $count += (int) $this->value('SELECT COUNT(*) FROM magento_customerbalance WHERE amount > 0');
        }

        if ($this->hasTable('sales_order') && isset($this->columns('sales_order')['base_customer_balance_amount'])) {
            $count += (int) $this->value('SELECT COUNT(*) FROM sales_order WHERE base_customer_balance_amount > 0');
        }

        return $count;
    }

    /**
     * Rows that show gift cards were really used. A generated code pool alone does not count.
     */
    public function countGiftCardUse(): int
    {
        $counts = [
            'magento_giftcardaccount' => 'SELECT COUNT(*) FROM magento_giftcardaccount',
            'magento_giftcard_amount' => 'SELECT COUNT(*) FROM magento_giftcard_amount',
            'catalog_product_entity' => "SELECT COUNT(*) FROM catalog_product_entity WHERE type_id = 'giftcard'",
        ];
        $used = 0;
        foreach ($counts as $table => $sql) {
            $used += $this->hasTable($table) ? (int) $this->value($sql) : 0;
        }

        if (isset($this->columns('sales_order')['gift_cards_amount'])) {
            $used += (int) $this->value('SELECT COUNT(*) FROM sales_order WHERE gift_cards_amount > 0');
        }

        return $used;
    }

    /**
     * @return array<int, int> Status => number of companies that have it.
     */
    public function companyStatuses(): array
    {
        $sql = 'SELECT status AS s, COUNT(*) AS n FROM company GROUP BY status ORDER BY status';
        $found = [];
        foreach ($this->rows($sql) as $row) {
            $found[(int) $row['s']] = (int) $row['n'];
        }

        return $found;
    }

    /**
     * @return int Company users who were never given a role. The administrator needs none.
     */
    public function countMembersWithoutRole(): int
    {
        if (!$this->hasTable('company_advanced_customer_entity') || !$this->hasTable('company_user_roles')) {
            return 0;
        }

        return (int) $this->value(
            'SELECT COUNT(*) FROM company_advanced_customer_entity m'
            . ' JOIN company c ON c.entity_id = m.company_id'
            . ' LEFT JOIN company_user_roles r ON r.user_id = m.customer_id'
            . ' WHERE r.user_id IS NULL AND (c.super_user_id IS NULL OR c.super_user_id <> m.customer_id)'
        );
    }

    /**
     * @return string[] Tables whose name starts so.
     */
    public function tablesStartingWith(string $prefix): array
    {
        $sql = 'SELECT table_name AS t FROM information_schema.tables WHERE table_schema = DATABASE()'
            . " AND table_type = 'BASE TABLE' AND LEFT(table_name, " . strlen($prefix) . ') = '
            . $this->quote($prefix) . ' ORDER BY table_name';

        return array_column($this->rows($sql)->fetchAll(), 't');
    }

    /**
     * Writes a setting of the default scope, or of one website.
     */
    public function saveSetting(string $path, string $value, ?int $websiteId = null): void
    {
        $scope = $websiteId === null ? 'default' : 'websites';
        $this->execute(
            'INSERT INTO core_config_data (scope, scope_id, path, value) VALUES ('
            . $this->quote($scope) . ', ' . (int) $websiteId . ', ' . $this->quote($path) . ', ' . $this->quote($value)
            . ') ON DUPLICATE KEY UPDATE value = VALUES(value)'
        );
    }

    /**
     * Takes back what an earlier run wrote for single websites.
     */
    public function removeWebsiteSettings(string $path): void
    {
        $this->execute("DELETE FROM core_config_data WHERE scope = 'websites' AND path = " . $this->quote($path));
    }

    /**
     * @return array<string, int> Website code => id.
     */
    public function websiteIds(): array
    {
        $ids = [];
        foreach ($this->rows('SELECT code, website_id FROM store_website') as $row) {
            $ids[(string) $row['code']] = (int) $row['website_id'];
        }

        return $ids;
    }

    /**
     * Order-independent digest of the rows a query returns, over the named columns.
     */
    public function digest(string $select, array $columns): string
    {
        $parts = [];
        foreach ($columns as $column) {
            $parts[] = 'COALESCE(HEX(CAST(' . $this->name($column) . " AS BINARY)), 'N')";
        }

        $sql = 'SELECT CONCAT_WS(\':\', COUNT(*), COUNT(h),'
            . ' COALESCE(SUM(CAST(CONV(LEFT(h, 15), 16, 10) AS UNSIGNED)), 0),'
            . ' COALESCE(BIT_XOR(CAST(CONV(SUBSTRING(h, 17, 15), 16, 10) AS UNSIGNED)), 0))'
            . " FROM (SELECT SHA2(CONCAT_WS(',', " . implode(', ', $parts) . '), 256) AS h FROM ('
            . $select . ') picked) hashed';

        return $this->value($sql);
    }

    /**
     * @return string[] Codes of websites no stock is assigned to. Empty without multi source inventory.
     */
    public function websitesWithoutStock(): array
    {
        if (!$this->hasTable('inventory_stock_sales_channel') || !$this->hasTable('store_website')) {
            return [];
        }

        $sql = 'SELECT w.code FROM store_website w LEFT JOIN inventory_stock_sales_channel s'
            . " ON s.type = 'website' AND s.code = w.code WHERE w.website_id > 0 AND s.code IS NULL ORDER BY w.code";

        return array_column($this->rows($sql)->fetchAll(), 'code');
    }

    /**
     * Whether a setting is switched on in any scope.
     */
    public function isSwitchedOn(string $path): bool
    {
        if (!$this->hasTable('core_config_data')) {
            return false;
        }

        return $this->value(
            "SELECT COUNT(*) FROM core_config_data WHERE value = '1' AND path = " . $this->quote($path)
        ) !== '0';
    }

    /**
     * @return int
     */
    public function customersWithSeveralWishlists(): int
    {
        if (!$this->hasTable('wishlist')) {
            return 0;
        }

        return (int) $this->value(
            'SELECT COUNT(*) FROM (SELECT customer_id FROM wishlist GROUP BY customer_id HAVING COUNT(*) > 1) x'
        );
    }

    /**
     * @return bool
     */
    public function hasConfigurableProducts(): bool
    {
        return $this->value("SELECT COUNT(*) FROM catalog_product_entity WHERE type_id = 'configurable'") !== '0';
    }
}
