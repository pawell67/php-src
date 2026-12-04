--TEST--
GH-25855 (PFA of a Closure of an internal function reuses a stale cache entry)
--FILE--
<?php

function pfa($c) { return $c(?, 2); }
function pfa_invoke($c) { return $c->__invoke(?, 2); }

function param(Closure $c) {
    echo new ReflectionFunction($c)->getParameters()[0], "\n";
}

echo "# Closure::fromCallable()\n";
$c = Closure::fromCallable('str_repeat');
$p = pfa($c);
var_dump($p('a'));
unset($p, $c);

$c = Closure::fromCallable('round');
$p = pfa($c);
param($p);
var_dump($p(1.2345));
unset($p, $c);

echo "# First-class callable\n";
$c = str_repeat(...);
$p = pfa($c);
var_dump($p('b'));
unset($p, $c);

$c = round(...);
$p = pfa($c);
param($p);
var_dump($p(1.2345));
unset($p, $c);

echo "# Function and Closure of the same function\n";
$p = pfa('str_repeat');
var_dump($p('c'));
$p = pfa(str_repeat(...));
var_dump($p('d'));

echo "# Closure::__invoke()\n";
$c = function (string $s, int $n) { return str_repeat($s, $n); };
$p = pfa_invoke($c);
var_dump($p('e'));
unset($p, $c);

$c = function (float $f, int $d) { return round($f, $d); };
$p = pfa_invoke($c);
param($p);
var_dump($p(1.2345));
unset($p, $c);

echo "# Trampolines\n";
class C {
    public function __call($name, $args) { return $name; }
    public static function __callStatic($name, $args) { return $name; }
}

$c = (new C)->foo(...);
$p = pfa($c);
var_dump((new ReflectionFunction($p))->isStatic(), $p(1));
unset($p, $c);

$c = C::bar(...);
$p = pfa($c);
var_dump((new ReflectionFunction($p))->isStatic(), $p(1));
unset($p, $c);

?>
--EXPECT--
# Closure::fromCallable()
string(2) "aa"
Parameter #0 [ <required> int|float $num ]
float(1.23)
# First-class callable
string(2) "bb"
Parameter #0 [ <required> int|float $num ]
float(1.23)
# Function and Closure of the same function
string(2) "cc"
string(2) "dd"
# Closure::__invoke()
string(2) "ee"
Parameter #0 [ <required> float $f ]
float(1.23)
# Trampolines
bool(false)
string(3) "foo"
bool(true)
string(3) "bar"
