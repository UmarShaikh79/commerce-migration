<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper;
use Magento\Framework\Search\RequestInterface;

/**
 * Leaves hidden products out of the search query, so that counts, pages and filters are right.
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
     * For the standard search adapters.
     *
     * @param Mapper $subject
     * @param array $result
     * @param RequestInterface $request
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterBuildQuery(Mapper $subject, array $result, RequestInterface $request)
    {
        $hidden = $this->access->hiddenProductIds();
        if ($hidden !== []) {
            $result['body']['query']['bool']['must_not'][] = ['ids' => ['values' => $hidden]];
        }

        return $result;
    }

    /**
     * For ElasticSuite, where it is installed.
     *
     * @param object $subject
     * @param array $result
     * @param object $request
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterBuildSearchRequest($subject, array $result, $request)
    {
        $hidden = strpos((string) $request->getIndex(), 'catalog_product') === false
            ? []
            : $this->access->hiddenProductIds();
        if ($hidden === []) {
            return $result;
        }

        $bool = ['must_not' => [['ids' => ['values' => $hidden]]]];
        if (!empty($result['query'])) {
            $bool['must'] = [$result['query']];
        }

        $result['query'] = ['bool' => $bool];

        return $result;
    }
}
