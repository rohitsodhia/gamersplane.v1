<?php
// Run: php -d short_open_tag=1 tests/hellfrost-save.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/packages/hellfrostCharacter.package.php';

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Capture the serialized sheet without opening a database connection.
class DB {
	public static $data;
	public static function conn($name) { return new self(); }
	public function prepare($sql) { return $this; }
	public function execute($values) { self::$data = json_decode($values['data'], true, 512, JSON_THROW_ON_ERROR); }
	public function lastInsertId() { return 1; }
}

function check($condition, $message) {
	if (!$condition) throw new RuntimeException($message);
}

$sheet = new hellfrostCharacter(null, 1);
$_POST = ['system' => 'hellfrost', 'label' => 'Test', 'charType' => 'PC'];
$sheet->save();
check(DB::$data['skills'] === [], 'Blank creation');
ob_start();
$sheet->showSkillsEdit();
check(ob_get_clean() === '', 'Empty skill list');

$_POST = [
	'name' => 'Skald', 'traits' => [], 'derivedTraits' => [],
	'skills' => [1 => ['name' => 'Tracking', 'diceType' => '8']],
	'edge_hind' => '', 'wounds' => 0, 'fatigue' => 0, 'injuries' => '',
	'weapons' => '', 'spells' => '', 'equipment' => '', 'notes' => ''
];
$sheet->save();
check(DB::$data['skills'] === [['name' => 'Tracking', 'diceType' => 8]], 'Flat skill save');
ob_start();
$sheet->showSkillsEdit();
$html = ob_get_clean();
check(str_contains($html, 'skills[1][name]') && str_contains($html, 'Tracking'), 'Saved skill row');
check(str_contains($html, 'selected="selected">8</option>'), 'Selected die');

ob_start();
hellfrostCharacter::skillEditFormat(2);
check(str_contains(ob_get_clean(), 'skills[2][diceType]'), 'AJAX skill row');
ob_start();
savageworldsCharacter::skillEditFormat(2, ['trait' => 'agi', 'name' => 'Stealth', 'diceType' => 6]);
check(str_contains(ob_get_clean(), 'skills[agi][2][name]'), 'Savage Worlds grouped skill row');

function newItemized($type, $name, $system) {}

echo "PASS: hellfrost save\n";
