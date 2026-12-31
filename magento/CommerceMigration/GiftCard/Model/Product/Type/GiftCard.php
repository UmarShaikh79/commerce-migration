<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Product\Type;

use CommerceMigration\GiftCard\Data\Purchase;
use CommerceMigration\GiftCard\Exception\PurchaseException;
use CommerceMigration\GiftCard\Mapper\PurchaseMapper;
use CommerceMigration\GiftCard\Model\ProductSettings;
use CommerceMigration\GiftCard\Model\Source\CardType;
use CommerceMigration\GiftCard\Validator\PurchaseValidator;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\AbstractType;
use Magento\Framework\DataObject;

/**
 * The gift card product type.
 */
class GiftCard extends AbstractType
{
    public const CODE = 'giftcard';
    public const AMOUNT = 'giftcard_amount';
    public const CREATED = 'giftcard_created_codes';
    public const LABELS = [
        'giftcard_sender_name' => 'Sender Name',
        'giftcard_sender_email' => 'Sender Email',
        'giftcard_recipient_name' => 'Recipient Name',
        'giftcard_recipient_email' => 'Recipient Email',
        'giftcard_message' => 'Message',
    ];

    /** @var ProductSettings */
    private ProductSettings $settings;

    /** @var PurchaseMapper */
    private PurchaseMapper $mapper;

    /** @var PurchaseValidator */
    private PurchaseValidator $validator;

    /**
     * Constructor.
     *
     * @param \Magento\Catalog\Model\Product\Option $catalogProductOption
     * @param \Magento\Eav\Model\Config $eavConfig
     * @param \Magento\Catalog\Model\Product\Type $catalogProductType
     * @param \Magento\Framework\Event\ManagerInterface $eventManager
     * @param \Magento\MediaStorage\Helper\File\Storage\Database $fileStorageDb
     * @param \Magento\Framework\Filesystem $filesystem
     * @param \Magento\Framework\Registry $coreRegistry
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Magento\Catalog\Api\ProductRepositoryInterface $productRepository
     * @param ProductSettings $settings
     * @param PurchaseMapper $mapper
     * @param PurchaseValidator $validator
     * @param \Magento\Framework\Serialize\Serializer\Json|null $serializer
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        \Magento\Catalog\Model\Product\Option $catalogProductOption,
        \Magento\Eav\Model\Config $eavConfig,
        \Magento\Catalog\Model\Product\Type $catalogProductType,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Magento\MediaStorage\Helper\File\Storage\Database $fileStorageDb,
        \Magento\Framework\Filesystem $filesystem,
        \Magento\Framework\Registry $coreRegistry,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        ProductSettings $settings,
        PurchaseMapper $mapper,
        PurchaseValidator $validator,
        ?\Magento\Framework\Serialize\Serializer\Json $serializer = null
    ) {
        parent::__construct(
            $catalogProductOption,
            $eavConfig,
            $catalogProductType,
            $eventManager,
            $fileStorageDb,
            $filesystem,
            $coreRegistry,
            $logger,
            $productRepository,
            $serializer
        );
        $this->settings = $settings;
        $this->mapper = $mapper;
        $this->validator = $validator;
    }

    /**
     * What the customer chose, for the form that edits a line of the cart or the wishlist.
     *
     * @param Product $product
     * @param DataObject $buyRequest
     * @return array<string, mixed>
     */
    public function processBuyRequest($product, $buyRequest)
    {
        $fields = [
            self::AMOUNT,
            'custom_giftcard_amount',
            'giftcard_sender_name',
            'giftcard_sender_email',
            'giftcard_recipient_name',
            'giftcard_recipient_email',
            'giftcard_message',
        ];

        return array_intersect_key((array) $buyRequest->getData(), array_flip($fields));
    }

    /**
     * Only a virtual card needs no shipping.
     *
     * @param Product $product
     * @return bool
     */
    public function isVirtual($product)
    {
        return $this->settings->type($product) === CardType::VIRTUAL;
    }

    /**
     * Tells whether it has weight.
     *
     * @return bool
     */
    public function hasWeight()
    {
        return true;
    }

    /**
     * The buyer always has something to fill in.
     *
     * @param Product $product
     * @return bool
     */
    public function hasRequiredOptions($product)
    {
        return true;
    }

    /**
     * Tells whether it can configure.
     *
     * @param Product $product
     * @return bool
     */
    public function canConfigure($product)
    {
        return true;
    }

    /**
     * Get order options.
     *
     * @param Product $product
     * @return array<string, mixed>
     */
    public function getOrderOptions($product)
    {
        $options = parent::getOrderOptions($product);
        $keys = array_merge(Purchase::KEYS, [
            'giftcard_type',
            'giftcard_is_redeemable',
            'giftcard_lifetime',
            'giftcard_email_template',
        ]);
        foreach ($keys as $key) {
            $option = $product->getCustomOption($key);
            if ($option) {
                $options[$key] = $option->getValue();
            }
        }

        foreach (self::LABELS as $key => $label) {
            if ((string) ($options[$key] ?? '') !== '') {
                $options['additional_options'][] = ['label' => (string) __($label), 'value' => $options[$key]];
            }
        }

        return $options;
    }

    /**
     * Delete type specific data.
     *
     * @param Product $product
     * @return void
     */
    public function deleteTypeSpecificData(Product $product)
    {
        // The amounts go with the product through the foreign key of their table.
    }

    /**
     * Prepare product.
     *
     * @param DataObject $buyRequest
     * @param Product $product
     * @param string $processMode
     * @return array<int, Product>|string
     */
    protected function _prepareProduct(DataObject $buyRequest, $product, $processMode)
    {
        $products = parent::_prepareProduct($buyRequest, $product, $processMode);
        if (is_string($products)) {
            return $products;
        }

        $purchase = $this->mapper->map($buyRequest);
        try {
            $amount = $this->validator->validate($product, $purchase);
        } catch (PurchaseException $exception) {
            return $this->_isStrictProcessMode($processMode) ? $exception->getMessage() : $products;
        }

        $values = [
            self::AMOUNT => $amount,
            'giftcard_type' => $this->settings->type($product),
            'giftcard_is_redeemable' => (int) $this->settings->isRedeemable($product),
            'giftcard_lifetime' => $this->settings->lifetime($product),
            'giftcard_email_template' => $this->settings->emailTemplate($product),
        ];
        foreach (Purchase::KEYS as $key) {
            if ($key !== self::AMOUNT) {
                $values[$key] = $purchase->text($key);
            }
        }

        if (!$this->settings->isMessageAllowed($product)) {
            $values['giftcard_message'] = '';
        }

        foreach ($values as $key => $value) {
            $product->addCustomOption($key, $value, $product);
        }

        return $products;
    }

    /**
     * The buyer has to say who the card is for, so it cannot go to the cart from a product list.
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return $this
     */
    public function beforeSave($product)
    {
        parent::beforeSave($product);
        $product->setTypeHasOptions(true);
        $product->setTypeHasRequiredOptions(true);

        return $this;
    }
}
