<?php
namespace Acme\Plans\Model;

class ScheduledPrice
{
    public function apply($select, $id, $version)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->where('e.row_id = ' . (int) $id . ' AND e.created_in <= ?', $version);
    }
}
