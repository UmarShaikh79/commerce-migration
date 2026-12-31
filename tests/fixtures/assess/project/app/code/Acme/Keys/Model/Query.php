<?php
class Query
{
    public function apply($select, $id)
    {
        $select->where('e.row_id = ?', $id);
        $select->where('created_in');
    }
}
