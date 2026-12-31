<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\ViewModel;

use CommerceMigration\CategoryRules\Model\ResourceModel\Rules;
use CommerceMigration\CategoryRules\Service\ApplyService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\CategoryRules\Model\ResourceModel\Rules */
    private Rules $rules;

    /** @var \CommerceMigration\CategoryRules\Service\ApplyService */
    private ApplyService $service;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param Rules $rules
     * @param ApplyService $service
     * @param RequestInterface $request
     */
    public function __construct(
        Rules $rules,
        ApplyService $service,
        RequestInterface $request
    ) {
        $this->rules = $rules;
        $this->service = $service;
        $this->request = $request;
    }

    /**
     * Get rules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRules(): array
    {
        return $this->rules->all();
    }

    /**
     * What applying the rule asked for in the address would do.
     *
     * @return string
     */
    public function getPreview(): string
    {
        $ruleId = (int) $this->request->getParam('preview');
        foreach ($this->rules->all() as $rule) {
            if ((int) $rule['rule_id'] !== $ruleId) {
                continue;
            }

            try {
                $plan = $this->service->plan($rule);
            } catch (\Exception $exception) {
                return $exception->getMessage();
            }

            if ($plan['match'] === 0) {
                return (string) __('Category %1: no product matches, so it is left as it is.', $rule['category_id']);
            }

            return (string) __(
                'Category %1: %2 products match, %3 to add, %4 to remove.',
                $rule['category_id'],
                $plan['match'],
                count($plan['add']),
                count($plan['remove'])
            );
        }

        return '';
    }
}
