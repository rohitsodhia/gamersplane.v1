<?php
	$characterID = intval($pathOptions[1]);
	$noChar = true;

	define('SYSTEM', $pathOptions[0]);
	if (SYSTEM === 'starwarsffg' && isset($_POST['ffgSection'])) {
		require __DIR__ . '/starwarsffg/sectionAction.php';
	}
	if ($systems->verifySystem(SYSTEM)) {
		require_once(FILEROOT . "/includes/packages/" . SYSTEM . "Character.package.php");
		$charClass = Systems::systemClassName(SYSTEM) . 'Character';
		if ($character = new $charClass($characterID)) {
			$active = $character->load();
			if ($active) {
				$getAngular = $mysql->prepare("SELECT angular FROM systems WHERE id = ?");
				$getAngular->execute([SYSTEM]);
				$angular = $getAngular->fetchColumn();
				if ($angular) {
					$dispatchInfo['ngController'] = 'viewCharacter';
					$angular = 'viewCharacter_' . SYSTEM;
				} else {
					$dispatchInfo['ngController'] = null;
					$angular = null;
				}
				$dispatchInfo['title'] = $character->getLabel() . ' | ' . $dispatchInfo['title'];
				$charPermissions = $character->checkPermissions($currentUser->userID);
				if ($charPermissions) {
					$noChar = false;
					$gameID = $character->getGameID();
					if ($charPermissions == 'library') {
						$mysql->query("UPDATE characters SET libraryViews = libraryViews + 1 WHERE characterID = {$characterID} LIMIT 1");
					}
					$favorited = (bool) $mysql->query("SELECT COUNT(*) FROM characterLibrary_favorites WHERE userID = {$currentUser->userID} AND characterID = {$characterID} LIMIT 1")->fetchColumn();
					$addJSFiles[] = 'characters/_sheet.js';
					if (SYSTEM === 'starwarsffg' && $charPermissions === 'edit' && (int) $currentUser->userID > 0) {
						$addJSFiles[] = 'characters/starwarsffg/rows.js';
					}
					if (file_exists(FILEROOT . '/javascript/characters/' . SYSTEM . '/sheet.js')) {
						$addJSFiles[] = 'characters/' . SYSTEM . '/sheet.js';
					}
				}
			} else { header('Location: /characters/my/'); exit; }
		}
	} else { header('Location: /404/'); exit; }
?>
<?php
	if (in_array(SYSTEM, ['custom', 'starwarsffg'])) { $responsivePage = true; }

	require_once(FILEROOT.'/header.php'); ?>
<?php	if (!$noChar) { ?>
		<div class="clearfix"><div id="sheetActions" class="trapezoid facingUp hbMargined floatRight">
<?php		if ($charPermissions == 'edit') { ?>
			<a id="editCharacter" href="/characters/<?=SYSTEM?>/<?=$characterID?>/edit/" class="sprite pencil"></a>
			<a href="/" class="favoriteChar sprite tassel<?=$favorited?'':' off'?>" title="Favorite" alt="Favorite"></a>
<?php		} else { ?>
			<a href="/" class="favoriteChar sprite tassel<?=$favorited?'':' off'?>" title="Favorite" alt="Favorite"></a>
<?php		} ?>
		</div></div>
<?php	} ?>
<?php	if (file_exists(FILEROOT . '/images/logos/' . SYSTEM . '.png')) { ?>
		<div id="charSheetLogo" style="<?=SYSTEM=='custom'?"display:none;":"" ?>"><img src="/images/logos/<?=SYSTEM?>.png"></div>
<?php	} ?>

<?php	if ($noChar) { ?>
		<h2 id="noCharFound">No Character Found</h2>
<?php	} else {
		$characterAvatar = $character->getAvatar(true);
		if ($characterAvatar){?>
			<div class="avatarPreview avatarPreview-<?=SYSTEM?>"><img src="<?=$characterAvatar?>" alt="avatar"/></div>
<?php
		}?>

		<input id="characterID" type="hidden" name="characterID" value="<?=$characterID?>">

		<div id="charDetails" class="<?=$characterAvatar?("avatarSheet avatarSheet-".SYSTEM):""?>" <?=$angular?" ng-controller=\"{$angular}\"":''?>>
		<span id="charDetailsName" style="display:none"><?=$character->getName()?></span>
<?php		$character->showSheet(); ?>
		</div>
<?php	} ?>
<?php	require_once(FILEROOT.'/footer.php'); ?>
