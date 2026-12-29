<?php
// php -d short_open_tag=1 tests/spycraft2-weapons-display.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/Systems.class.php';
addPackage('spycraft2Character');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

// Supply stored records independently of editor validation, including legacy keys.
class EquipmentSheet extends spycraft2Character {
	public function checkRows($collection, $method, $rows, $expected) {
		$this->$collection = $rows;
		ob_start();
		try {
			$this->$method();
			$html = ob_get_contents();
		} finally {
			ob_end_clean();
		}
		if ($this->$collection !== $rows) throw new RuntimeException("$method changed saved data");
		$actual = [];
		if (trim($html) !== '') {
			$doc = new DOMDocument();
			$doc->loadHTML($html);
			foreach ($doc->getElementsByTagName('div') as $div) {
				if (!in_array($div->getAttribute('class'), ['weapon', 'armor'], true)) continue;
				$cells = [];
				foreach ($div->getElementsByTagName('span') as $cell) $cells[] = $cell->textContent;
				$actual[] = $cells;
			}
		}
		if ($actual !== $expected) throw new RuntimeException("$method returned " . json_encode($actual));
	}
}

$sheet = new EquipmentSheet(null, 1);
$sheet->checkRows('weapons', 'displayWeapons', [], []);
$sheet->checkRows('weapons', 'displayWeapons', [
	['name' => 'Bow', 'ab' => 0, 'damage' => '1d6', 'recoil' => 0, 'et' => '1/20', 'range' => '60', 'type' => 'P', 'size' => 'M', 'notes' => 'First'],
	['name' => 'Sling', 'ab' => '+2', 'damage' => '1d4', 'recoil' => '2', 'et' => '2/19', 'range' => '30', 'type' => 'B', 'size' => 'S', 'notes' => 'Second'],
	['name' => 'Legacy']
], [
	['Bow', '0', '1d6', '0', '1/20', '60', 'P', 'M', 'First'],
	['Sling', '+2', '1d4', '2', '2/19', '30', 'B', 'S', 'Second'],
	['Legacy', '', '', '', '', '', '', '', '']
]);
echo "PASS: Spycraft 2 weapons\n";
