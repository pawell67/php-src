--TEST--
iterable\*: next() on a returned Generator is deferred to the next access
--FILE--
<?php

use function iterable\{collect, filter, first, map, range};

function loud(array $values): iterable {
    return map($values, function ($value) { echo "[map $value]"; return $value; });
}

function delegate(iterable $iterable): Generator {
    return yield from $iterable;
}

echo "-- next() computes nothing\n";
$g = loud([1, 2, 3]);
var_dump($g->current());
$g->next();
echo "after next()\n";
$g->next();
echo "after the second next()\n";
var_dump($g->current());

echo "-- an entry that is not asked for is not computed\n";
$g = loud([1, 2, 3]);
var_dump(first($g));
unset($g);
$calls = 0;
var_dump(first(filter(range(), function ($value) use (&$calls) { $calls++; return $value === 5; })), $calls);

echo "-- every access runs the deferred next()\n";
foreach (['valid', 'current', 'key'] as $method) {
    $g = loud(['a', 'b']);
    $g->current();
    $g->next();
    var_dump($g->$method());
}
$g = loud(['a', 'b']);
$g->current();
$g->next();
var_dump($g->send(null));
$g = loud(['a']);
$g->current();
$g->next();
var_dump($g->getReturn());

echo "-- rewind()\n";
$g = loud([1, 2]);
$g->current();
$g->rewind();
$g->next();
try {
    $g->rewind();
} catch (Exception $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
var_dump($g->current());

echo "-- yield from\n";
$g = loud([1, 2, 3]);
$g->current();
$g->next();
var_dump(collect(delegate($g)));

echo "-- an exception is thrown by the access\n";
$g = map([1, 2], function ($value) {
    if ($value === 2) {
        throw new Exception('second entry');
    }
    return $value;
});
$g->current();
$g->next();
echo "after next()\n";
try {
    $g->valid();
} catch (Exception $e) {
    echo $e::class, ': ', $e->getMessage(), "\n";
}
var_dump($g->valid());

?>
--EXPECT--
-- next() computes nothing
[map 1]int(1)
after next()
[map 2]after the second next()
[map 3]int(3)
-- an entry that is not asked for is not computed
[map 1]int(1)
int(5)
int(6)
-- every access runs the deferred next()
[map a][map b]bool(true)
[map a][map b]string(1) "b"
[map a][map b]int(1)
[map a][map b]NULL
[map a]NULL
-- rewind()
[map 1]Exception: Cannot rewind a generator that was already run
[map 2]int(2)
-- yield from
[map 1][map 2][map 3]array(2) {
  [0]=>
  int(2)
  [1]=>
  int(3)
}
-- an exception is thrown by the access
after next()
Exception: second entry
bool(false)
