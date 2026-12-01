<?
	addPackage('forum');
	$threadID = intval($_POST['threadID']);
	$forumID = $mysql->query("SELECT forumID FROM threads WHERE threadID = {$threadID}")->fetchColumn();
	if ($forumID === false) { header('Location: /forums/'); exit; }
	$permissions = $permissions = ForumPermissions::getPermissions($currentUser->userID, $forumID, 'write');

	if ($permissions[$forumID]['write']) {
		try {
			$poll = new ForumPoll($threadID);
		} catch (Exception $e) { header("Location: /forums/thread/{$threadID}"); exit; }
		if (sizeof($poll->getVotesCast()) == 0 || $poll->getAllowRevoting()) {
			$validVotes = array();
			if (is_array($_POST['votes']) && sizeof($_POST['votes']) <= $poll->getOptionsPerUser()) {
				foreach ($_POST['votes'] as $vote) {
					if (in_array($vote, $poll->getOptions())) $validVotes[] = $vote;
				}
			} elseif (intval($_POST['votes']) && $poll->getOptions(intval($_POST['votes']))) $validVotes[] = $_POST['votes'];

			if (sizeof($validVotes)) {
				try { $poll->addVotes($validVotes); }
				catch (Throwable $error) { if (Forum::isLockConflict($error)) { http_response_code(409); echo 'The forum is busy. Please retry.'; exit; } throw $error; }
			}
		}
	}
	
	header("Location: /forums/thread/{$threadID}/");
?>
