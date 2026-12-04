--TEST--
GH-25855 (PFA of a Closure of an internal function reuses a stale cache entry across requests)
--INI--
opcache.enable=1
opcache.enable_cli=1
--EXTENSIONS--
opcache
--CONFLICTS--
server
--FILE--
<?php
file_put_contents(__DIR__ . '/gh25855_pfa.php', <<<'PHP'
<?php
$c = Closure::fromCallable($_GET['f']);
$p = $c(?, 2);
echo new ReflectionFunction($p)->getParameters()[0], "\n";
PHP);

include "php_cli_server.inc";
php_cli_server_start('-d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.file_update_protection=0');

foreach (['str_repeat', 'round', 'str_repeat'] as $f) {
    echo file_get_contents('http://' . PHP_CLI_SERVER_ADDRESS . '/gh25855_pfa.php?f=' . $f);
}
?>
--CLEAN--
<?php
@unlink(__DIR__ . '/gh25855_pfa.php');
?>
--EXPECT--
Parameter #0 [ <required> string $string ]
Parameter #0 [ <required> int|float $num ]
Parameter #0 [ <required> string $string ]
