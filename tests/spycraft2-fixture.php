<?php
// Run with php -d short_open_tag=1 tests/spycraft2-armor.php
//      and php -d short_open_tag=1 tests/spycraft2-skills.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/Systems.class.php';

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Exercise Character::save and load with a single in-memory database row.
class DB {
	public static $row;
	public static function conn($name) { return new self(); }
	public function prepare($sql) { return $this; }
	public function execute($values) { self::$row = $values + ['characterID' => 1, 'retired' => null]; }
	public function lastInsertID() { return 1; }
	public function query($sql) { return $this; }
	public function rowCount() { return 1; }
	public function fetch() { return self::$row; }
}
function newItemized($type, $name, $system) {}
class characters {
	public static function newItemized($type, $name, $system) {}
}

function saveSheet($sheet, $fields) {
	$_POST = ['characterID' => 1, 'system' => 'spycraft2', 'save' => '1'] + $fields;
	$sheet->load();
	$sheet->save();
	return json_decode(DB::$row['data'], true);
}

function checkSheet($pass, $message) {
	if (!$pass) {
		throw new RuntimeException($_POST['system'] . ': ' . $message);
	}
}

addPackage('spycraft2Character');
$_POST = ['system' => 'spycraft2'];
$sheet = new spycraft2Character(null, 1);
$sheet->save(true);
$form = [
	'completeSheet' => '1', 'class' => ['Agent'], 'level' => [1],
	'skills' => [], 'focuses' => [], 'armor' => [], 'weapons' => [], 'name' => 'Agent', 'codename' => '', 'talent' => '', 'specialty' => '',
	'stats' => ['str' => 14, 'dex' => 16], 'saves' => [], 'ac' => [], 'items' => '', 'notes' => '',
	'hp' => ['vitality' => 0, 'wounds' => 0, 'subdual' => 0, 'stress' => 0],
	'initiative' => ['stat' => 'dex', 'misc' => 0], 'actionDie' => ['number' => 1, 'type' => 4],
	'attackBonus' => ['base' => 0, 'stat' => ['melee' => 'str', 'ranged' => 'dex'], 'misc' => ['melee' => 0, 'ranged' => 0]],
	'extraStats' => ['knowledge' => 0, 'request' => 0, 'gear' => 0]
];
