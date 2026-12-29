<?php
// php -d short_open_tag=1 tests/spycraft2-editor.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/Systems.class.php';
addPackage('spycraft2Character');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

function renderRow($callback, ...$args) {
	ob_start();
	try {
		$callback(...$args);
		return ob_get_contents();
	} finally {
		ob_end_clean();
	}
}

function expectMarkup($ok, $message) {
	if (!$ok) throw new RuntimeException($message);
}

$sheet = new spycraft2Character(null, 1);
$weapons = renderRow([$sheet, 'showWeaponsEdit'], 2);
expectMarkup(substr_count($weapons, 'name="weapons[0]') === 9 && substr_count($weapons, 'name="weapons[1]') === 9, 'two weapons');
$weapon = renderRow([$sheet, 'weaponEditFormat'], 3, ['name' => 'Bow', 'ab' => 0]);
expectMarkup(str_contains($weapon, 'weapons[3][ab]" value="0"') && str_contains($weapon, 'value="Bow"'), 'partial weapon');
$sheet->addWeapon(['name' => 'Bow', 'ab' => '0', 'damage' => '1d6', 'recoil' => '0', 'et' => '1/20',
	'range' => '60', 'type' => 'P', 'size' => 'M', 'notes' => 'Keep']);
expectMarkup(str_contains(renderRow([$sheet, 'showWeaponsEdit'], 2), 'weapons[0][notes]" value="Keep"'), 'complete weapon');

$empty = renderRow([$sheet, 'weaponEditFormat'], 3);
expectMarkup(substr_count($empty, 'name="weapons[3]') === 9, 'added weapon');

// Run with --full after #313 and #314 supply the armor and skill defaults.
if (in_array('--full', $argv, true)) {
	$skills = renderRow([$sheet, 'showSkillsEdit']);
	$armor = renderRow([$sheet, 'showArmorEdit'], 1);
	expectMarkup(substr_count($skills, 'name="skills[1]') === 7, 'one skill');
	expectMarkup(substr_count($armor, 'name="armor[0]') === 8, 'one armor');
	expectMarkup(str_contains($skills, 'value="n/a" selected'), 'secondary default');
	$skill = renderRow([$sheet, 'skillEditFormat'], 'n1', ['stat_2' => 'dex', 'misc' => '0']);
	expectMarkup(str_contains($skill, 'skills[n1][misc]" value="0"') && str_contains($skill, 'value="dex" selected'), 'secondary selection');
	$armor = renderRow([$sheet, 'armorEditFormat'], 2, ['reduction' => 0]);
	expectMarkup(str_contains($armor, 'armor[2][reduction]" value="0"'), 'partial armor');
}
echo "PASS: Spycraft 2 editor\n";
