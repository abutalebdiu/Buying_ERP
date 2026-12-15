<?php

namespace Database\Seeders\Demo;

/**
 * The finance stage is written as dated events and played in date order, so the cash book, the journals and the record
 * numbers come out in the order things happened (a payment before the cheque that clears it, a statement after the
 * month it covers). Each event runs as one admin at one moment of the story.
 */
class FinanceTimeline
{
    use FinanceKit;

    /** @var array<int, array{0: string, 1: int, 2: string, 3: callable}> */
    private array $events = [];

    public function add(string $when, string $admin, callable $fn): void
    {
        $this->events[] = [strlen($when) <= 10 ? $when . ' 10:00:00' : $when, count($this->events), $admin, $fn];
    }

    public function play(): int
    {
        usort($this->events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        foreach ($this->events as [$when, , $admin, $fn]) {
            $this->on($when, $admin, $fn);
        }

        return count($this->events);
    }
}
