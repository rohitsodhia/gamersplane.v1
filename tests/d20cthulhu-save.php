<?php
// Run: php -d short_open_tag=1 tests/d20cthulhu-save.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/packages/d20cthulhuCharacter.package.php';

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

$sheet = new d20cthulhuCharacter(null, 1);
$_POST = ['system' => 'd20cthulhu', 'label' => 'Test', 'charType' => 'PC'];
$sheet->save();
check(DB::$data['sanity'] === ['max' => 0, 'current' => 0], 'Blank creation');
$_POST = ['sanity' => ['max' => '83', 'current' => '46']];
$sheet->save();
check($sheet->getSanity('max') === 83 && $sheet->getSanity('current') === 46, 'Individual values');
check($sheet->getSanity() === DB::$data['sanity'], 'Stored sanity');
$_POST = ['sanity' => ['current' => '0']];
$sheet->save();
check(DB::$data['sanity'] === ['max' => 83, 'current' => 0], 'Zero and omitted maximum');
check($sheet->setSanity('unknown', 1) === false && $sheet->getSanity('unknown') === false, 'Unknown keys');
$_POST = ['sanity' => ['max' => 95]];
$sheet->save(true);
check(DB::$data['sanity'] === ['max' => 83, 'current' => 0], 'Bypass');

echo "PASS: d20cthulhu save\n";
