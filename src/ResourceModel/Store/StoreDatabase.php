<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Store;

/**
 * Read only queries about what a store holds.
 */
class StoreDatabase
{
    private \PDO $connection;

    /**
     * @param \PDO $connection
     */
    public function __construct(\PDO $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @param string $pattern Table name; a trailing * matches any ending.
     * @return string[]
     */
    public function tablesMatching(string $pattern): array
    {
        $like = str_replace(['_', '*'], ['\_', '%'], $pattern);
        $sql = 'SELECT table_name FROM information_schema.tables'
            . " WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND table_name LIKE ?";

        return $this->column($sql, [$like]);
    }

    /**
     * @param string $table A name returned by tablesMatching.
     * @return int
     */
    public function rowCount(string $table): int
    {
        return (int) $this->column('SELECT COUNT(*) FROM `' . str_replace('`', '', $table) . '`')[0];
    }

    /**
     * @param string $table
     * @param string $column Empty counts every row.
     * @param string|null $equals Without it, the column must be above zero.
     * @return int Zero when the table or column is not there.
     */
    public function usedRows(string $table, string $column, ?string $equals): int
    {
        if (!$this->hasColumn($table, $column)) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) FROM `' . str_replace('`', '', $table) . '`';
        if ($column === '') {
            return (int) $this->column($sql)[0];
        }

        $sql .= ' WHERE `' . str_replace('`', '', $column) . '`';

        return (int) ($equals === null
            ? $this->column($sql . ' > 0')[0]
            : $this->column($sql . ' = ?', [$equals])[0]);
    }

    /**
     * @param string $path
     * @return bool True when the setting is switched on in any scope.
     */
    public function isSettingOn(string $path): bool
    {
        return (int) $this->column("SELECT COUNT(*) FROM core_config_data WHERE path = ? AND value = '1'", [$path])[0]
            > 0;
    }

    /**
     * @return int Attributes the store added to customers and their addresses.
     */
    public function customerAttributeCount(): int
    {
        $sql = 'SELECT COUNT(*) FROM eav_attribute a JOIN eav_entity_type t ON t.entity_type_id = a.entity_type_id'
            . " WHERE t.entity_type_code IN ('customer', 'customer_address') AND a.is_user_defined = 1";

        return (int) $this->column($sql)[0];
    }

    private function hasColumn(string $table, string $column): bool
    {
        $sql = 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?';
        if ($column === '') {
            return (int) $this->column($sql, [$table])[0] > 0;
        }

        return (int) $this->column($sql . ' AND column_name = ?', [$table, $column])[0] > 0;
    }

    /**
     * @return int Admin roles limited to some websites or stores.
     */
    public function restrictedRoleCount(): int
    {
        $sql = 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()'
            . " AND table_name = 'authorization_role' AND column_name = 'gws_is_all'";
        if ((int) $this->column($sql)[0] === 0) {
            return 0;
        }

        return (int) $this->column('SELECT COUNT(*) FROM authorization_role WHERE gws_is_all = 0')[0];
    }

    /**
     * @return string[] Indexers that are not up to date.
     */
    public function invalidIndexers(): array
    {
        return $this->column("SELECT indexer_id FROM indexer_state WHERE status <> 'valid' ORDER BY indexer_id");
    }

    /**
     * @return array<int, string> Website id => number of price index rows.
     */
    public function priceRows(): array
    {
        $sql = 'SELECT website_id, COUNT(*) FROM catalog_product_index_price GROUP BY website_id ORDER BY 1';

        return $this->connection->query($sql)->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    /**
     * @return string[] Class names product and customer attributes point at.
     */
    public function attributeClasses(): array
    {
        $names = [];
        foreach (['source_model', 'backend_model', 'frontend_model', 'attribute_model'] as $column) {
            $sql = "SELECT DISTINCT $column FROM eav_attribute WHERE $column <> ''";
            array_push($names, ...$this->column($sql));
        }

        return $names;
    }

    /**
     * @return string[] Content of active CMS blocks and pages that place a block or widget.
     */
    public function contentWithBlocks(): array
    {
        $contents = [];
        foreach (['cms_block', 'cms_page'] as $table) {
            $sql = "SELECT content FROM $table WHERE is_active = 1"
                . " AND (content LIKE '%{{block %' OR content LIKE '%{{widget %')";
            array_push($contents, ...$this->column($sql));
        }

        return $contents;
    }

    /**
     * @return string[] Paths of one category with products, one product and the home page.
     */
    public function samplePaths(): array
    {
        $category = 'SELECT u.request_path FROM url_rewrite u'
            . ' JOIN catalog_category_product c ON c.category_id = u.entity_id'
            . " WHERE u.entity_type = 'category' AND u.redirect_type = 0"
            . ' GROUP BY u.request_path ORDER BY COUNT(*) DESC, u.request_path LIMIT 1';
        // In a category index means enabled, visible and assigned to the first store.
        $product = 'SELECT u.request_path FROM url_rewrite u'
            . ' JOIN catalog_category_product_index_store1 x ON x.product_id = u.entity_id AND x.visibility IN (2, 4)'
            . ' JOIN catalog_product_index_price i ON i.entity_id = u.entity_id AND i.min_price > 0'
            . " WHERE u.entity_type = 'product' AND u.store_id = 1 AND u.redirect_type = 0 AND u.metadata IS NULL"
            . ' LIMIT 1';

        return ['', ...$this->column($category), ...$this->column($product)];
    }

    private function column(string $sql, array $parameters = []): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }
}
