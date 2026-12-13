<?
	$forumID = intval($pathOptions[2]);
	$mysql->beginTransaction();
	try {
		if ($forumID !== 0 && $mysql->query("SELECT forumID FROM forums WHERE forumID = {$forumID} FOR UPDATE")->fetchColumn() === false) {
			$mysql->rollBack(); header('Location: /forums/'); exit;
		}

	if ($forumID == 0) {
		$lpPostID = $mysql->query('SELECT MAX(postID) FROM posts')->fetchColumn();
		$mysql->query("DELETE FROM forums_readData_forums WHERE userID = {$currentUser->userID}");
		$mysql->query("DELETE FROM forums_readData_threads WHERE userID = {$currentUser->userID}");
	} else {
		$forums = $mysql->query(
			"WITH RECURSIVE forum_with_children (forumID) AS (
				SELECT
					forumID
				FROM
					forums
				WHERE
					forumID = {$forumID}
				UNION
				SELECT
					f.forumID
				FROM
					forums f
				INNER JOIN forum_with_children c ON f.parentID = c.forumID
			)
			SELECT
				f.forumID, MAX(t.lastPostID) lastPostID
			FROM threads_relPosts tp
			INNER JOIN threads t ON tp.threadID = t.threadID
			INNER JOIN forum_with_children f ON t.forumID = f.forumID
			GROUP BY f.forumID"
		);
		if ($forums->rowCount()) {
			$lpPostID = 0;
			$forumIDs = [];
			while ($forum = $forums->fetch()) {
				$forumIDs[] = $forum['forumID'];
				if ($forum['lastPostID'] > $lpPostID) {
					$lpPostID = $forum['lastPostID'];
				}
			}
			$mysql->query("DELETE FROM forums_readData_forums WHERE userID = {$currentUser->userID} AND forumID IN (" . implode(',', $forumIDs) . ')');
			$mysql->query("DELETE rdt FROM forums_readData_threads rdt INNER JOIN threads t ON rdt.threadID = t.threadID WHERE rdt.userID = {$currentUser->userID} AND t.forumID IN (" . implode(',', $forumIDs) . ')');
		}
	}

	$mysql->query("INSERT forums_readData_forums SET userID = {$currentUser->userID}, forumID = {$forumID}, markedRead = {$lpPostID}");
	$mysql->commit();
	} catch (Throwable $error) { if ($mysql->inTransaction()) $mysql->rollBack(); if ($error instanceof PDOException && in_array((int)($error->errorInfo[1] ?? 0), [1205, 1213])) { http_response_code(409); echo 'The forum is busy. Please retry.'; exit; } throw $error; }

	header('Location: /forums/'.($forumID?$forumID.'/':''));
?>
