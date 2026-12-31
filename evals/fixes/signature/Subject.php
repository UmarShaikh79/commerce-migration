<?php

// A made-up class of a store, with an error that stops a step.
class Subject implements LoggerInterface
{
    public array $lines = [];

    public function log($level, string $message, array $context = [])
    {
        $this->lines[] = $level . ': ' . $message;
    }
}
