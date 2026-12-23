--TEST--
iterable\*: an Iterator is not rewound and is consumed, other sources are read from their start
--FILE--
<?php
use function iterable\{map, filter, take, skip, chunk, zip, range, any, first, first_key, count, collect, rewind, from_array};

function gen(int $n = 7) { for ($i = 1; $i <= $n; $i++) { yield "k$i" => $i; } }
function show(mixed ...$values) { echo implode(' ', array_map(json_encode(...), $values)), "\n"; }

echo "-- the first entry, then the others\n";
$g = gen(4);
show(first($g), collect(map($g, fn($v) => $v * 10)));
$g = gen(4);
show(first_key($g), collect($g, true));

echo "-- some entries, then the others\n";
$g = gen();
show(collect(take($g, 3)), collect(take($g, 2)), collect($g));
$g = gen();
show(collect(take(skip($g, 2), 2)), collect($g));
$g = gen();
show(any($g, fn($v) => $v === 2), collect($g));

echo "-- leaving a loop\n";
$g = gen();
foreach (map($g, fn($v) => $v) as $v) { if ($v === 2) break; }
show(collect($g));

echo "-- chunk() built from take()\n";
function chunks(iterable $it, int $size): iterable {
    while (($chunk = collect(take($it, $size))) !== []) { yield $chunk; }
}
show(collect(chunks(gen(), 3)));
show(collect(chunk(gen(), 3)));

echo "-- a source that was used before\n";
$g = gen(3);
$g->next();
show(collect($g), collect($g), count($g), first($g));
$a = new ArrayIterator([1, 2, 3]);
show(collect($a), collect($a), collect(rewind($a)));
$a = new ArrayIterator([1, 2, 3]);
show(collect(zip($a, $a)));

echo "-- an Iterator that has to be rewound\n";
show(collect(new LimitIterator(new ArrayIterator([1, 2, 3]), 0, 2)));
show(collect(rewind(new LimitIterator(new ArrayIterator([1, 2, 3]), 0, 2))));

echo "-- arrays and IteratorAggregates are read from their start\n";
$array = [1, 2, 3];
show(first($array), collect(take($array, 2)), collect($array));
$o = new ArrayObject([1, 2, 3]);
show(first($o), collect(take($o, 2)), collect($o));

echo "-- rewind()\n";
$a = new ArrayIterator([1, 2]);
var_dump(rewind($a) === $a, rewind($o) === $o, rewind($array));
$g = gen(2);
show(first(rewind($g)));
try {
    rewind($g);
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
}

echo "-- from_array()\n";
$f = from_array(['a' => 1, 'b' => 2, 'c' => 3]);
var_dump($f instanceof Generator);
show(first($f), collect($f, true), collect($f));
try {
    from_array(new ArrayIterator([]));
} catch (TypeError $e) {
    echo $e->getMessage(), "\n";
}

echo "-- the entry after the one that was read is produced\n";
function loud() { foreach ([1, 2, 3] as $i) { echo "[produce $i]"; yield $i; } }
show(first(loud()));
$n = 0;
show(first(filter(range(1, 100), function ($v) use (&$n) { $n++; return $v % 10 === 5; })), $n);
function fails() { yield 1; throw new Exception('second entry'); }
try {
    foreach (map(fails(), fn($v) => $v) as $v) { echo "got $v\n"; }
} catch (Exception $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
-- the first entry, then the others
1 [20,30,40]
"k1" {"k2":2,"k3":3,"k4":4}
-- some entries, then the others
[1,2,3] [4,5] [6,7]
[3,4] [5,6,7]
true [3,4,5,6,7]
-- leaving a loop
[3,4,5,6,7]
-- chunk() built from take()
[[1,2,3],[4,5,6],[7]]
[[1,2,3],[4,5,6],[7]]
-- a source that was used before
[2,3] [] 0 null
[1,2,3] [] [1,2,3]
[[1,2]]
-- an Iterator that has to be rewound
[]
[1,2]
-- arrays and IteratorAggregates are read from their start
1 [1,2] [1,2,3]
1 [1,2] [1,2,3]
-- rewind()
bool(true)
bool(true)
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
1
Cannot rewind a generator that was already run
-- from_array()
bool(true)
1 {"b":2,"c":3} []
iterable\from_array(): Argument #1 ($array) must be of type array, ArrayIterator given
-- the entry after the one that was read is produced
[produce 1][produce 2]1
5 5
second entry
