<?php
namespace Acme\Offers\Setup\Patch\Data;

class DisableRules
{
    private $setup;

    public function __construct($setup)
    {
        $this->setup = $setup;
    }

    public function apply()
    {
        $this->setup->getConnection()->update('salesrule', ['is_active' => 0], ['row_id IN (?)' => [1, 2]]);
    }
}
