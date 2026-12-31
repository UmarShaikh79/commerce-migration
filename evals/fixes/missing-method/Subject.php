<?php

// A made-up class of a store, with an error that stops a step.
class Subject implements TwoInterface
{
    public function first(): int
    {
        return 1;
    }
}
