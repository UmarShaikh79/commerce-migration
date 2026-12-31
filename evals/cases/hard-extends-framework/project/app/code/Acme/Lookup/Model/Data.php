<?php
namespace Acme\Lookup\Model;

class Data extends \Magento\Framework\App\Helper\AbstractHelper
{
    public function apply($select, $id)
    {
        $select->from(['e' => 'catalog_product_entity']);
        $select->where('e.row_id = ?', $id);
    }
}
