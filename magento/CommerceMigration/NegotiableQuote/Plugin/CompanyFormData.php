<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Plugin;

use CommerceMigration\Company\Ui\DataProvider\CompanyFormDataProvider;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;

/**
 * Shows on the company form whether the company may ask for quotes.
 */
class CompanyFormData
{
    /** @var Quotes */
    private Quotes $quotes;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     */
    public function __construct(
        Quotes $quotes
    ) {
        $this->quotes = $quotes;
    }

    /**
     * Runs after getData().
     *
     * @param CompanyFormDataProvider $subject
     * @param array<int|string,array<string,mixed>> $result
     * @return array<int|string, array<string, mixed>>
     */
    public function afterGetData(CompanyFormDataProvider $subject, $result)
    {
        foreach ($result as $companyId => &$values) {
            if (array_key_exists('is_quote_enabled', $values)) {
                continue;
            }

            $values['is_quote_enabled'] = (int) $this->quotes->isCompanyEnabled((int) $companyId);
        }

        return $result;
    }
}
