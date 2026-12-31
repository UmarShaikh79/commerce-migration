<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper;
use Magento\Framework\Search\RequestInterface;

/**
 * The search finds the catalog's products only, so its counts and filters are right too.
 */
class FilterSearch
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Runs after buildQuery().
     *
     * @param Mapper $subject
     * @param array<string,mixed> $result
     * @param RequestInterface $request
     * @return array<string, mixed>
     */
    public function afterBuildQuery(Mapper $subject, array $result, RequestInterface $request)
    {
        $ids = $this->access->searchableIds();
        if ($ids !== null) {
            $result['body']['query']['bool']['filter'][] = ['ids' => ['values' => $ids]];
        }

        return $result;
    }

    /**
     * For ElasticSuite, where it is installed.
     *
     * @param object $subject
     * @param array<string,mixed> $result
     * @param \Magento\Framework\Search\RequestInterface|object $request
     * @return array<string, mixed>
     */
    public function afterBuildSearchRequest($subject, array $result, $request)
    {
        $ids = strpos((string) $request->getIndex(), 'catalog_product') === false
            ? null
            : $this->access->searchableIds();
        if ($ids === null) {
            return $result;
        }
        $bool = ['filter' => [['ids' => ['values' => $ids]]]];
        if (!empty($result['query'])) {
            $bool['must'] = [$result['query']];
        }
        $result['query'] = ['bool' => $bool];

        return $result;
    }
}
