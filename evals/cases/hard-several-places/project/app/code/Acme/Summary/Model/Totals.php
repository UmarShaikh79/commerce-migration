<?php
namespace Acme\Summary\Model;

class Totals
{
    public function apply($select, array $ids)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->where('e.row_id IN (?)', $ids);
        $select->order('e.sku');
        $select->group('e.row_id');
    }

    public function count($select)
    {
        $select->from(['p' => 'catalog_product_entity']);
        $select->columns(['total' => 'COUNT(DISTINCT p.row_id)']);
    }
}
