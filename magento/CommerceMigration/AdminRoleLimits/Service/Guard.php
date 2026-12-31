<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record;

/**
 * Decides whether one request of a limited admin goes through.
 */
class Guard
{
    /** @var \CommerceMigration\AdminRoleLimits\Service\AccessRule */
    private AccessRule $rule;

    /** @var \CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record */
    private Record $records;

    /** @var CatalogScope */
    private CatalogScope $catalog;

    /**
     * Constructor.
     *
     * @param AccessRule $rule
     * @param Record $records
     * @param CatalogScope $catalog
     */
    public function __construct(
        AccessRule $rule,
        Record $records,
        CatalogScope $catalog
    ) {
        $this->rule = $rule;
        $this->records = $records;
        $this->catalog = $catalog;
    }

    /**
     * Every record named in the request has to be within reach, not only the one the page is about.
     *
     * @param Scope $scope
     * @param string $action
     * @param array<string,mixed> $params
     * @return bool
     */
    public function allows(Scope $scope, string $action, array $params = []): bool
    {
        if (!$scope->isLimited()) {
            return true;
        }

        $action = strtolower($action);
        if ($this->rule->isOpen($action, (string) ($params['namespace'] ?? ''))) {
            return true;
        }

        if ($this->rule->isProduct($action)) {
            $productId = (int) ($params['id'] ?? 0);

            return $productId === 0 || $this->catalog->seesProduct($scope, $productId);
        }

        if ($this->rule->isCategory($action)) {
            return $this->allowsCategory($scope, $params);
        }

        if ($this->rule->isReport($action)) {
            return $this->allowsReport($scope, $params);
        }

        $param = $this->rule->recordParam($action);
        if ($param === '') {
            return false;
        }

        if (empty($params[$param])) {
            return false;
        }

        foreach (['order_id', 'invoice_id', 'shipment_id', 'creditmemo_id', $param] as $name) {
            if (empty($params[$name])) {
                continue;
            }

            if ($this->isWithin($scope, $name, (int) $params[$name])) {
                continue;
            }

            return false;
        }

        return true;
    }

    /**
     * Whether one record is within reach.
     *
     * @param Scope $scope
     * @param string $param
     * @param int $id
     * @return bool
     */
    private function isWithin(Scope $scope, string $param, int $id): bool
    {
        $place = $this->records->place($param, $id);
        if ($place === null) {
            return false;
        }

        return $param === 'id' ? $scope->hasWebsite($place) : $scope->hasStore($place);
    }

    /**
     * Every category the request names must be reached by the role.
     *
     * @param Scope $scope
     * @param array<string,mixed> $params
     * @return bool
     */
    private function allowsCategory(Scope $scope, array $params): bool
    {
        foreach (['id', 'entity_id', 'parent', 'pid', 'aid'] as $name) {
            $categoryId = (int) ($params[$name] ?? 0);
            if ($categoryId <= 1) {
                continue;
            }

            if ($this->catalog->seesCategory($scope, $categoryId)) {
                continue;
            }

            return false;
        }

        return true;
    }

    /**
     * A report must be asked for one website or store view of the role.
     *
     * @param Scope $scope
     * @param array<string,mixed> $params
     * @return bool
     */
    private function allowsReport(Scope $scope, array $params): bool
    {
        if (!empty($params['store_ids'])) {
            return false;
        }

        if (!empty($params['group'])) {
            return false;
        }

        if (!empty($params['store'])) {
            return $scope->hasStore((int) $params['store']);
        }

        return !empty($params['website']) && $scope->hasWebsite((int) $params['website']);
    }
}
