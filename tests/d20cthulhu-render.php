<?php
// Run: php -d short_open_tag=1 tests/d20cthulhu-render.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
addPackage('d20cthulhuCharacter');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

class RenderFixture extends d20cthulhuCharacter {
	// Isolate weapon and modifier rendering from #291 and #296.
	public function getSanity($key = null) { return 0; }
	public function getAttackBonus($key = null, $type = null) {
		return $key === 'total' ? 0 : parent::getAttackBonus($key, $type);
	}

	public function render($weapons, $editor) {
		$this->weapons = $weapons;
		ob_start();
		if ($editor) {
			$this->showWeaponsEdit(2);
		} else {
			include FILEROOT . '/characters/d20cthulhu/sheet.php';
		}
		return ob_get_clean();
	}
}

$sheet = new RenderFixture(null, 1);
$sheet->setName('Test');
$sheet->setNotes('');
$sheet->setStat('str', 16);
$sheet->setStat('dex', 8);
$old = ['name' => 'Cane', 'ab' => 0, 'damage' => '1d4'];
$full = ['name' => 'Club', 'ab' => 2, 'damage' => '1d6', 'crit' => '20',
	'range' => '10', 'type' => 'B', 'size' => 'M', 'notes' => 'Oak'];
foreach ([[], [$old], [$old, $full], [$old, $full, $full]] as $weapons) {
	$html = $sheet->render($weapons, true);
	if (substr_count($html, 'class="weapon"') !== max(2, count($weapons))) {
		throw new RuntimeException('Incorrect weapon row count');
	}
	for ($i = 0; $i < max(2, count($weapons)); $i++) {
		foreach (array_keys($full) as $key) {
			$value = $weapons[$i][$key] ?? '';
			if (!str_contains($html, 'name="weapons['.$i.']['.$key.']" value="'.$value.'"')) {
				throw new RuntimeException("Unexpected weapon $i field $key");
			}
		}
	}
	$html = $sheet->render($weapons, false);
	foreach (['str' => '+3', 'dex' => '-1', 'con' => '+0', 'int' => '+0', 'wis' => '+0', 'cha' => '+0'] as $stat => $mod) {
		if (!str_contains($html, 'id="'.$stat.'Modifier">'.$mod.'</span>')) {
			throw new RuntimeException("Incorrect modifier for $stat");
		}
	}
}
echo "PASS: d20 Cthulhu weapon rows and stat modifiers\n";
