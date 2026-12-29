<?php
// Run with php -d short_open_tag=1 tests/angular-sheet-saves.php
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
class characters {
	public static function newItemized($type, $name, $system) {}
}

function saveSheet($sheet, $fields) {
	$_POST = ['characterID' => 1, 'system' => $sheet::SYSTEM, 'save' => '1'];
	$_POST['character'] = json_decode(json_encode($fields));
	$sheet->load();
	$sheet->save();
	return ['name' => DB::$row['name']] + json_decode(DB::$row['data'], true);
}

function checkSheet($pass, $message) {
	if (!$pass) {
		throw new RuntimeException($_POST['system'] . ': ' . $message);
	}
}

$angularCases = [
	'7thsea_2e' => ['reputations' => ['Known'], 'dramaticWounds' => [1 => true, 2 => true]],
	'cthulhu_brs7e' => ['items' => [['name' => 'Map', 'notes' => '']], 'hp' => ['max' => 8, 'current' => 3]],
	'fae' => ['aspects' => [['name' => 'Known']], 'fatePoints' => ['refresh' => 4, 'current' => 2]],
	'numenera' => ['skills' => [['name' => 'Run', 'attr' => 'm', 'prof' => 't']], 'attributes' => ['might' => ['pool' => ['max' => 7, 'current' => 4]]]],
	'shadowrun5' => ['qualities' => [['name' => 'Quick', 'type' => 'p', 'notes' => '']], 'cyberdeck' => ['model' => 'Deck', 'rating' => 4]],
	'tor' => ['gear' => [['name' => 'Pack', 'enc' => 2]], 'status' => ['weary' => true, 'wounded' => true]],
];
foreach (array_keys($angularCases) as $system) {
	addPackage($system . 'Character');
	$class = Systems::systemClassName($system) . 'Character';
	$sheet = new $class(null, 1);
	$_POST = ['system' => $system, 'label' => 'Fixture', 'charType' => 'PC'];
	$sheet->setLabel('Fixture');
	$sheet->save();
	checkSheet(DB::$row['name'] === '' && json_decode(DB::$row['data'], true)['notes'] === '', 'blank creation');

	$fields = ['name' => 'Before', 'notes' => 'Keep'] + $angularCases[$system];
	$row = saveSheet($sheet, $fields);
	checkSheet($row['name'] === 'Before' && $row['notes'] === 'Keep', 'initial save');
	$row['name'] = 'After';
	checkSheet(saveSheet($sheet, ['name' => 'After']) == $row, 'name patch');
	$row['notes'] = '';
	checkSheet(saveSheet($sheet, ['notes' => '']) == $row, 'clear notes');
	$row['name'] = '';
	checkSheet(saveSheet($sheet, ['name' => '']) == $row, 'clear name');

	$list = array_key_first($angularCases[$system]);
	checkSheet(count($row[$list]) === 1, 'preserve rows');
	$row = saveSheet($sheet, [$list => []]);
	checkSheet($row[$list] === [], 'remove final row');
	if ($system === 'numenera') {
		$row = saveSheet($sheet, ['attributes' => ['might' => ['pool' => ['current' => 0]]]]);
		checkSheet($row['attributes']['might']['pool'] == ['max' => 7, 'current' => 0], 'nested zero');
	}
	if ($system === 'tor') {
		$row = saveSheet($sheet, ['status' => ['weary' => false]]);
		checkSheet(!$row['status']['weary'] && $row['status']['wounded'], 'nested false');
	}
}

echo "PASS: 6 AngularJS character sheets\n";
