<?php
namespace Acme\Reports\Model;

abstract class AbstractReport
{
    public function apply($select, $id)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->where('e.row_id = ?', $id);
    }
}
