<?php

/* Userland implementations of the iterable\ functions, as given in the RFC. */

namespace userland;

/* Helper, not part of the proposal: reads $iterable as the functions do. An
 * Iterator is not rewound, and it is moved to its next entry as soon as an entry
 * was read. Arrays and other Traversables are read from their start. A key that
 * the caller does not use is not fetched. */
function entries(iterable $iterable, bool $keys = true): \Generator {
    if (!$iterable instanceof \Iterator) {
        yield from $iterable;
        return;
    }
    while ($iterable->valid()) {
        $value = $iterable->current();
        $key = $keys ? $iterable->key() : null;
        $iterable->next();
        yield $key => $value;
    }
}

/* Helper, not part of the proposal: next() does not run $generator, that is
 * left to the next access. An entry that nothing asks for is never computed.
 * A Generator cannot do this itself: its next() runs it to the next yield. */
final class Deferred implements \Iterator {
    private bool $pending = false;
    private bool $closed = false;

    public function __construct(private readonly \Generator $generator) {}

    private function sync(): bool {
        if ($this->pending) {
            $this->pending = false;
            $this->generator->next();
        }
        $valid = $this->generator->valid();
        $this->closed = !$valid;
        return $valid;
    }

    public function current(): mixed {
        return $this->sync() ? $this->generator->current() : null;
    }

    public function key(): mixed {
        return $this->sync() ? $this->generator->key() : null;
    }

    public function next(): void {
        $this->pending = $this->sync();
    }

    public function valid(): bool {
        return $this->sync();
    }

    public function rewind(): void {
        if ($this->closed) {
            throw new \Exception('Cannot traverse an already closed generator');
        }
        if ($this->pending) {
            throw new \Exception('Cannot rewind a generator that was already run');
        }
        $this->generator->rewind();
    }
}

function map(iterable $iterable, callable $callback): iterable {
    return new Deferred(map_generator($iterable, $callback));
}

function filter(iterable $iterable, callable $callback): iterable {
    return new Deferred(filter_generator($iterable, $callback));
}

function take(iterable $iterable, int $length): iterable {
    return new Deferred(take_generator($iterable, $length));
}

function skip(iterable $iterable, int $offset): iterable {
    return new Deferred(skip_generator($iterable, $offset));
}

function chunk(iterable $iterable, int $size): iterable {
    return new Deferred(chunk_generator($iterable, $size));
}

function concat(iterable ...$iterables): iterable {
    return new Deferred(concat_generator(...$iterables));
}

function zip(iterable ...$iterables): iterable {
    return new Deferred(zip_generator(...$iterables));
}

function range(int $start = 0, ?int $end = null, int $step = 1): iterable {
    return new Deferred(range_generator($start, $end, $step));
}

function from_array(array $array): iterable {
    return new Deferred(from_array_generator($array));
}

function map_generator(iterable $iterable, callable $callback): iterable {
    foreach (entries($iterable) as $key => $value) {
        yield $key => $callback($value, $key);
    }
}

function filter_generator(iterable $iterable, callable $callback): iterable {
    foreach (entries($iterable) as $key => $value) {
        if ($callback($value, $key)) {
            yield $key => $value;
        }
    }
}

function take_generator(iterable $iterable, int $length): iterable {
    if ($length < 0) {
        throw new \ValueError('Argument #2 ($length) must be greater than or equal to 0');
    }
    return (function () use ($iterable, $length) {
        if ($length === 0) {
            return;
        }
        foreach (entries($iterable) as $key => $value) {
            yield $key => $value;
            if (--$length === 0) {
                return;
            }
        }
    })();
}

function skip_generator(iterable $iterable, int $offset): iterable {
    if ($offset < 0) {
        throw new \ValueError('Argument #2 ($offset) must be greater than or equal to 0');
    }
    return (function () use ($iterable, $offset) {
        foreach (entries($iterable) as $key => $value) {
            if ($offset > 0) {
                $offset--;
                continue;
            }
            yield $key => $value;
        }
    })();
}

function chunk_generator(iterable $iterable, int $size): iterable {
    if ($size < 1) {
        throw new \ValueError('Argument #2 ($size) must be greater than 0');
    }
    return (function () use ($iterable, $size) {
        $chunk = [];
        foreach (entries($iterable, false) as $value) {
            $chunk[] = $value;
            if (\count($chunk) === $size) {
                yield $chunk;
                $chunk = [];
            }
        }
        if ($chunk !== []) {
            yield $chunk;
        }
    })();
}

function concat_generator(iterable ...$iterables): iterable {
    foreach ($iterables as $iterable) {
        foreach (entries($iterable) as $key => $value) {
            yield $key => $value;
        }
    }
}

function zip_generator(iterable ...$iterables): iterable {
    if ($iterables === []) {
        return;
    }
    $sources = array_map(fn($iterable) => entries($iterable, false), $iterables);
    for ($first = true; ; $first = false) {
        $values = [];
        foreach ($sources as $source) {
            if (!$first) {
                $source->next();
            }
            if (!$source->valid()) {
                return;
            }
            $values[] = $source->current();
        }
        yield $values;
    }
}

function range_generator(int $start = 0, ?int $end = null, int $step = 1): iterable {
    if ($step === 0) {
        throw new \ValueError('Argument #3 ($step) cannot be 0');
    }
    $end ??= $step > 0 ? PHP_INT_MAX : PHP_INT_MIN;
    return (function () use ($start, $end, $step) {
        for ($i = $start; $step > 0 ? $i <= $end : $i >= $end; $i += $step) {
            yield $i;
            /* Stop before $i + $step would pass $end or overflow. */
            if ($step > 0 ? $end - $i < $step : $end - $i > $step) {
                return;
            }
        }
    })();
}

function from_array_generator(array $array): iterable {
    yield from $array;
}

function rewind(iterable $iterable): iterable {
    if ($iterable instanceof \Iterator) {
        $iterable->rewind();
    }
    return $iterable;
}

function reduce(iterable $iterable, callable $callback, mixed $initial = null): mixed {
    $carry = $initial;
    foreach (entries($iterable) as $key => $value) {
        $carry = $callback($carry, $value, $key);
    }
    return $carry;
}

function any(iterable $iterable, callable $callback): bool {
    foreach (entries($iterable) as $key => $value) {
        if ($callback($value, $key)) {
            return true;
        }
    }
    return false;
}

function all(iterable $iterable, callable $callback): bool {
    foreach (entries($iterable) as $key => $value) {
        if (!$callback($value, $key)) {
            return false;
        }
    }
    return true;
}

function first(iterable $iterable): mixed {
    foreach (entries($iterable, false) as $value) {
        return $value;
    }
    return null;
}

function first_key(iterable $iterable): mixed {
    foreach (entries($iterable) as $key => $value) {
        return $key;
    }
    return null;
}

function count(iterable $iterable): int {
    $count = 0;
    foreach (entries($iterable, false) as $value) {
        $count++;
    }
    return $count;
}

function collect(iterable $iterable, bool $preserve_keys = false): array {
    $array = [];
    if ($preserve_keys) {
        foreach (entries($iterable) as $key => $value) {
            $array[$key] = $value;
        }
    } else {
        foreach (entries($iterable, false) as $value) {
            $array[] = $value;
        }
    }
    return $array;
}
