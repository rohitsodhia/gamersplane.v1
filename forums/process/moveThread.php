<?
	if (isset($_POST['add'])) {
		addPackage('forum');
		$threadID = intval($_POST['threadID']);
		if (!$threadID) { header('Location: /forums'); exit; }

		$threadManager = new ThreadManager($threadID);
		if ($threadManager->getPermissions('admin') == false) { header('Location: /403'); exit; }

		$cForumID = $mysql->query("SELECT forumID FROM threads WHERE threadID = {$threadID}")->fetchColumn();
		$destinationID = intval($_POST['forumID']);
		$mysql->beginTransaction();
		try {
		if (!Forum::lockTreeChanges([(int)$cForumID, $destinationID])) { $mysql->rollBack(); header('Location: /forums/'); exit; }
		$forumIDs = array_unique([(int)$cForumID, $destinationID]); sort($forumIDs, SORT_NUMERIC);
		$locked = $mysql->query('SELECT forumID FROM forums WHERE forumID IN ('.implode(',', $forumIDs).') ORDER BY forumID FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
		$actualForum = $mysql->query("SELECT forumID FROM threads WHERE threadID = {$threadID} FOR UPDATE")->fetchColumn();
		if (count($locked) !== count($forumIDs) || $actualForum === false || (int)$actualForum !== (int)$cForumID) { $mysql->rollBack(); header('Location: /forums/'); exit; }
		$mysql->query("UPDATE threads SET forumID = $destinationID WHERE threadID = {$threadID}");
		$mysql->query("UPDATE forums SET threadCount = threadCount - 1 WHERE forumID = {$cForumID}");
		$mysql->query("UPDATE forums SET threadCount = threadCount + 1 WHERE forumID = {$destinationID}");
		$mysql->commit();
		} catch (Throwable $error) {
			if ($mysql->inTransaction()) $mysql->rollBack();
			if (Forum::isLockConflict($error)) { http_response_code(409); echo 'The forum is busy. Please retry the move.'; exit; }
			throw $error;
		}

		header("Location: /forums/thread/{$threadID}/");
	} else
		header('Location: /forums/');
?>
