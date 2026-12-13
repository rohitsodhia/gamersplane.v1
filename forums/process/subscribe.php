<?
	addPackage('forum');
	if (isset($_GET['forumID']) || isset($_GET['threadID'])) {
		$type = isset($_GET['forumID'])?'f':'t';
		$id = isset($_GET['forumID'])?intval($_GET['forumID']):intval($_GET['threadID']);
		if ($id != 0) {
			$mysql->beginTransaction();
			try {
			$valid = $type === 'f' ? $mysql->query("SELECT forumID FROM forums WHERE forumID = {$id} FOR UPDATE")->fetchColumn() !== false : Forum::lockThreadForWrite($id);
			if (!$valid) { $mysql->rollBack(); header('Location: /forums/'); exit; }
			$checkSub = $mysql->query("SELECT userID FROM forumSubs WHERE userID = {$currentUser->userID} AND `type` = '{$type}' AND ID = {$id}");
			if ($checkSub->rowCount())
				$mysql->query("DELETE FROM forumSubs WHERE userID = {$currentUser->userID} AND `type` = '{$type}' AND ID = {$id}");
			else
				$mysql->query("INSERT INTO forumSubs SET userID = {$currentUser->userID}, `type` = '{$type}', ID = {$id}");
			$mysql->commit();
			} catch (Throwable $error) { if ($mysql->inTransaction()) $mysql->rollBack(); if (Forum::isLockConflict($error)) { http_response_code(409); echo 'The forum is busy. Please retry.'; exit; } throw $error; }
		}

		if ($type == 'f')
			header("Location: /forums/{$id}/");
		else
			header("Location: /forums/thread/{$id}/");
	} else
		header('Location: /forums/')
?>
