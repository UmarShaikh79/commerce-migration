<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Service;

use CommerceMigration\RequisitionList\Data\Line;
use CommerceMigration\RequisitionList\Exception\ListException;
use Magento\Checkout\Model\Cart;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Puts lines into the shopping cart. One line that cannot be added does not stop the others.
 */
class CartService
{
    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \Magento\Checkout\Model\Cart */
    private Cart $cart;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param ProductService $products
     * @param Cart $cart
     * @param LoggerInterface $logger
     */
    public function __construct(
        ProductService $products,
        Cart $cart,
        LoggerInterface $logger
    ) {
        $this->products = $products;
        $this->cart = $cart;
        $this->logger = $logger;
    }

    /**
     * Add the lines.
     *
     * @param Line[] $lines
     * @return array{added: int, errors: string[]}
     */
    public function add(array $lines = []): array
    {
        $added = 0;
        $errors = [];
        foreach ($lines as $line) {
            try {
                $this->addLine($line);
                $added++;
            } catch (LocalizedException $exception) {
                $errors[] = $this->message($line, $exception);
            } catch (\Exception $exception) {
                $this->logger->error('Line not added to the cart: ' . $line->getSku(), ['exception' => $exception]);
                $errors[] = (string) __('%1: it could not be added.', $line->getSku());
            }
        }

        if ($added > 0) {
            $this->cart->save();
        }

        return ['added' => $added, 'errors' => $errors];
    }

    /**
     * Add one line.
     *
     * @param Line $line
     * @return void
     * @throws LocalizedException
     */
    private function addLine(Line $line): void
    {
        if ($line->getQty() <= 0) {
            throw new ListException(__('%1: enter a quantity above zero.', $line->getSku()));
        }

        $product = $this->products->get($line->getSku());
        $request = new DataObject(['qty' => $line->getQty()] + $line->getBuyRequest());
        $this->cart->addProduct($product, $request);
    }

    /**
     * The reason, with the SKU in front.
     *
     * @param Line $line
     * @param LocalizedException $exception
     * @return string
     */
    private function message(Line $line, LocalizedException $exception): string
    {
        if ($exception instanceof ListException) {
            return $exception->getMessage();
        }

        return (string) __('%1: %2', $line->getSku(), $exception->getMessage());
    }
}
