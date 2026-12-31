<?php

// A made-up class of a store, with an error that stops a step.
class Subject extends Command
{
    public array $done = [];

    protected function execute(array $input)
    {
        foreach ($input as $item) {
            $this->done[] = strtoupper($item);
        }
    }
}
