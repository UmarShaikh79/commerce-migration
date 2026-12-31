<?php

// A made-up class of a store, with an error that stops a step.
class Subject implements SaverInterface
{
    public array $saved = [];

    public function save(array $rows)
    {
        foreach (array_filter($rows) as $row) {
            $this->saved[] = trim($row);
        }

        return true;
    }
}
