<?php
// Run: php -d short_open_tag=1 tests/d20cthulhu-professions.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
addPackage('d20cthulhuCharacter');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Inspect the serialized character without opening a database connection.
class DB {
	public static $classes;
	public static function conn($name) { return new self(); }
	public function prepare($sql) { return $this; }
	public function execute($values) {
		self::$classes = json_decode($values['data'], true, 512, JSON_THROW_ON_ERROR)['classes'];
	}
	public function lastInsertId() { return 1; }
}

// Keep the profession regression independent of the sanity bug in #291.
class ProfessionFixture extends d20cthulhuCharacter {
	public function setSanity($key, $value) {}
}

$sheet = new ProfessionFixture(null, 1);
$form = [
	'name' => 'Test', 'stats' => [], 'saves' => [], 'hp' => ['total' => 9, 'subdual' => 0],
	'sanity' => ['max' => 70, 'current' => 45], 'ac' => [], 'speed' => 30,
	'initiative' => ['stat' => 'dex', 'misc' => 0], 'attackBonus' => $sheet->getAttackBonus(),
	'skills' => [], 'feats' => [], 'weapons' => [], 'items' => '', 'spells' => '', 'notes' => ''
];
// Older save handlers read a misspelled melee key (#297).
$form['attackBonus']['misc']['melee]'] = 0;
foreach ([
	'blank' => [['class' => [''], 'level' => ['']], []],
	'add two' => [['class' => ['Scholar', 'Detective'], 'level' => ['2', '1']], ['Scholar' => 2, 'Detective' => 1]],
	'remove one' => [['class' => ['Scholar', ''], 'level' => ['2', '']], ['Scholar' => 2]],
	'omit section' => [[], ['Scholar' => 2]],
	'remove final' => [['class' => [''], 'level' => ['']], []],
] as $case => [$fields, $expected]) {
	$_POST = $form + $fields;
	DB::$classes = null;
	$sheet->save();
	if (DB::$classes !== $expected) throw new RuntimeException($case);
}
echo "PASS: d20 Cthulhu profession saves\n";
