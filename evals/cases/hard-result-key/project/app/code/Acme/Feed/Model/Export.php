<?php
namespace Acme\Feed\Model;

class Export
{
    public function ids($connection, $select)
    {
        $select->from('catalog_product_entity', ['row_id', 'sku']);
        $result = [];
        foreach ($connection->fetchAll($select) as $row) {
            $result[$row['sku']] = $row['row_id'];
        }

        return $result;
    }
}
