<?php
namespace Acme\Pages\Model;

class PageFinder
{
    public function apply($select, array $ids)
    {
        $select->from(['main' => 'cms_page']);
        $select->where('main.row_id IN (?)', $ids);
    }
}
