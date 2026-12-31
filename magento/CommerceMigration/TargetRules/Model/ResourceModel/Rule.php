<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The rule table and the segments each rule is limited to.
 */
class Rule extends AbstractDb
{
    private const SEGMENTS = 'magento_targetrule_customersegment';

    /**
     * Set up the table.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_targetrule', 'rule_id');
    }

    /**
     * Rules of one list that a segment may see, highest priority first.
     *
     * Segment 0 stands for everyone: the rules that name no segment.
     *
     * @param int $type
     * @param int $segmentId
     * @return int[]
     */
    public function activeIds(int $type, int $segmentId): array
    {
        $connection = $this->getConnection();
        $limited = $connection->select()->from($this->getTable(self::SEGMENTS), 'rule_id');
        $select = $connection->select()
            ->from($this->getMainTable(), 'rule_id')
            ->where('is_active = ?', 1)
            ->where('apply_to = ?', $type)
            ->order(['sort_order', 'rule_id']);
        if ($segmentId === 0) {
            $select->where('rule_id NOT IN (?)', $limited);

            return array_map('intval', $connection->fetchCol($select));
        }

        $select->where('rule_id IN (?)', $limited->where('segment_id = ?', $segmentId));

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * The segments of a rule.
     *
     * @param int $ruleId
     * @return int[]
     */
    public function segmentIds(int $ruleId): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::SEGMENTS), 'segment_id')
            ->where('rule_id = ?', $ruleId);

        return array_map('intval', $this->getConnection()->fetchCol($select));
    }

    /**
     * Store the chosen segments, when the form sent them.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object)
    {
        if (!$object->hasData('customer_segment_ids')) {
            return parent::_afterSave($object);
        }

        $table = $this->getTable(self::SEGMENTS);
        $this->getConnection()->delete($table, ['rule_id = ?' => (int) $object->getId()]);
        foreach (array_filter((array) $object->getData('customer_segment_ids')) as $segmentId) {
            $this->getConnection()->insert(
                $table,
                ['rule_id' => (int) $object->getId(), 'segment_id' => (int) $segmentId]
            );
        }

        return parent::_afterSave($object);
    }
}
