<?php
namespace Acme\Labels\Model;

class NameJoin
{
    public function apply($select)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->join(['v' => 'catalog_product_entity_varchar'], 'v.row_id = e.row_id', ['value']);
    }
}
