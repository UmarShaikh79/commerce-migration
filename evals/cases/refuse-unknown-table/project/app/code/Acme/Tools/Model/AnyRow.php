<?php
namespace Acme\Tools\Model;

class AnyRow
{
    public function apply($select, $table, $id)
    {
        $select->from($table);
        $select->where('row_id = ?', $id);
    }
}
