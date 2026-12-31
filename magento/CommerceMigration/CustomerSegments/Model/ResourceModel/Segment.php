<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * A segment with its websites and the events it listens to.
 */
class Segment extends AbstractDb
{
    /**
     * Main table.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_customersegment_segment', 'segment_id');
    }

    /**
     * Every segment with the number of customers in it.
     *
     * @return array
     */
    public function all(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from(['s' => $this->getMainTable()])
            ->joinLeft(
                ['c' => $this->getTable('magento_customersegment_customer')],
                'c.segment_id = s.segment_id',
                ['customers' => 'COUNT(DISTINCT c.customer_id)']
            )
            ->group('s.segment_id')
            ->order('s.segment_id');

        return $connection->fetchAll($select);
    }

    /**
     * Read the websites too.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterLoad(AbstractModel $object)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable('magento_customersegment_website'), 'website_id')
            ->where('segment_id = ?', (int) $object->getId());
        $object->setData('website_ids', $connection->fetchCol($select));

        return parent::_afterLoad($object);
    }

    /**
     * Write the websites and the events.
     *
     * @param AbstractModel $object
     * @return $this
     */
    protected function _afterSave(AbstractModel $object)
    {
        $id = (int) $object->getId();
        if ($object->hasData('website_ids')) {
            $websites = (array) $object->getData('website_ids');
            $this->replace('magento_customersegment_website', 'website_id', $id, $websites);
        }

        if ($object->hasData('matched_events')) {
            $this->replace('magento_customersegment_event', 'event', $id, (array) $object->getData('matched_events'));
        }

        return parent::_afterSave($object);
    }

    /**
     * Replace the rows of one link table.
     *
     * @param string $table
     * @param string $column
     * @param int $segmentId
     * @param array $values
     * @return void
     */
    private function replace(string $table, string $column, int $segmentId, array $values): void
    {
        $connection = $this->getConnection();
        $connection->delete($this->getTable($table), ['segment_id = ?' => $segmentId]);
        foreach (array_unique($values) as $value) {
            $connection->insert($this->getTable($table), ['segment_id' => $segmentId, $column => $value]);
        }
    }
}
