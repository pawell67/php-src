--TEST--
iterable\*: calls made to the source
--FILE--
<?php
use function iterable\{map, filter, take, skip, chunk, concat, zip, range, reduce, any, all, first, first_key, count, collect};

class It implements Iterator {
    private $i = 0;
    public function __construct(private int $n = 3, private string $name = '') {}
    private function log($m) { echo ' ', $this->name, $m; }
    public function rewind(): void { $this->log('rewind'); $this->i = 0; }
    public function valid(): bool { $this->log('valid'); return $this->i < $this->n; }
    public function current(): mixed { $this->log('current'); return $this->i; }
    public function key(): mixed { $this->log('key'); return "k$this->i"; }
    public function next(): void { $this->log('next'); $this->i++; }
}

function run(string $name, Closure $f) {
    echo "$name:";
    $f();
    echo "\n";
}
$consume = function (iterable $it) { foreach ($it as $_) { echo ' |'; } };

run('not used', fn() => [map(new It, fn() => 1), take(new It, 1), zip(new It), concat(new It), chunk(new It, 1)]);
run('map', fn() => $consume(map(new It(2), fn($v) => $v)));
run('filter', fn() => $consume(filter(new It(3), fn($v) => $v == 1)));
run('take 0', fn() => $consume(take(new It, 0)));
run('take 2', fn() => $consume(take(new It, 2)));
run('skip 1', fn() => $consume(skip(new It(2), 1)));
run('skip 5', fn() => $consume(skip(new It(2), 5)));
run('chunk', fn() => $consume(chunk(new It(3), 2)));
run('chunk exact', fn() => $consume(chunk(new It(2), 2)));
run('concat', fn() => $consume(concat(new It(1, 'a.'), new It(1, 'b.'))));
run('zip', fn() => $consume(zip(new It(2, 'a.'), new It(1, 'b.'))));
run('reduce', fn() => reduce(new It(1), fn($c, $v) => $v));
run('any', fn() => any(new It(3), fn($v) => $v == 0));
run('all', fn() => all(new It(3), fn($v) => $v != 0));
run('first', fn() => first(new It));
run('first_key', fn() => first_key(new It));
run('count', fn() => count(new It(1)));
run('collect', fn() => collect(new It(1)));
run('collect keys', fn() => collect(new It(1), true));

echo "-- a pipeline handles one entry at a time\n";
$r = range(1)
    |> map(?, function ($v) { echo " map$v"; return $v; })
    |> filter(?, function ($v) { echo " filter$v"; return $v % 2 == 0; })
    |> take(?, 2)
    |> collect(...);
echo "\n", json_encode($r), "\n";

echo "-- an Iterator is left after the last entry that was read\n";
function gen() { try { yield 1; yield 2; yield 3; } finally { echo "closed\n"; } }
$g = gen();
var_dump(any($g, fn($v) => $v == 2), $g->current());
var_dump(first($g), $g->valid(), first($g), collect($g));
unset($g);

echo "-- the result can be iterated once\n";
$m = map([1], fn($v) => $v);
foreach ($m as $_);
try {
    foreach ($m as $_);
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
}
echo "-- leaving the loop releases the source\n";
foreach (map(gen(), fn($v) => $v) as $v) { break; }
echo "done\n";
?>
--EXPECT--
not used:
map: valid current key next | valid current key next | valid
filter: valid current key next valid current key next | valid current key next valid
take 0:
take 2: valid current key next | valid current key next |
skip 1: valid next valid current key next | valid
skip 5: valid next valid next valid
chunk: valid current next valid current next | valid current next valid |
chunk exact: valid current next valid current next | valid
concat: a.valid a.current a.key a.next | a.valid b.valid b.current b.key b.next | b.valid
zip: a.valid a.current a.next b.valid b.current b.next | a.valid a.current a.next b.valid
reduce: valid current key next valid
any: valid current key next
all: valid current key next
first: valid current next
first_key: valid key next
count: valid next valid
collect: valid current next valid
collect keys: valid current key next valid
-- a pipeline handles one entry at a time
 map1 map2 filter1 map3 filter2 map4 filter3 map5 filter4 map6 filter5 map7 filter6
[2,4]
-- an Iterator is left after the last entry that was read
bool(true)
int(3)
closed
int(3)
bool(false)
NULL
array(0) {
}
-- the result can be iterated once
Cannot traverse an already closed generator
-- leaving the loop releases the source
closed
done
