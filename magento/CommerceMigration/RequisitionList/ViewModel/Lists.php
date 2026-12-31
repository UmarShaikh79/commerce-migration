<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\ViewModel;

use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Mapper\OptionsMapper;
use CommerceMigration\RequisitionList\Model\ResourceModel\Lists as ListTables;
use CommerceMigration\RequisitionList\Service\ProductService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the account pages show of the signed in customer's lists.
 */
class Lists implements ArgumentInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\RequisitionList\Model\ResourceModel\Lists */
    private ListTables $tables;

    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \CommerceMigration\RequisitionList\Mapper\OptionsMapper */
    private OptionsMapper $mapper;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Session $customerSession
     * @param ListTables $tables
     * @param ProductService $products
     * @param OptionsMapper $mapper
     * @param RequestInterface $request
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        Session $customerSession,
        ListTables $tables,
        ProductService $products,
        OptionsMapper $mapper,
        RequestInterface $request,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->customerSession = $customerSession;
        $this->tables = $tables;
        $this->products = $products;
        $this->mapper = $mapper;
        $this->request = $request;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * The customer's lists.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLists(): array
    {
        return $this->tables->ofCustomer((int) $this->customerSession->getCustomerId());
    }

    /**
     * The list named in the address, empty when it is not the customer's.
     *
     * @return array<string, mixed>
     */
    public function getList(): array
    {
        $listId = (int) $this->request->getParam('requisition_id');

        return $this->tables->find($listId, (int) $this->customerSession->getCustomerId());
    }

    /**
     * The items with what the store sells now. An item that cannot be bought says why.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getItems(): array
    {
        $list = $this->getList();
        if ($list === []) {
            return [];
        }

        $rows = [];
        foreach ($this->tables->items((int) $list['entity_id']) as $item) {
            $rows[] = $this->row($item);
        }

        return $rows;
    }

    /**
     * One item for the page.
     *
     * @param array<string,mixed> $item
     * @return array<string, mixed>
     */
    private function row(array $item): array
    {
        $row = [
            'item_id' => (int) $item['item_id'],
            'sku' => (string) $item['sku'],
            'qty' => (float) $item['qty'],
            'name' => '',
            'url' => '',
            'price' => '',
            'choices' => [],
            'problem' => '',
        ];
        try {
            $product = $this->products->get($row['sku']);
            $row['name'] = (string) $product->getName();
            $row['url'] = $product->isVisibleInSiteVisibility() ? (string) $product->getProductUrl() : '';
            $request = ['qty' => $row['qty']] + $this->mapper->fromText((string) $item['options']);
            $candidates = $this->products->prepare($product, $request);
        } catch (ListException $exception) {
            $row['problem'] = $exception->getMessage();

            return $row;
        }

        $chosen = $candidates[0];
        $price = (float) $chosen->getFinalPrice($row['qty']);
        $row['price'] = $price > 0 ? $this->priceCurrency->convertAndFormat($price, false) : '';
        $row['choices'] = $this->choices((array) $chosen->getTypeInstance()->getOrderOptions($chosen));

        return $row;
    }

    /**
     * The chosen options as "label: value".
     *
     * @param array<string,mixed> $options
     * @return string[]
     */
    private function choices(array $options = []): array
    {
        $texts = [];
        foreach ((array) ($options['attributes_info'] ?? []) as $option) {
            $texts[] = $option['label'] . ': ' . $option['value'];
        }

        foreach ((array) ($options['options'] ?? []) as $option) {
            $texts[] = $option['label'] . ': ' . ($option['print_value'] ?? $option['value']);
        }

        foreach ((array) ($options['bundle_options'] ?? []) as $option) {
            $titles = array_column((array) $option['value'], 'title');
            $texts[] = $option['label'] . ': ' . implode(', ', $titles);
        }

        return $texts;
    }
}
