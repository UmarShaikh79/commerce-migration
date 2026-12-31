<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Ui\DataProvider;

use CommerceMigration\GiftCard\Model\Config;
use CommerceMigration\GiftCard\Model\ResourceModel\Account\CollectionFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Ui\DataProvider\AbstractDataProvider;

/**
 * The stored card, the defaults of a new one, or what was entered before a failed save.
 */
class AccountFormDataProvider extends AbstractDataProvider
{
    public const PERSISTED = 'commerce_giftcard';

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private DataPersistorInterface $dataPersistor;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \CommerceMigration\GiftCard\Model\Config */
    private Config $config;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param RequestInterface $request
     * @param Config $config
     * @param DateTime $dateTime
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        DataPersistorInterface $dataPersistor,
        RequestInterface $request,
        Config $config,
        DateTime $dateTime,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
        $this->dataPersistor = $dataPersistor;
        $this->request = $request;
        $this->config = $config;
        $this->dateTime = $dateTime;
    }

    /**
     * Get data.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getData()
    {
        $data = $this->request->getParam($this->getRequestFieldName()) ? $this->stored() : $this->blank();

        $entered = $this->dataPersistor->get(self::PERSISTED);
        if ($entered) {
            $data[$entered['giftcardaccount_id'] ?? ''] = $entered;
            $this->dataPersistor->clear(self::PERSISTED);
        }

        return $data;
    }

    /**
     * The card being edited. The form has already filtered the collection to its id.
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function stored(): array
    {
        $data = [];
        foreach ($this->collection->getItems() as $account) {
            $data[$account->getId()] = $account->getData();
        }

        return $data;
    }

    /**
     * A new card starts active, with the redeemable and lifetime settings. No card is loaded.
     *
     * @return array<string, array<string, mixed>>
     */
    private function blank(): array
    {
        $days = $this->config->getLifetimeDays();

        return ['' => [
            'status' => '1',
            'is_redeemable' => $this->config->isRedeemableByDefault() ? '1' : '0',
            'date_expires' => $days > 0 ? $this->dateTime->gmtDate('Y-m-d', '+' . $days . ' days') : '',
        ]];
    }
}
