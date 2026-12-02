<?php
declare(strict_types=1);

namespace Popop\Collections;

final class Collect
{
    public function __construct(private array $items) {}

    public function all(): array
    {
        return $this->items;
    }

    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->items));
    }

    public function filter(callable $callback): self
    {
        return new self(array_filter($this->items, $callback));
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function sum(): int|float
    {
        return array_sum($this->items);
    }

    public function average(): ?float
    {
        return $this->items === [] ? null : $this->sum() / $this->count();
    }
}
