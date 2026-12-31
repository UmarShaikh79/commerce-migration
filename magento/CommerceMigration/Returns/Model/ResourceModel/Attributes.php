<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\ResourceModel;

use CommerceMigration\Returns\Data\Attribute;

/**
 * The fields of a return line (reason, condition, resolution and the store's own), stored as Commerce
 * stored them: EAV attributes of the entity type rma_item.
 */
class Attributes extends Connection
{
    private const INPUTS = [
        'text' => 'varchar', 'textarea' => 'text', 'select' => 'int', 'boolean' => 'int', 'date' => 'datetime',
    ];

    /**
     * The fields that are stored as values; the fixed columns are left out.
     *
     * @return array<string, Attribute> By code.
     */
    public function all(): array
    {
        $select = $this->db()->select()
            ->from(['a' => $this->table('eav_attribute')])
            ->join(['t' => $this->table('eav_entity_type')], 't.entity_type_id = a.entity_type_id', [])
            ->join(['e' => $this->table('magento_rma_item_eav_attribute')], 'e.attribute_id = a.attribute_id')
            ->where('t.entity_type_code = ?', 'rma_item')
            ->where('a.backend_type <> ?', 'static')
            ->order('e.sort_order');
        $attributes = [];
        foreach ($this->db()->fetchAll($select) as $row) {
            $attribute = new Attribute();
            $attribute->id = (int) $row['attribute_id'];
            $attribute->code = (string) $row['attribute_code'];
            $attribute->label = (string) $row['frontend_label'];
            $attribute->input = (string) $row['frontend_input'];
            $attribute->backend = (string) $row['backend_type'];
            $attribute->required = (bool) $row['is_required'];
            $attribute->visible = (bool) $row['is_visible'];
            $attribute->sortOrder = (int) $row['sort_order'];
            $attribute->options = $this->options($attribute->id);
            $attributes[$attribute->code] = $attribute;
        }

        return $attributes;
    }

    /**
     * The values of one line.
     *
     * @param int $itemId
     * @return array<string, string> By code.
     */
    public function values(int $itemId): array
    {
        $values = [];
        foreach (['int', 'varchar', 'text', 'datetime', 'decimal'] as $type) {
            $select = $this->db()->select()
                ->from(['v' => $this->table('magento_rma_item_entity_' . $type)], [])
                ->join(['a' => $this->table('eav_attribute')], 'a.attribute_id = v.attribute_id', [])
                ->columns(['a.attribute_code', 'v.value'])
                ->where('v.entity_id = ?', $itemId);
            foreach ($this->db()->fetchPairs($select) as $code => $value) {
                $values[$code] = (string) $value;
            }
        }

        return $values;
    }

    /**
     * Stores one value of a line.
     *
     * @param int $itemId
     * @param Attribute $attribute
     * @param string $value
     * @return void
     */
    public function save(int $itemId, Attribute $attribute, string $value): void
    {
        $this->db()->insertOnDuplicate(
            $this->table('magento_rma_item_entity_' . $attribute->backend),
            ['attribute_id' => $attribute->id, 'entity_id' => $itemId, 'value' => $value],
            ['value']
        );
    }

    /**
     * Adds a field of the store's own.
     *
     * @param string $code
     * @param string $label
     * @param string $input text, textarea, select, boolean, date or image.
     * @param bool $required
     * @return void
     */
    public function add(string $code, string $label, string $input, bool $required): void
    {
        $type = $this->db()->select()
            ->from($this->table('eav_entity_type'), ['entity_type_id'])
            ->where('entity_type_code = ?', 'rma_item');
        $this->db()->insert($this->table('eav_attribute'), [
            'entity_type_id' => (int) $this->db()->fetchOne($type),
            'attribute_code' => $code,
            'frontend_label' => $label,
            'frontend_input' => $input,
            'backend_type' => self::INPUTS[$input] ?? 'varchar',
            'is_required' => (int) $required,
            'is_user_defined' => 1,
        ]);
        $id = (int) $this->db()->lastInsertId($this->table('eav_attribute'));
        $this->db()->insert(
            $this->table('magento_rma_item_eav_attribute'),
            ['attribute_id' => $id, 'is_visible' => 1, 'sort_order' => 200]
        );
        $this->db()->insert(
            $this->table('magento_rma_item_form_attribute'),
            ['form_code' => 'default', 'attribute_id' => $id]
        );
    }

    /**
     * Changes a field's label and whether it is shown and required.
     *
     * @param int $attributeId
     * @param string $label
     * @param bool $visible
     * @param bool $required
     * @return void
     */
    public function update(int $attributeId, string $label, bool $visible, bool $required): void
    {
        $this->db()->update(
            $this->table('eav_attribute'),
            ['frontend_label' => $label, 'is_required' => (int) $required],
            ['attribute_id = ?' => $attributeId]
        );
        $this->db()->update(
            $this->table('magento_rma_item_eav_attribute'),
            ['is_visible' => (int) $visible],
            ['attribute_id = ?' => $attributeId]
        );
    }

    /**
     * Adds or renames a choice.
     *
     * @param int $attributeId
     * @param int $optionId 0 for a new one.
     * @param string $label
     * @return void
     */
    public function saveOption(int $attributeId, int $optionId, string $label): void
    {
        if ($optionId === 0) {
            $this->db()->insert($this->table('eav_attribute_option'), ['attribute_id' => $attributeId]);
            $optionId = (int) $this->db()->lastInsertId($this->table('eav_attribute_option'));
        }

        $values = $this->table('eav_attribute_option_value');
        $this->db()->delete($values, ['option_id = ?' => $optionId, 'store_id = ?' => 0]);
        $this->db()->insert($values, ['option_id' => $optionId, 'store_id' => 0, 'value' => $label]);
    }

    /**
     * Removes a choice.
     *
     * @param int $attributeId
     * @param int $optionId
     * @return void
     */
    public function deleteOption(int $attributeId, int $optionId): void
    {
        $this->db()->delete(
            $this->table('eav_attribute_option'),
            ['attribute_id = ?' => $attributeId, 'option_id = ?' => $optionId]
        );
    }

    /**
     * The choices of a field.
     *
     * @param int $attributeId
     * @return array<int, string> Label per option id.
     */
    private function options(int $attributeId): array
    {
        $select = $this->db()->select()
            ->from(['o' => $this->table('eav_attribute_option')], ['option_id'])
            ->join(
                ['v' => $this->table('eav_attribute_option_value')],
                'v.option_id = o.option_id AND v.store_id = 0',
                ['value']
            )
            ->where('o.attribute_id = ?', $attributeId)
            ->order('o.sort_order');

        return $this->db()->fetchPairs($select);
    }
}
