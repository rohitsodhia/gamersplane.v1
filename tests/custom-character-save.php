<?php
// Run: php -d short_open_tag=1 tests/custom-character-save.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/characters/Character.class.php';
require_once FILEROOT . '/includes/characters/custom/customCharacter.class.php';

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Capture the real parent save's bound values without connecting to MySQL.
class DB {
	public static $row;
	public static function conn($name) { return new self(); }
	public function prepare($sql) { return $this; }
	public function execute($values) { self::$row = $values; }
	public function lastInsertId() { return 1; }
}

function checkSave($character, $post, $name, $notes, $bypass = false) {
	$_POST = $post;
	DB::$row = null;
	$character->save($bypass);
	$data = json_decode(DB::$row['data'], true, 512, JSON_THROW_ON_ERROR);
	if (DB::$row['name'] !== $name || $data['notes'] !== $notes) {
		throw new RuntimeException('Unexpected saved fields for ' . json_encode($post));
	}
}

$character = new customCharacter(null, 1);
checkSave($character, ['label' => 'Test', 'system' => 'custom', 'charType' => 'PC'], '', '');
$sheet = '[b]Spell book[/b]';
checkSave($character, ['character' => (object)['name' => ' Mage ', 'notes' => $sheet]], 'Mage', $sheet);
checkSave($character, ['character' => (object)['name' => 'Wizard']], 'Wizard', $sheet);
checkSave($character, ['character' => (object)['notes' => 'Fire']], 'Wizard', 'Fire');
checkSave($character, ['character' => (object)[]], 'Wizard', 'Fire');
checkSave($character, ['character' => (object)['name' => '']], '', 'Fire');
checkSave($character, ['character' => ['name' => 'Mage']], 'Mage', 'Fire');
checkSave($character, ['character' => (object)['notes' => '']], 'Mage', '');

$import = new customCharacter(null, 1);
$import->setName('Imported');
$import->setNotes($sheet);
checkSave($import, ['name' => 'Ignored', 'notes' => ''], 'Imported', $sheet, true);
echo "PASS: blank creation, full and partial updates, clearing and import\n";
