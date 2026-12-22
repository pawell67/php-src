--TEST--
iterable\*: exceptions thrown by the source or the callback
--FILE--
<?php
use function iterable\{map, filter, take, skip, chunk, concat, zip, reduce, any, all, first, first_key, count, collect};

class It implements Iterator {
    private $i = 0;
    public function __construct(private string $throwIn, private int $at) {}
    private function check($m) { if ($m === $this->throwIn && $this->i === $this->at) throw new Exception("$m $this->i"); }
    public function rewind(): void { $this->check('rewind'); }
    public function valid(): bool { $this->check('valid'); return $this->i < 3; }
    public function current(): mixed { $this->check('current'); return str_repeat('v', $this->i + 2); }
    public function key(): mixed { $this->check('key'); return str_repeat('k', $this->i + 2); }
    public function next(): void { $this->check('next'); $this->i++; }
}
class Agg implements IteratorAggregate {
    public function getIterator(): Iterator { throw new Exception('getIterator'); }
}
$fs = [
    'map' => fn($it) => map($it, fn($v, $k) => $v),
    'filter' => fn($it) => filter($it, fn($v, $k) => true),
    'take' => fn($it) => take($it, 5),
    'skip' => fn($it) => skip($it, 1),
    'chunk' => fn($it) => chunk($it, 2),
    'concat' => fn($it) => concat(['x'], $it),
    'zip' => fn($it) => zip(['a', 'b', 'c', 'd'], $it),
    'reduce' => fn($it) => reduce($it, fn($c, $v, $k) => $v),
    'any' => fn($it) => any($it, fn($v, $k) => false),
    'all' => fn($it) => all($it, fn($v, $k) => true),
    'first' => fn($it) => first($it),
    'first_key' => fn($it) => first_key($it),
    'count' => fn($it) => count($it),
    'collect' => fn($it) => collect($it),
    'collect keys' => fn($it) => collect($it, true),
];
foreach ($fs as $name => $f) {
    $out = [];
    foreach ([['rewind', 0], ['valid', 0], ['valid', 2], ['current', 0], ['current', 1], ['key', 0], ['key', 1], ['next', 0], ['next', 1], null] as $spec) {
        $n = 0;
        try {
            $r = $f($spec ? new It(...$spec) : new Agg);
            if ($r instanceof Iterator) {
                foreach ($r as $k => $_) $n++;
            }
            $out[] = 'ok';
        } catch (Exception $e) {
            $out[] = $e->getMessage() . "@$n";
            if (isset($r) && $r instanceof Iterator) {
                assert(!$r->valid());
            }
        }
        unset($r);
    }
    echo $name, ': ', implode(', ', $out), "\n";
}

echo "-- callbacks\n";
$throw = fn($v) => throw new Exception("callback $v");
foreach ([fn() => collect(map(['a'], $throw)), fn() => collect(filter(['a'], $throw)), fn() => any(['a'], $throw),
        fn() => all(['a'], $throw), fn() => reduce(['a'], fn($c, $v) => $throw($v), ['x'])] as $f) {
    try {
        $f();
    } catch (Exception $e) {
        echo $e->getMessage(), "\n";
    }
}

echo "-- destructors\n";
class D {
    public static bool $thrown = false;
    public function __destruct() {
        if (!self::$thrown) {
            self::$thrown = true;
            throw new Exception('destructor');
        }
    }
}
function ds() { yield new D; yield new D; }
foreach ([fn() => count(map(ds(), fn() => 1)), fn() => count(filter(ds(), fn() => false)), fn() => reduce(ds(), fn() => 1),
        fn() => any(ds(), fn() => false), fn() => collect(map([1, 2], fn() => new D)) && 0] as $f) {
    D::$thrown = false;
    try {
        $f();
        echo "ok\n";
    } catch (Exception $e) {
        echo $e->getMessage(), "\n";
    }
}

echo "-- illegal key\n";
try {
    collect((function () { yield [] => 1; })(), true);
} catch (TypeError $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
map: ok, valid 0@0, valid 2@2, current 0@0, current 1@1, key 0@0, key 1@1, next 0@0, next 1@1, getIterator@0
filter: ok, valid 0@0, valid 2@2, current 0@0, current 1@1, key 0@0, key 1@1, next 0@0, next 1@1, getIterator@0
take: ok, valid 0@0, valid 2@2, current 0@0, current 1@1, key 0@0, key 1@1, next 0@0, next 1@1, getIterator@0
skip: ok, valid 0@0, valid 2@1, ok, current 1@0, ok, key 1@0, next 0@0, next 1@0, getIterator@0
chunk: ok, valid 0@0, valid 2@1, current 0@0, current 1@0, ok, ok, next 0@0, next 1@0, getIterator@0
concat: ok, valid 0@1, valid 2@3, current 0@1, current 1@2, key 0@1, key 1@2, next 0@1, next 1@2, getIterator@1
zip: ok, valid 0@0, valid 2@2, current 0@0, current 1@1, ok, ok, next 0@0, next 1@1, getIterator@0
reduce: ok, valid 0@0, valid 2@0, current 0@0, current 1@0, key 0@0, key 1@0, next 0@0, next 1@0, getIterator@0
any: ok, valid 0@0, valid 2@0, current 0@0, current 1@0, key 0@0, key 1@0, next 0@0, next 1@0, getIterator@0
all: ok, valid 0@0, valid 2@0, current 0@0, current 1@0, key 0@0, key 1@0, next 0@0, next 1@0, getIterator@0
first: ok, valid 0@0, ok, current 0@0, ok, ok, ok, next 0@0, ok, getIterator@0
first_key: ok, valid 0@0, ok, ok, ok, key 0@0, ok, next 0@0, ok, getIterator@0
count: ok, valid 0@0, valid 2@0, ok, ok, ok, ok, next 0@0, next 1@0, getIterator@0
collect: ok, valid 0@0, valid 2@0, current 0@0, current 1@0, ok, ok, next 0@0, next 1@0, getIterator@0
collect keys: ok, valid 0@0, valid 2@0, current 0@0, current 1@0, key 0@0, key 1@0, next 0@0, next 1@0, getIterator@0
-- callbacks
callback a
callback a
callback a
callback a
callback a
-- destructors
destructor
destructor
destructor
destructor
destructor
-- illegal key
Cannot access offset of type array on array
