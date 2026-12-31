<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Resolver;

use CommerceMigration\CompanyCredit\Api\MyCreditInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The credit of the company of the signed in customer.
 */
class Credit implements ResolverInterface
{
    /** @var \CommerceMigration\CompanyCredit\Api\MyCreditInterface */
    private MyCreditInterface $mine;

    /**
     * Constructor.
     *
     * @param MyCreditInterface $mine
     */
    public function __construct(
        MyCreditInterface $mine
    ) {
        $this->mine = $mine;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!$context->getUserId()) {
            return null;
        }

        try {
            $credit = $this->mine->get((int) $context->getUserId());
        } catch (LocalizedException $exception) {
            return null;
        }

        $money = static fn (float $amount) => ['value' => $amount, 'currency' => $credit->getCurrencyCode()];

        return [
            'credit_limit' => $money($credit->getCreditLimit()),
            'outstanding_balance' => $money($credit->getBalance()),
            'available_credit' => $money($credit->getAvailableCredit()),
        ];
    }
}
