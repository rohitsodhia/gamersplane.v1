<?php
// php -d short_open_tag=1 tests/spycraft2-focuses.php
if (PHP_SAPI !== 'cli') exit;
define('FILEROOT', dirname(__DIR__));
require_once FILEROOT . '/api/functions.php';
require_once FILEROOT . '/includes/Systems.class.php';
addPackage('spycraft2Character');

set_error_handler(function ($severity, $message, $file, $line) {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

function renderFocuses($sheet) {
	$before = $sheet->get()['focuses'];
	ob_start();
	try {
		$sheet->displayFocuses();
		$html = ob_get_contents();
	} finally {
		ob_end_clean();
	}
	if ($sheet->get()['focuses'] !== $before) throw new RuntimeException('Rendering changed stored Focus rows');
	return $html;
}

function checkFocusRows($sheet, $expected) {
	$html = renderFocuses($sheet);
	if ($html !== renderFocuses($sheet)) throw new RuntimeException('Unstable Focus IDs');
	$doc = new DOMDocument();
	$doc->loadHTML($html);
	$xpath = new DOMXPath($doc);
	$rows = [];
	foreach ($xpath->query('//div[contains(@class, "focus ")]') as $row) {
		$rows[] = [$row->getAttribute('id'), trim($row->textContent), $xpath->query('.//*[@class="sprite check"]', $row)->length];
	}
	if ($rows !== $expected) throw new RuntimeException('Unexpected Focus rows: ' . json_encode($rows));
}

$sheet = new spycraft2Character(null, 1);
if (!str_contains(renderFocuses($sheet), 'id="noFocuses"')) throw new RuntimeException('Missing empty state');
$sheet->addFocus(['name' => 'Pilot', 'forte' => true]);
$sheet->addFocus(['name' => 'Drive', 'forte' => false]);
checkFocusRows($sheet, [['focus_row_0', 'Pilot', 1], ['focus_row_1', 'Drive', 0]]);

// A later stored ID takes priority over an earlier generated fallback.
$sheet = new spycraft2Character(null, 1);
foreach (['', 'row_0', 0, '0', null, 'a"&b'] as $index => $id) {
	$sheet->addFocus(['focusID' => $id, 'name' => 'Test' . $index, 'forte' => false]);
}
checkFocusRows($sheet, [
	['focus_row_0_1', 'Test0', 0], ['focus_row_0', 'Test1', 0],
	['focus_0', 'Test2', 0], ['focus_row_3', 'Test3', 0],
	['focus_row_4', 'Test4', 0], ['focus_a"&b', 'Test5', 0]
]);
echo "PASS: Spycraft 2 Focus IDs, names, Forte indicators and unchanged data\n";
