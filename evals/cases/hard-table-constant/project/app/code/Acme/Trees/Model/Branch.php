<?php
namespace Acme\Trees\Model;

class Branch
{
    private const TABLE = 'catalog_category_entity';

    public function apply($select, $id)
    {
        $select->from(['main' => self::TABLE]);
        $select->where('main.row_id = ?', $id);
    }
}
