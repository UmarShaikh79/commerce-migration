<?php
namespace Acme\Sorting\Model;

class Order
{
    public function products($select)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->order('e.row_id');
    }

    public function pages($select)
    {
        $select->from(['c' => 'cms_page']);
        $select->order('c.row_id');
    }

    public function rules($select)
    {
        $select->from(['r' => 'salesrule']);
        $select->order('r.row_id');
    }
}
