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

function map(iterable $iterable, callable $callback): iterable {
    foreach (entries($iterable) as $key => $value) {
        yield $key => $callback($value, $key);
    }
}

function filter(iterable $iterable, callable $callback): iterable {
    foreach (entries($iterable) as $key => $value) {
        if ($callback($value, $key)) {
            yield $key => $value;
        }
    }
}

function take(iterable $iterable, int $length): iterable {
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

function skip(iterable $iterable, int $offset): iterable {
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

function chunk(iterable $iterable, int $size): iterable {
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

function concat(iterable ...$iterables): iterable {
    foreach ($iterables as $iterable) {
        foreach (entries($iterable) as $key => $value) {
            yield $key => $value;
        }
    }
}

function zip(iterable ...$iterables): iterable {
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

function range(int $start = 0, ?int $end = null, int $step = 1): iterable {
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

function from_array(array $array): iterable {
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
