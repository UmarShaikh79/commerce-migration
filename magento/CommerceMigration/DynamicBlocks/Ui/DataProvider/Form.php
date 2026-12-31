<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Ui\DataProvider;

use CommerceMigration\DynamicBlocks\Model\Config;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Grid\Collection;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Grid\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

/**
 * Fills the admin form, with the content of the store view being edited.
 */
class Form extends AbstractDataProvider
{
    /** @var Banners */
    private Banners $banners;

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collections
     * @param Banners $banners
     * @param RequestInterface $request
     * @param array<mixed> $meta
     * @param array<mixed> $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collections,
        Banners $banners,
        RequestInterface $request,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collections->create();
        $this->banners = $banners;
        $this->request = $request;
    }

    /**
     * @inheritdoc
     */
    public function getData()
    {
        $bannerId = (int) $this->request->getParam($this->getRequestFieldName());
        $storeId = (int) $this->request->getParam('store');
        $row = $bannerId ? $this->banners->row($bannerId) : [];
        if ($row === []) {
            return ['' => ['is_enabled' => '1', 'store_id' => $storeId]];
        }

        $contents = $this->banners->contents($bannerId);

        return [$bannerId => [
            'banner_id' => $bannerId,
            'name' => $row['name'],
            'is_enabled' => (string) $row['is_enabled'],
            'types' => $row['types'] ? explode(',', (string) $row['types']) : [],
            'store_id' => $storeId,
            'use_default' => $storeId && !isset($contents[$storeId]) ? '1' : '0',
            'content' => $contents[$storeId] ?? $contents[0] ?? '',
            'segment_ids' => array_map('strval', $this->banners->segmentIds($bannerId)),
            'cart_rule_ids' => $this->ruleIds(Config::MODE_CART_RULE, $bannerId),
            'catalog_rule_ids' => $this->ruleIds(Config::MODE_CATALOG_RULE, $bannerId),
        ]];
    }

    /**
     * @inheritdoc
     */
    public function getMeta()
    {
        $meta = parent::getMeta();
        $isStore = (bool) $this->request->getParam('store');
        $meta['content_fieldset']['children']['use_default']['arguments']['data']['config']['visible'] = $isStore;

        return $meta;
    }

    /**
     * Linked rules as the multi-select wants them.
     *
     * @param string $kind
     * @param int $bannerId
     * @return string[]
     */
    private function ruleIds(string $kind, int $bannerId): array
    {
        return array_map('strval', $this->banners->ruleIds($kind, $bannerId));
    }
}
