<?php
// Run: php -d short_open_tag=1 tests/d20-attack-totals.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

function checkTotals($sheet, $melee, $ranged) {
	foreach (['melee' => $melee, 'ranged' => $ranged] as $type => $expected) {
		$actual = $sheet->getAttackBonus('total', $type);
		if (!is_numeric($actual) || $actual != $expected) {
			throw new RuntimeException(get_class($sheet) . " $type expected $expected, got $actual");
		}
	}
}

foreach (['d20cthulhu', 'dnd3', 'pathfinder', 'spycraft', 'spycraft2'] as $system) {
	addPackage($system . 'Character');
	$class = $system . 'Character';
	$sheet = new $class(null, 1);
	$sheet->setStat('str', 16);
	$sheet->setStat('dex', 14);
	$sheet->setAttackBonus('base', 5);
	$sheet->setAttackBonus('misc', 4, 'melee');
	$sheet->setAttackBonus('misc', 1, 'ranged');
	checkTotals($sheet, 12, 8);

	$sheet->setStat('wis', 8);
	$sheet->setAttackBonus('stat', 'wis', 'melee');
	$sheet->setAttackBonus('stat', 'str', 'ranged');
	$sheet->setAttackBonus('misc', -2, 'melee');
	$sheet->setAttackBonus('misc', 0, 'ranged');
	checkTotals($sheet, 2, 8);
	$sheet->setAttackBonus('base', 0);
	checkTotals($sheet, -3, 3);
	if ($system === 'dnd3' || $system === 'pathfinder') {
		$sheet->setSize(-1);
		checkTotals($sheet, -4, 2);
	}
	echo "PASS: $system attack totals\n";
}
