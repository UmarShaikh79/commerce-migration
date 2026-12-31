<?php
class Fill extends Base
{
    public function apply($product)
    {
        $id = $product->getRowId();
    }
}
