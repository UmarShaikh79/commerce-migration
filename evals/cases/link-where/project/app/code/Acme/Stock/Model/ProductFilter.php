<?php
namespace Acme\Stock\Model;

class ProductFilter
{
    public function apply($select, $id)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->where('e.row_id = ?', $id);
    }
}
