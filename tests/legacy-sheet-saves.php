<?php
// Run with php -d short_open_tag=1 tests/legacy-sheet-saves.php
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
function saveSheet($sheet, $fields) {
	$_POST = ['characterID' => 1, 'system' => $sheet::SYSTEM, 'save' => '1'];
	$_POST += $fields;
	$sheet->load();
	$sheet->save();
	return ['name' => DB::$row['name']] + json_decode(DB::$row['data'], true);
}

function checkSheet($pass, $message) {
	if (!$pass) {
		throw new RuntimeException($_POST['system'] . ': ' . $message);
	}
}

$legacy = [
	'13thage', 'afmbe', 'deadlands', 'dnd3', 'dnd4', 'dnd5', 'dresden', 'fate',
	'gurps', 'marvel', 'pathfinder', 'primeval', 'savageworlds', 'shadowrun4',
	'spycraft', 'spycraft2', 'starwarsffg', 'thestrange', 'wod'
];
foreach ($legacy as $system) {
	addPackage($system . 'Character');
	$class = Systems::systemClassName($system) . 'Character';
	$sheet = new $class(null, 1);
	$_POST = ['system' => $system, 'label' => 'Fixture', 'charType' => 'PC'];
	$sheet->setLabel('Fixture');
	$sheet->save();
	checkSheet(DB::$row['name'] === '' && json_decode(DB::$row['data'], true)['notes'] === '', 'blank creation');

	$name = $system === 'marvel' ? 'normName' : 'name';
	$fields = [$name => 'Before', 'notes' => 'Keep'];
	$row = saveSheet($sheet, $fields);
	checkSheet($row['name'] === 'Before' && $row['notes'] === 'Keep', 'initial save');
	$row['name'] = 'After';
	checkSheet(saveSheet($sheet, [$name => 'After']) == $row, 'name patch');
	$row['notes'] = '';
	checkSheet(saveSheet($sheet, ['notes' => '']) == $row, 'clear notes');
	$row['name'] = '';
	checkSheet(saveSheet($sheet, [$name => '']) == $row, 'clear name');

	$before = DB::$row;
	try {
		saveSheet($sheet, [$name => 'Bad', 'stats' => []]);
		throw new RuntimeException('Accepted incomplete ' . $system . ' form');
	} catch (InvalidArgumentException $e) {
		checkSheet(DB::$row === $before, 'rejected form wrote data');
	}
}
$sheet = new dnd5Character(null, 1);
$sheet->save(true);
$form = [
	'completeSheet' => '1', 'name' => 'Wizard', 'notes' => '', 'race' => '', 'background' => '',
	'alignment' => '', 'inspiration' => 0, 'profBonus' => 2, 'stats' => ['str' => 10],
	'hp' => ['total' => 10, 'current' => 0, 'temp' => 0], 'ac' => 10, 'initiative' => 0,
	'speed' => 30, 'items' => '', 'statProf' => ['str' => 'on'], 'spells' => [['name' => 'Light']]
];
$row = saveSheet($sheet, $form);
checkSheet($row['saveProf']['str'] && count($row['spells']) === 1, 'full form');
unset($form['statProf'], $form['spells']);
$row = saveSheet($sheet, $form);
checkSheet(!$row['saveProf']['str'] && $row['spells'] === [], 'unchecked box and deleted spell');
$before = DB::$row;
unset($form['completeSheet']);
try {
	saveSheet($sheet, $form);
	throw new RuntimeException('Accepted truncated form');
} catch (InvalidArgumentException $e) {
	checkSheet(DB::$row === $before, 'truncated form wrote data');
}
echo "PASS: 19 legacy character sheets\n";
