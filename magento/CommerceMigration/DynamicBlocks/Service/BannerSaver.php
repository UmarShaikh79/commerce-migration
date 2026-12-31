<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Service;

use CommerceMigration\DynamicBlocks\Model\Config;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validation\ValidationException;
use Magento\Framework\Validator\HTML\WYSIWYGValidatorInterface;

/**
 * Checks and stores what the admin form sends.
 */
class BannerSaver
{
    /** @var Banners */
    private Banners $banners;

    /** @var WYSIWYGValidatorInterface */
    private WYSIWYGValidatorInterface $htmlValidator;

    /**
     * Constructor.
     *
     * @param Banners $banners
     * @param WYSIWYGValidatorInterface $htmlValidator
     */
    public function __construct(Banners $banners, WYSIWYGValidatorInterface $htmlValidator)
    {
        $this->banners = $banners;
        $this->htmlValidator = $htmlValidator;
    }

    /**
     * Add or change a banner.
     *
     * @param array<string,mixed> $data The form fields.
     * @return int The banner id.
     * @throws LocalizedException
     */
    public function save(array $data): int
    {
        $bannerId = (int) ($data['banner_id'] ?? 0);
        $storeId = (int) ($data['store_id'] ?? 0);
        $useDefault = $storeId !== 0 && filter_var($data['use_default'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $content = $useDefault ? '' : trim((string) ($data['content'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw new LocalizedException(__('Please enter a name.'));
        }

        if ($bannerId !== 0) {
            if ($this->banners->row($bannerId) === []) {
                throw new LocalizedException(__('This dynamic block does not exist.'));
            }
        }

        $this->checkContent($bannerId, $storeId, $content);

        $types = array_intersect((array) ($data['types'] ?? []), array_keys(Config::TYPES));
        $bannerId = $this->banners->saveRow($bannerId, [
            'name' => $name,
            'is_enabled' => (int) (bool) ($data['is_enabled'] ?? false),
            'types' => implode(',', $types) ?: null,
        ]);
        $this->banners->saveContent($bannerId, $storeId, $content);
        $this->banners->saveSegments($bannerId, $this->ids($data['segment_ids'] ?? []));
        $this->banners->saveRules(Config::MODE_CART_RULE, $bannerId, $this->ids($data['cart_rule_ids'] ?? []));
        $this->banners->saveRules(Config::MODE_CATALOG_RULE, $bannerId, $this->ids($data['catalog_rule_ids'] ?? []));

        return $bannerId;
    }

    /**
     * A changed content may hold only allowed HTML, and no block may show itself.
     *
     * @param int $bannerId
     * @param int $storeId
     * @param string $content
     * @return void
     * @throws LocalizedException
     */
    private function checkContent(int $bannerId, int $storeId, string $content): void
    {
        if ($content === '') {
            return;
        }

        preg_match_all('/banner_ids="([\d,]*)"/', $content, $shown);
        if ($bannerId !== 0) {
            if (in_array((string) $bannerId, explode(',', implode(',', $shown[1])), true)) {
                throw new LocalizedException(__('A dynamic block cannot show itself.'));
            }
        }

        $stored = $bannerId === 0 ? '' : (string) ($this->banners->contents($bannerId)[$storeId] ?? '');
        if ($content === trim($stored)) {
            return;
        }

        try {
            $this->htmlValidator->validate($content);
        } catch (ValidationException $exception) {
            throw new LocalizedException(__('Content includes restricted HTML elements. %1', $exception->getMessage()));
        }
    }

    /**
     * Ids of a multi-select.
     *
     * @param mixed $value
     * @return int[]
     */
    private function ids($value): array
    {
        return array_values(array_filter(array_map('intval', is_array($value) ? $value : [])));
    }
}
