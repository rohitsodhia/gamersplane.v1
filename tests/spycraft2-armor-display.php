<?php
// php -d short_open_tag=1 tests/spycraft2-armor-display.php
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
$sheet->checkRows('armor', 'displayArmor', [], []);
$sheet->checkRows('armor', 'displayArmor', [
	['name' => 'Vest', 'reduction' => 0, 'reduct' => '9', 'resist' => '2', 'penalty' => '-1', 'check' => '-2', 'speed' => '30', 'dc' => '12', 'notes' => 'Light'],
	['name' => 'Mail', 'reduct' => '4', 'resist' => '0', 'penalty' => '-3', 'check' => '-4', 'speed' => '20', 'dc' => '15', 'notes' => 'Heavy'],
	['name' => 'Legacy']
], [
	['Vest', '0', '2', '-1', '-2', '30', '12', 'Light'],
	['Mail', '4', '0', '-3', '-4', '20', '15', 'Heavy'],
	['Legacy', '', '', '', '', '', '', '']
]);
echo "PASS: Spycraft 2 armor\n";
