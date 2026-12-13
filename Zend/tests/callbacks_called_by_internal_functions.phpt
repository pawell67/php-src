--TEST--
Callbacks called by internal functions
--FILE--
<?php

class A {
    public $v = 10;
    public function add($x) { return $x + $this->v; }
    public static function twice($x) { return $x * 2; }
    public function __call($name, $args) { return $name . ':' . implode(',', $args); }
    public static function __callStatic($name, $args) { return 'static ' . $name . ':' . implode(',', $args); }
    public function bound() { return fn ($x) => $x + $this->v; }
}

echo "-- kinds of callbacks\n";
$a = new A;
var_dump(array_map(fn ($x) => $x + 1, [1, 2]));
var_dump(array_map([$a, 'add'], [1, 2]));
var_dump(array_map('A::twice', [1, 2]));
var_dump(array_map([$a, 'missing'], [1, 2]));
var_dump(array_map('A::missingStatic', [1, 2]));
var_dump(array_map($a->bound(), [1, 2]));
var_dump(array_map($a->add(...), [1, 2]));
var_dump(array_map(strlen(...), ['a', 'bb']));
var_dump(array_map('strtoupper', ['a', 'bb']));

$sorted = [3, 1, 2];
usort($sorted, fn ($x, $y) => $x <=> $y);
var_dump($sorted);
var_dump(array_filter([1, 2, 3, 4], fn ($v, $k) => $v % 2 === 0 && $k > 1, ARRAY_FILTER_USE_BOTH));
var_dump(preg_replace_callback('/\\d/', fn ($m) => $m[0] * 2, 'a1b2'));
var_dump(call_user_func_array([$a, 'add'], [5]), call_user_func('A::twice', 4));

echo "-- more arguments than parameters, variadics, defaults\n";
var_dump(array_map(fn () => func_get_args(), [1], [2]));
var_dump(array_map(fn (...$args) => $args, [1], [2]));
var_dump(array_map(fn ($x, $y = 5, $z = 7) => [$x, $y, $z], [1]));

echo "-- by-reference parameters\n";
$data = [1, 2];
var_dump(array_map(function (&$x) { $x++; return $x; }, $data));
usort($data, function (&$x, $y) { return $y <=> $x; });
var_dump($data);
$n = [3, 1, 2];
var_dump(array_map('sort', [$n]));

echo "-- references as arguments\n";
$x = 1;
$refs = [&$x];
var_dump(array_map(fn ($v) => $v + 1, $refs));
var_dump(array_reduce($refs, fn ($carry, $v) => $carry + $v, 0));

echo "-- consumed arguments\n";
var_dump(array_reduce([1, 2, 3], function ($carry, $v) { $carry[] = $v; return $carry; }, []));
var_dump(array_reduce([1, 2], fn ($carry, $v) => $carry . count(func_get_args()) . $v, ''));

echo "-- types\n";
try {
    array_map(fn (int $x) => $x, ['x']);
} catch (TypeError $e) {
    echo $e->getMessage(), "\n";
}
try {
    array_map(fn ($x): int => $x, ['x']);
} catch (TypeError $e) {
    echo $e->getMessage(), "\n";
}
try {
    array_map('strlen', [[]]);
} catch (TypeError $e) {
    echo $e->getMessage(), "\n";
}

echo "-- deprecated\n";
#[\Deprecated("use something else")]
function old($x) { return $x; }
var_dump(array_map('old', [1]));

echo "-- exceptions\n";
function thrower($x) { throw new Exception("thrown $x"); }
try {
    array_map('thrower', [1, 2]);
} catch (Exception $e) {
    echo $e->getMessage(), ' line ', $e->getLine(), ' frames ', count($e->getTrace()), "\n";
    echo $e->getTrace()[0]['function'], ' ', $e->getTrace()[1]['function'], "\n";
}
try {
    array_map('array_combine', [[1]], [[1, 2]]);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

echo "-- generators and static variables\n";
function counter($x) { static $n = 0; return ++$n; }
var_dump(array_map('counter', [0, 0, 0]));
$gens = array_map(function ($x) { yield $x; yield $x * 2; }, [1, 2]);
foreach ($gens as $g) { var_dump(iterator_to_array($g)); }

echo "-- backtrace and scope\n";
class B {
    private $secret = 's';
    public function run() {
        return array_map(function ($x) {
            return $this->secret . $x . ' ' . debug_backtrace()[1]['function'] . ' ' . count(debug_backtrace());
        }, [1]);
    }
}
var_dump((new B)->run());

echo "-- recursion\n";
function depth($n) { return $n === 0 ? 0 : 1 + array_map('depth', [$n - 1])[0]; }
var_dump(depth(200));

echo "-- callback result is released\n";
class R { public function __destruct() { echo "released\n"; } }
array_walk($data, fn () => new R);
iterator_apply(new ArrayIterator([1]), fn () => new R);
echo "done\n";
?>
--EXPECTF--
-- kinds of callbacks
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(3)
}
array(2) {
  [0]=>
  int(11)
  [1]=>
  int(12)
}
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(4)
}
array(2) {
  [0]=>
  string(9) "missing:1"
  [1]=>
  string(9) "missing:2"
}
array(2) {
  [0]=>
  string(22) "static missingStatic:1"
  [1]=>
  string(22) "static missingStatic:2"
}
array(2) {
  [0]=>
  int(11)
  [1]=>
  int(12)
}
array(2) {
  [0]=>
  int(11)
  [1]=>
  int(12)
}
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
array(2) {
  [0]=>
  string(1) "A"
  [1]=>
  string(2) "BB"
}
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
array(1) {
  [3]=>
  int(4)
}
string(4) "a2b4"
int(15)
int(8)
-- more arguments than parameters, variadics, defaults
array(1) {
  [0]=>
  array(2) {
    [0]=>
    int(1)
    [1]=>
    int(2)
  }
}
array(1) {
  [0]=>
  array(2) {
    [0]=>
    int(1)
    [1]=>
    int(2)
  }
}
array(1) {
  [0]=>
  array(3) {
    [0]=>
    int(1)
    [1]=>
    int(5)
    [2]=>
    int(7)
  }
}
-- by-reference parameters

Warning: {closure:%s:38}(): Argument #1 ($x) must be passed by reference, value given in %s on line 38

Warning: {closure:%s:38}(): Argument #1 ($x) must be passed by reference, value given in %s on line 38
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(3)
}

Warning: {closure:%s:39}(): Argument #1 ($x) must be passed by reference, value given in %s on line 39
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(1)
}

Warning: sort(): Argument #1 ($array) must be passed by reference, value given in %s on line 42
array(1) {
  [0]=>
  bool(true)
}
-- references as arguments
array(1) {
  [0]=>
  int(2)
}
int(1)
-- consumed arguments
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
string(4) "2122"
-- types
{closure:%s:56}(): Argument #1 ($x) must be of type int, string given
{closure:%s:61}(): Return value must be of type int, string returned
strlen(): Argument #1 ($string) must be of type string, array given
-- deprecated

Deprecated: Function old() is deprecated, use something else in %s on line 74
array(1) {
  [0]=>
  int(1)
}
-- exceptions
thrown 1 line 77 frames 2
thrower array_map
array_combine(): Argument #1 ($keys) and argument #2 ($values) must have the same number of elements
-- generators and static variables
array(3) {
  [0]=>
  int(1)
  [1]=>
  int(2)
  [2]=>
  int(3)
}
array(2) {
  [0]=>
  int(1)
  [1]=>
  int(2)
}
array(2) {
  [0]=>
  int(2)
  [1]=>
  int(4)
}
-- backtrace and scope
array(1) {
  [0]=>
  string(14) "s1 array_map 3"
}
-- recursion
int(200)
-- callback result is released
released
released
released
done
