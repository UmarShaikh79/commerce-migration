<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Model\ResourceModel;

use CommerceMigration\DynamicBlocks\Model\Config;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The stored banners, their contents, segments and price rule links.
 */
class Banners
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * One banner, or an empty array.
     *
     * @param int $bannerId
     * @return array<string, mixed>
     */
    public function row(int $bannerId): array
    {
        $select = $this->db()->select()->from($this->table('magento_banner'))->where('banner_id = ?', $bannerId);

        return $this->db()->fetchRow($select) ?: [];
    }

    /**
     * Names by id.
     *
     * @return array<int, string>
     */
    public function names(): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_banner'), ['banner_id', 'name'])
            ->order('banner_id');

        return $this->db()->fetchPairs($select);
    }

    /**
     * Segment names by id, for the admin form.
     *
     * @return array<int, string>
     */
    public function segmentNames(): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_customersegment_segment'), ['segment_id', 'name'])
            ->order('name');

        return $this->db()->fetchPairs($select);
    }

    /**
     * Price rule names by id.
     *
     * @param string $kind "salesrule" or "catalogrule".
     * @return array<int, string>
     */
    public function ruleNames(string $kind): array
    {
        $select = $this->db()->select()->from($this->table($kind), ['rule_id', 'name'])->order('name');

        return $this->db()->fetchPairs($select);
    }

    /**
     * Contents by store id.
     *
     * @param int $bannerId
     * @return array<int, string>
     */
    public function contents(int $bannerId): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_banner_content'), ['store_id', 'banner_content'])
            ->where('banner_id = ?', $bannerId);

        return $this->db()->fetchPairs($select);
    }

    /**
     * Segments a banner is limited to.
     *
     * @param int $bannerId
     * @return int[]
     */
    public function segmentIds(int $bannerId): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_banner_customersegment'), 'segment_id')
            ->where('banner_id = ?', $bannerId);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Price rules a banner is linked to.
     *
     * @param string $kind
     * @param int $bannerId
     * @return int[]
     */
    public function ruleIds(string $kind, int $bannerId): array
    {
        $select = $this->db()->select()
            ->from($this->table(Config::RULE_TABLES[$kind]), 'rule_id')
            ->where('banner_id = ?', $bannerId);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Banners linked to a price rule.
     *
     * @param string $kind
     * @param int $ruleId
     * @return int[]
     */
    public function idsOfRule(string $kind, int $ruleId): array
    {
        $select = $this->db()->select()
            ->from($this->table(Config::RULE_TABLES[$kind]), 'banner_id')
            ->where('rule_id = ?', $ruleId);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Enabled banners that no price rule is linked to.
     *
     * @return int[]
     */
    public function idsWithoutRules(): array
    {
        $select = $this->enabled();
        foreach (Config::RULE_TABLES as $table) {
            $linked = $this->db()->select()->from($this->table($table), 'banner_id');
            $select->where('b.banner_id NOT IN (?)', $linked);
        }

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Enabled banners of the active rules among those applied to a cart.
     *
     * @param int[] $ruleIds
     * @return int[]
     */
    public function idsForCartRules(array $ruleIds): array
    {
        if ($ruleIds === []) {
            return [];
        }

        $select = $this->enabled()
            ->join(['l' => $this->table('magento_banner_salesrule')], 'l.banner_id = b.banner_id', [])
            ->join(['r' => $this->table('salesrule')], 'r.rule_id = l.rule_id', [])
            ->where('r.is_active = ?', 1)
            ->where('r.rule_id IN (?)', $ruleIds)
            ->group('b.banner_id');

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Enabled banners of catalog rules for a website and customer group.
     *
     * @param int $websiteId
     * @param int $customerGroupId
     * @return int[]
     */
    public function idsForCatalogRules(int $websiteId, int $customerGroupId): array
    {
        $select = $this->enabled()
            ->join(['l' => $this->table('magento_banner_catalogrule')], 'l.banner_id = b.banner_id', [])
            ->join(['g' => $this->table('catalogrule_group_website')], 'g.rule_id = l.rule_id', [])
            ->where('g.website_id = ?', $websiteId)
            ->where('g.customer_group_id = ?', $customerGroupId)
            ->group('b.banner_id');

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Banners of the catalog rules that price one product today.
     *
     * @param int[] $ruleIds
     * @return int[]
     */
    public function idsOfCatalogRules(array $ruleIds): array
    {
        if ($ruleIds === []) {
            return [];
        }

        $select = $this->db()->select()
            ->from($this->table('magento_banner_catalogrule'), 'banner_id')
            ->where('rule_id IN (?)', $ruleIds);

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Every enabled banner linked to any price rule of a kind, or every enabled banner.
     *
     * @param string $kind Empty for every banner.
     * @return int[]
     */
    public function idsOfKind(string $kind): array
    {
        $select = $this->enabled();
        if ($kind !== '') {
            $select->join(['l' => $this->table(Config::RULE_TABLES[$kind])], 'l.banner_id = b.banner_id', [])
                ->group('b.banner_id');
        }

        return array_map('intval', $this->db()->fetchCol($select));
    }

    /**
     * Content of each banner the segments may see: that of the store, otherwise the default.
     *
     * @param int[] $ids
     * @param int $storeId
     * @param int[] $segmentIds
     * @return array<int, string> Banners without content are left out.
     */
    public function visibleContents(array $ids, int $storeId, array $segmentIds): array
    {
        if ($ids === []) {
            return [];
        }

        $limited = $this->db()->select()->from($this->table('magento_banner_customersegment'), 'banner_id');
        $allowed = 'banner_id NOT IN (' . $limited . ')';
        if ($segmentIds !== []) {
            $mine = (clone $limited)->where('segment_id IN (?)', $segmentIds);
            $allowed .= ' OR banner_id IN (' . $mine . ')';
        }

        $select = $this->db()->select()
            ->from($this->table('magento_banner_content'), ['banner_id', 'banner_content'])
            ->where('banner_id IN (?)', $ids)
            ->where('store_id IN (?)', [0, $storeId])
            ->where($allowed)
            ->order(['banner_id', 'store_id']);

        $contents = [];
        foreach ($this->db()->fetchAll($select) as $row) {
            $contents[(int) $row['banner_id']] = (string) $row['banner_content'];
        }

        return array_filter($contents, 'strlen');
    }

    /**
     * Types of each banner that has some.
     *
     * @param int[] $ids
     * @return array<int, string[]>
     */
    public function types(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $select = $this->db()->select()
            ->from($this->table('magento_banner'), ['banner_id', 'types'])
            ->where('banner_id IN (?)', $ids)
            ->where("types <> ''");

        return array_map(static fn ($types) => explode(',', (string) $types), $this->db()->fetchPairs($select));
    }

    /**
     * Add or change the banner itself.
     *
     * @param int $bannerId Zero for a new one.
     * @param array<string,mixed> $row
     * @return int The banner id.
     */
    public function saveRow(int $bannerId, array $row): int
    {
        $table = $this->table('magento_banner');
        if ($bannerId === 0) {
            $this->db()->insert($table, $row);

            return (int) $this->db()->lastInsertId($table);
        }

        $this->db()->update($table, $row, ['banner_id = ?' => $bannerId]);

        return $bannerId;
    }

    /**
     * Keep the content of a store, or remove it when empty.
     *
     * @param int $bannerId
     * @param int $storeId
     * @param string $content
     * @return void
     */
    public function saveContent(int $bannerId, int $storeId, string $content): void
    {
        $table = $this->table('magento_banner_content');
        if ($content === '') {
            $this->db()->delete($table, ['banner_id = ?' => $bannerId, 'store_id = ?' => $storeId]);

            return;
        }

        $row = ['banner_id' => $bannerId, 'store_id' => $storeId, 'banner_content' => $content];
        $this->db()->insertOnDuplicate($table, $row, ['banner_content']);
    }

    /**
     * Replace the segments of a banner.
     *
     * @param int $bannerId
     * @param int[] $segmentIds
     * @return void
     */
    public function saveSegments(int $bannerId, array $segmentIds): void
    {
        $table = $this->table('magento_banner_customersegment');
        $this->replace($table, 'banner_id', $bannerId, 'segment_id', $segmentIds);
    }

    /**
     * Replace the price rules of a banner.
     *
     * @param string $kind
     * @param int $bannerId
     * @param int[] $ruleIds
     * @return void
     */
    public function saveRules(string $kind, int $bannerId, array $ruleIds): void
    {
        $this->replace($this->table(Config::RULE_TABLES[$kind]), 'banner_id', $bannerId, 'rule_id', $ruleIds);
    }

    /**
     * Replace the banners of a price rule.
     *
     * @param string $kind
     * @param int $ruleId
     * @param int[] $bannerIds
     * @return void
     */
    public function saveRuleBanners(string $kind, int $ruleId, array $bannerIds): void
    {
        $this->replace($this->table(Config::RULE_TABLES[$kind]), 'rule_id', $ruleId, 'banner_id', $bannerIds);
    }

    /**
     * Remove banners.
     *
     * @param int[] $bannerIds
     * @return void
     */
    public function delete(array $bannerIds): void
    {
        $this->db()->delete($this->table('magento_banner'), ['banner_id IN (?)' => $bannerIds ?: [0]]);
    }

    /**
     * Replace the linked ids of one owner.
     *
     * @param string $table
     * @param string $ownerColumn
     * @param int $ownerId
     * @param string $column
     * @param int[] $ids
     * @return void
     */
    private function replace(string $table, string $ownerColumn, int $ownerId, string $column, array $ids): void
    {
        $this->db()->delete($table, [$ownerColumn . ' = ?' => $ownerId]);
        $rows = array_map(
            static fn ($id) => [$ownerColumn => $ownerId, $column => (int) $id],
            array_values(array_unique(array_filter($ids)))
        );
        if ($rows !== []) {
            $this->db()->insertMultiple($table, $rows);
        }
    }

    /**
     * Ids of enabled banners.
     *
     * @return Select
     */
    private function enabled(): Select
    {
        return $this->db()->select()
            ->from(['b' => $this->table('magento_banner')], 'banner_id')
            ->where('b.is_enabled = ?', 1)
            ->order('b.banner_id');
    }

    /**
     * The database.
     *
     * @return AdapterInterface
     */
    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * Table name with the prefix of the store.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
