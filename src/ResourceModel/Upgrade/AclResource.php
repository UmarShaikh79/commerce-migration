<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Reads and adds rows of admin role permissions.
 */
class AclResource
{
    private ConvertDatabase $database;

    public function __construct(ConvertDatabase $database)
    {
        $this->database = $database;
    }

    /**
     * Gives each role one row for the resource: allow only when every source the role has a row for allows, so
     * nobody gets more than before. A role that already has a row for it keeps that row.
     *
     * @param string $resource
     * @param string[] $sources
     * @return int Rows added.
     */
    public function grant(string $resource, array $sources): int
    {
        if (!$this->database->hasTable('authorization_rule')) {
            return 0;
        }

        $list = implode(', ', array_map([$this->database, 'quote'], $sources));
        $ours = $this->database->quote($resource);

        return $this->database->execute(
            'INSERT INTO authorization_rule (role_id, resource_id, permission)'
            . " SELECT s.role_id, $ours, IF(SUM(s.permission <> 'allow') = 0, 'allow', 'deny')"
            . " FROM authorization_rule s WHERE s.resource_id IN ($list) AND NOT EXISTS"
            . ' (SELECT 1 FROM (SELECT role_id FROM authorization_rule WHERE resource_id = ' . $ours . ') h'
            . ' WHERE h.role_id = s.role_id) GROUP BY s.role_id'
        );
    }

    /**
     * @return string[] Permissions of Commerce modules that at least one role is allowed.
     * @param string[] $modules Names such as Magento_Company.
     */
    public function allowed(array $modules): array
    {
        if (!$this->database->hasTable('authorization_rule') || $modules === []) {
            return [];
        }

        $list = implode(', ', array_map([$this->database, 'quote'], $modules));
        $sql = "SELECT DISTINCT resource_id FROM authorization_rule WHERE permission = 'allow'"
            . " AND SUBSTRING_INDEX(resource_id, '::', 1) IN ($list) ORDER BY resource_id";

        return $this->database->rows($sql)->fetchAll(\PDO::FETCH_COLUMN);
    }
}
