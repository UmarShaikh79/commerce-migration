<?php
namespace Acme\Importer\Model;

class Staged
{
    /**
     * The uploaded spreadsheet, one record per line; the key is the line number in the file.
     */
    public function line($select, int $number)
    {
        $select->from('acme_import_line');
        $select->where('row_id = ?', $number);
    }
}
