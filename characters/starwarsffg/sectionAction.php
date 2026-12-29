<?php
// Loaded by the character page so the existing route also works without a dispatch migration.
if (!defined('FILEROOT')) exit;
require_once FILEROOT . '/includes/packages/starwarsffgCharacter.package.php';
require_once FILEROOT . '/includes/characters/starwarsffg/FfgSection.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function ffgError($status, $message) {
	http_response_code($status);
	exit(json_encode(['error' => $message]));
}

if ((int) $currentUser->userID <= 0 || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
	ffgError(403, 'Sign in with edit permission to change this sheet.');
}
$section = $_POST['ffgSection'];
$action = $_POST['action'] ?? '';
if (!FfgSection::valid($section) || !in_array($action, ['open', 'save'], true)) {
	ffgError(400, 'Unknown section or action.');
}
$bufferLevel = ob_get_level();
try {
	$mysql->beginTransaction();
	$query = $mysql->prepare("SELECT data FROM characters WHERE characterID = ? AND `system` = 'starwarsffg'" . ($action === 'save' ? ' FOR UPDATE' : ''));
	$query->execute([$characterID]);
	$raw = $query->fetchColumn();
	$sheet = new starwarsffgCharacter($characterID);
	if (!$raw || !$sheet->load() || $sheet->checkPermissions($currentUser->userID) !== 'edit') {
		$mysql->rollBack();
		ffgError(403, 'You do not have permission to edit this sheet.');
	}

	$data = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
	$revision = hash('sha256', json_encode($data->$section ?? null, JSON_THROW_ON_ERROR));
	if ($action === 'save') {
		if (($_POST['revision'] ?? '') !== $revision) {
			$mysql->rollBack();
			ffgError(409, 'This section changed elsewhere. Copy your draft, then cancel and reopen the section.');
		}
		$value = is_string($_POST['value'] ?? null) ? json_decode($_POST['value']) : null;
		FfgSection::apply($sheet, $section, $value);
		// Preserve unrelated fields exactly as loaded, including legacy object shapes.
		$data->$section = $sheet->get()[$section];
		$update = $mysql->prepare("UPDATE characters SET data = ? WHERE characterID = ? AND `system` = 'starwarsffg'");
		if (!$update->execute([json_encode($data, JSON_THROW_ON_ERROR), $characterID])) {
			throw new RuntimeException('Update failed');
		}
	}
	ob_start();
	if ($action === 'open') {
		require __DIR__ . '/sectionEditor.php';
	} else {
		require __DIR__ . '/sectionBody.php';
	}
	$response = json_encode(['html' => ob_get_clean(), 'revision' => $revision], JSON_THROW_ON_ERROR);
	if (!$mysql->commit()) {
		throw new RuntimeException('Commit failed');
	}
	echo $response;
} catch (InvalidArgumentException $e) {
	$mysql->rollBack();
	ffgError(422, $e->getMessage());
} catch (Throwable $e) {
	while (ob_get_level() > $bufferLevel) ob_end_clean();
	if ($mysql->inTransaction()) $mysql->rollBack();
	error_log($e->getMessage());
	ffgError(500, 'Could not process this section. Please try again.');
}
exit;
