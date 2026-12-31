<?php
namespace Acme\Menu\Setup\Patch\Data;

class ResetPosition
{
    private $setup;

    public function __construct($setup)
    {
        $this->setup = $setup;
    }

    public function apply()
    {
        $this->setup->getConnection()->update('catalog_category_entity', ['position' => 0], ['row_id = ?' => 5]);
    }
}
