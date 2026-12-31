<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\ResourceModel\MethodChoice;

/**
 * The method fields of the admin company form.
 */
class MethodSettings
{
    private const KINDS = ['payment', 'shipping'];

    /** @var MethodChoice */
    private MethodChoice $choices;

    /**
     * Constructor.
     *
     * @param MethodChoice $choices
     */
    public function __construct(
        MethodChoice $choices
    ) {
        $this->choices = $choices;
    }

    /**
     * Save the method settings.
     *
     * @param int $companyId
     * @param array $post
     * @return void
     */
    public function save(int $companyId, array $post): void
    {
        foreach (self::KINDS as $kind) {
            if (!isset($post['applicable_' . $kind . '_method'])) {
                continue;
            }

            $this->choices->save(
                $kind,
                $companyId,
                (int) $post['applicable_' . $kind . '_method'],
                array_filter((array) ($post['available_' . $kind . '_methods'] ?? []), 'is_string'),
                (bool) (int) ($post['use_config_' . $kind] ?? 0)
            );
        }
    }

    /**
     * Values the method settings.
     *
     * @param int $companyId
     * @return array<string, mixed> Form values.
     */
    public function values(int $companyId): array
    {
        $values = [];
        foreach (self::KINDS as $kind) {
            $row = $this->choices->find($kind, $companyId);
            $methods = (string) ($row['available_' . $kind . '_methods'] ?? '');
            $values['applicable_' . $kind . '_method'] = (string) ($row['applicable_' . $kind . '_method'] ?? 0);
            $values['available_' . $kind . '_methods'] = array_values(array_filter(explode(',', $methods)));
            $values['use_config_' . $kind] = (string) ($row['use_config_settings'] ?? ($row === [] ? 1 : 0));
        }

        return $values;
    }
}
