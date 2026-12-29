<?php
// Run: php -d short_open_tag=1 tests/d20-attack-save.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
addPackage('d20cthulhuCharacter');
addPackage('dnd4Character');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Capture the JSON that Character::save binds to the database statement.
class DB {
	public static $data;
	public static function conn($name) { return new self(); }
	public function prepare($sql) { return $this; }
	public function execute($values) { self::$data = json_decode($values['data'], true, 512, JSON_THROW_ON_ERROR); }
	public function lastInsertId() { return 1; }
}

$form = [
	'name' => 'Test', 'class' => ['Scholar'], 'level' => [2], 'stats' => [], 'saves' => [],
	'initiative' => ['stat' => 'dex', 'misc' => 0], 'skills' => [], 'feats' => [], 'items' => '', 'notes' => ''
];
// Isolate attack persistence from the broken sanity setter on main (#291).
// The full editor round trip is tested separately with #295 applied.
class AttackSaveFixture extends d20cthulhuCharacter {
	public function setSanity($key, $value) {}
}
$sheet = new AttackSaveFixture(null, 1);
$_POST = $form + [
	'sanity' => ['max' => 80, 'current' => 40], 'hp' => ['total' => 10, 'subdual' => 0], 'ac' => [], 'speed' => 30, 'weapons' => [], 'spells' => '',
	'attackBonus' => ['base' => 5, 'stat' => ['melee' => 'dex', 'ranged' => 'str'], 'misc' => ['ranged' => 1]]
];
foreach ([4, null, -2, 0] as $value) {
	if ($value === null) {
		unset($_POST['attackBonus']['misc']['melee']);
	} else {
		$_POST['attackBonus']['misc']['melee'] = (string) $value;
	}
	$sheet->save();
	$bonus = DB::$data['attackBonus'];
	if ($bonus['misc']['melee'] !== ($value ?? 4) || $bonus['misc']['ranged'] !== 1
		|| $bonus['base'] !== 5 || $bonus['stat']['melee'] !== 'dex') {
		throw new RuntimeException('Incorrect d20 Cthulhu attack fields');
	}
}

// The 4e editor submits attacks[] rows without the legacy attackBonus fields.
$sheet = new dnd4Character(null, 1);
$sheet->setAttackBonus('misc', 3, 'melee');
$_POST = $form + [
	'race' => '', 'alignment' => 'tn', 'hp' => 10, 'speed' => [], 'ap' => 1,
	'passiveSenses' => ['insight' => 10, 'perception' => 10], 'weapons' => '', 'armor' => '',
	'attacks' => [['ability' => 'Test', 'misc' => '-1']]
];
$sheet->save();
if (DB::$data['attacks'][0]['misc'] !== -1 || DB::$data['attackBonus']['misc']['melee'] !== 3) {
	throw new RuntimeException('Incorrect D&D 4e attack fields');
}
echo "PASS: d20 Cthulhu and D&D 4e attack saves\n";
