<?php
namespace Acme\Cleanup\Model;

class Purge
{
    public function apply($connection)
    {
        $connection->query("DELETE FROM catalog_product_entity_int WHERE row_id IN (SELECT row_id FROM catalog_product_entity WHERE sku LIKE 'tmp%')");
    }
}
