<?php
	addPackage('forum');
	function forumPostUnavailable() {
		http_response_code(409);
		echo '<h1>Post not saved</h1><p>The forum or thread is unavailable or busy. Copy your post below before leaving this page, then retry if it is still available.</p>';
		echo '<p>Title: '.htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</p>';
		echo '<textarea rows="20" cols="80">'.htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</textarea>';
		exit;
	}
	function saveForumPost($threadManager, $post, $majorEdit = false, $deletePoll = false) {
		try { return $threadManager->saveThread($post, $majorEdit, $deletePoll); }
		catch (Throwable $error) {
			if (!($error instanceof ForumWriteConflict) && !Forum::isLockConflict($error)) throw $error;
			forumPostUnavailable();
		}
	}

	if (isset($_POST['advanced'])) {
		$_SESSION['postAs'] = $_POST['postAs'];
		$_SESSION['message'] = $_POST['message'];
		// Carry unrolled TOR controls into the full editor, never a client-supplied result.
		$_SESSION['torDraft'] = ['thread' => (int)$_POST['threadID'], 'rows' => []];
		foreach (($_POST['rolls'] ?? []) as $row) {
			if (($row['type'] ?? '') === 'tor') {
				$_SESSION['torDraft']['rows'][] = array_intersect_key($row, array_flip(['type', 'reason', 'roll', 'visibility', 'options']));
			}
		}
		header('Location: /forums/post/' . intval($_POST['threadID']) . '/');
	} elseif (isset($_POST['preview'])) {
		$_SESSION['previewVars'] = $_POST;
		header("Location: {$_POST['postURL']}?preview=1");
	} elseif (isset($_POST['post'])) {
		unset ($_SESSION['errors'], $_SESSION['errorVals'], $_SESSION['errorTime']);

		if (!empty($_POST['threadID'])) {
			$threadID = intval($_POST['threadID']);
			$threadManager = new ThreadManager($threadID);
			if (!$threadManager->thread) forumPostUnavailable();
			if (!$threadManager->getPermissions('write') || ($locked && $threadManager->getPermissions('moderate'))) { header('Location: /forums/'.$forumID.'/'); exit; }
		}

		$minorChange=false;
		if (!empty($_POST['edit'])) {
			$postID = intval($_POST['edit']);
			$post = new Post($postID);
			if (!$post->getPostID() || !$post->getThreadID()) forumPostUnavailable();
			$threadID = intval($post->threadID);
			$minorChange=isset($_POST['minorChange']);
		} else {
			$post = new Post();
		}
		$post->setTitle($_POST['title']);
		$post->setPostAs($_POST['postAs'] ?? null);
		$message = $_POST['message'];
		if (isset($threadID)) {
			$gameID = (int) $mysql->query("SELECT f.gameID FROM threads t INNER JOIN forums f ON t.forumID = f.forumID WHERE t.threadID = {$threadID} LIMIT 1")->fetchColumn();
		} elseif (isset($_POST['new'])) {
			$gameID = (int) $mysql->query("SELECT gameID FROM forums f WHERE forumID = ".intval($_POST['new'])." LIMIT 1")->fetchColumn();
		}

		if (preg_match_all('/\[(note|private)="?(\w[\w +;,]+?)"?](.*?)\[\/(note|private)\]/ms', $message, $matches, PREG_SET_ORDER)) {
			$allUsers = [];
			foreach ($matches as $match) {
				foreach (preg_split('/[^\w]+/', $match[2]) as $eachUser) {
					$allUsers[] = $eachUser;
				}
			}
			$allUsers = array_unique($allUsers);
			$userCheck = $mysql->prepare('SELECT username FROM users WHERE LOWER(username) = :username');
			foreach ($allUsers as $key => $username) {
				$userCheck->bindValue(':username', strtolower($username));
				$userCheck->execute();
				if (!$userCheck->rowCount()) {
					unset($allUsers[$key]);
				} else {
					$allUsers[$key] = $userCheck->fetchColumn();
				}
			}
			foreach ($matches as $match) {
				$matchUsers = preg_split('/[^\w]+/', $match[2]);
				$validUsers = [];
				foreach ($matchUsers as $user) {
					foreach ($allUsers as $realUser) {
						if (strtolower($user) == strtolower($realUser)) {
							$validUsers[] = $realUser;
						}
					}
				}
				$validNote = preg_replace('/\['.$match[1].'.*?\]/', '['.$match[1].'="'.implode(',', $validUsers).'"]', $match[0]);
				$message = str_replace($match[0], $validNote, $message);
			}
		}
		$post->setMessage($message);

		$rolls = [];
		$draws = [];

		if (array_key_exists('rolls', $_POST) && sizeof($_POST['rolls'])) { foreach ($_POST['rolls'] as $num => $roll) {
			$cleanedRoll = [];
			if (strlen($roll['roll'])) {
				$rollObj = RollFactory::getRoll($roll['type']);
				if (!isset($roll['options'])) $roll['options'] = [];
				$rollObj->newRoll($roll['roll'], $roll['options']);
				$rollObj->roll();
				$rollObj->setReason($roll['reason']);
				$rollObj->setVisibility($roll['visibility']);
				$rollObj->setModifier($roll['modifier']);
				$post->addRollObj($rollObj);
			}
		} }

		if (array_key_exists('decks', $_POST) && sizeof($_POST['decks'])) {
			$getDecks = $mysql->query("SELECT decks.* FROM decks LEFT JOIN deckPermissions ON decks.deckID = deckPermissions.deckID LEFT JOIN players ON decks.gameID = players.gameID AND players.isGM = TRUE WHERE decks.gameID = {$gameID} AND (deckPermissions.userID = {$currentUser->userID} OR players.userID = {$currentUser->userID})");
			if ($getDecks->rowCount()) {
				$draws = array_filter($_POST['decks'], function($value) { return intval($value['draw']) > 0 ? true : false; });
				$decks = [];
				foreach ($getDecks->fetchAll() as $deck) {
					if (array_key_exists((int) $deck['deckID'], $draws)) {
						$decks[$deck['deckID']] = $deck;
					}
				}
				foreach ($draws as $deckID => $draw) {
					if ($draw['draw'] > 0) {
						$deck = json_decode($decks[$deckID]['deck']);
						if (strlen($draw['reason']) == 0) {
							$_SESSION['errors']['noDrawReason'] = 1;
							break;
						} elseif ($decks[$deckID]['position'] + $draw['draw'] - 1 > sizeof($deck)) {
							$_SESSION['errors']['overdrawn'] = 1;
							break;
						}

						$draw['cardsDrawn'] = [];
						for ($count = $decks[$deckID]['position']; $count <= $decks[$deckID]['position'] + $draw['draw'] - 1; $count++) {
							$draw['cardsDrawn'][] = $deck[$count - 1];
						}
						$draw['cardsDrawn'] = implode('~', $draw['cardsDrawn']);
						$draw['reason'] = sanitizeString($draw['reason']);
						$draw['type'] = $decks[$deckID]['type'];
						$post->addDraw($deckID, $draw);
					}
				}
			}
		}

		$formErrors->clearErrors();

		if ($_POST['new']) {
			$forumID = intval($_POST['new']);
			$threadManager = new ThreadManager(null, $forumID);
			if (!isset($threadManager->forumManager->forums[$forumID])) forumPostUnavailable();

			if (!$threadManager->getPermissions('createThread')) { header('Location: /forums/'.$forumID); exit; }
			$threadManager->thread->setState('sticky', isset($_POST['sticky']) && $threadManager->getPermissions('moderate') ? true : false);
			$threadManager->thread->setState('locked', isset($_POST['locked']) && $threadManager->getPermissions('moderate') ? true : false);
			$threadManager->thread->setState('publicPosting', isset($_POST['publicPosting']) && $threadManager->getPermissions('moderate') ? true : false);
			$threadManager->thread->setAllowRolls(isset($_POST['allowRolls']) && $threadManager->getPermissions('addRolls') ? true : false);
			$threadManager->thread->setAllowDraws(isset($_POST['allowDraws']) && $threadManager->getPermissions('addRolls') ? true : false);
			$threadManager->thread->setDiscordWebhook(isset($_POST['discordWebhook']) && $threadManager->getPermissions('moderate') ? $_POST['discordWebhook'] : null);

			if (strlen($post->getTitle()) == 0) {
				$formErrors->addError('noTitle');
			}
			if (strlen($post->getMessage()) == 0) {
				$formErrors->addError('noMessage');
			}

			$threadManager->thread->poll->setQuestion($_POST['poll']);
			$threadManager->thread->poll->parseOptions($_POST['pollOptions']);
			if (strlen($threadManager->thread->poll->getQuestion()) && sizeof($threadManager->thread->poll->getOptions())) {
				if (strlen($threadManager->thread->poll->getQuestion()) == 0 && sizeof($threadManager->thread->poll->getOptions()) != 0) {
					$formErrors->addError('noQuestion');
				}
				if (strlen($threadManager->thread->poll->getQuestion()) && sizeof($threadManager->thread->poll->getOptions()) <= 1) {
					$formErrors->addError('noOptions');
				}
				$threadManager->thread->poll->setOptionsPerUser($_POST['optionsPerUser']);
				if ($threadManager->thread->poll->getOptionsPerUser() == 0) {
					$formErrors->addError('noOptionsPerUser');
				}
				$threadManager->thread->poll->setAllowRevoting($_POST['allowRevoting']);
			}

			if ($formErrors->errorsExist()) {
				$formErrors->setErrors('post', $_POST);
				header('Location: /forums/newThread/'.$forumID.'/?errors=1');
				exit;
			} else {
				$postID = saveForumPost($threadManager, $post);
			}
		} elseif ($_POST['threadID']) {
			$threadID = intval($_POST['threadID']);

			$post->setThreadID($threadID);
			if (strlen($post->getTitle()) == 0) {
				$title = $threadManager->getThreadProperty('title');
			}
			if (strlen($post->getMessage()) == 0) {
				$formErrors->addError('noMessage');
			}

			if ($formErrors->errorsExist()) {
				$formErrors->setErrors('post', $_POST);
				header('Location: /forums/post/'.$threadID.'/?errors=1' );
				exit;
			} else {
				$postID = saveForumPost($threadManager, $post);
			}
		} elseif ($_POST['edit']) {
			$threadManager = new ThreadManager($post->getThreadID());
			if (!$threadManager->thread) forumPostUnavailable();
			$firstPost = $threadManager->getThreadProperty('firstPostID') == $post->getPostID() ? true : false;

			if (!(($post->getAuthor('userID') == $currentUser->userID && ($threadManager->getPermissions('editPost')||$threadManager->thread->getStates('publicPosting')) && !$threadManager->thread->getStates('locked')) || $threadManager->getPermissions('moderate'))) { header('Location: /forums/thread/' . $post->getThreadID() . '/'); exit; }

			if ($firstPost && strlen($post->getTitle()) == 0) {
				$formErrors->addError('noTitle');
			}
			if (strlen($post->getMessage()) == 0) {
				$formErrors->addError('noMessage');
			}

			if ($firstPost) {
				$threadManager->thread->setState('sticky', isset($_POST['sticky']) && $threadManager->getPermissions('moderate') ? true : false);
				$threadManager->thread->setState('locked', isset($_POST['locked']) && $threadManager->getPermissions('moderate') ? true : false);
				$threadManager->thread->setState('publicPosting', isset($_POST['publicPosting']) && $threadManager->getPermissions('moderate') ? true : false);
				$threadManager->thread->setAllowRolls(isset($_POST['allowRolls']) && $threadManager->getPermissions('addRolls') ? true : false);
				$threadManager->thread->setAllowDraws(isset($_POST['allowDraws']) && $threadManager->getPermissions('addRolls') ? true : false);
				$threadManager->thread->setDiscordWebhook(isset($_POST['discordWebhook']) && $threadManager->getPermissions('moderate') ? $_POST['discordWebhook'] : null);

				if (!isset($_POST['deletePoll'])) {
					$threadManager->thread->poll->setQuestion($_POST['poll']);
					$threadManager->thread->poll->parseOptions($_POST['pollOptions']);
					if (strlen($threadManager->thread->poll->getQuestion()) && sizeof($threadManager->thread->poll->getOptions())) {
						if (strlen($threadManager->thread->poll->getQuestion()) == 0 && sizeof($threadManager->thread->poll->getOptions()) != 0) {
							$formErrors->addError('noQuestion');
						}
						if (strlen($threadManager->thread->poll->getQuestion()) && sizeof($threadManager->thread->poll->getOptions()) <= 1) {
							$formErrors->addError('noOptions');
						}
						$threadManager->thread->poll->setOptionsPerUser($_POST['optionsPerUser']);
						if ($threadManager->thread->poll->getOptionsPerUser() == 0) {
							$formErrors->addError('noOptionsPerUser');
						}
						$threadManager->thread->poll->setAllowRevoting($_POST['allowRevoting']);
					}
				}
			}

			if ($formErrors->errorsExist()) {
				$formErrors->setErrors('post', $_POST);
				header('Location: /forums/editPost/'.$post->getPostID().'/?errors=1');
				exit;
			} else {
				if (((time() + 300) > strtotime($post->getDatePosted()) || (time() + 60) > strtotime($post->getLastEdit())) && !$threadManager->getPermissions('moderate') && $post->getModified()) {
					$edited = true;
					$post->updateEdited();
				}

				if ($firstPost) {
					$threadManager->thread->setState('sticky', isset($_POST['sticky']) && $threadManager->getPermissions('moderate') ? true : false);
					$threadManager->thread->setState('locked', isset($_POST['locked']) && $threadManager->getPermissions('moderate') ? true : false);
					$threadManager->thread->setState('publicPosting', isset($_POST['publicPosting']) && $threadManager->getPermissions('moderate') ? true : false);
					$threadManager->thread->setAllowRolls(isset($_POST['allowRolls']) && $threadManager->getPermissions('addRolls') ? true : false);
					$threadManager->thread->setAllowDraws(isset($_POST['allowDraws']) && $threadManager->getPermissions('addDraws') ? true : false);
					$threadManager->thread->setDiscordWebhook(isset($_POST['discordWebhook']) && $threadManager->getPermissions('moderate') ? $_POST['discordWebhook'] : null);

				} else {
					$allowRolls = $postInfo['allowRolls'];
					$allowDraws = $postInfo['allowDraws'];

				}

				saveForumPost($threadManager, $post, !$minorChange, $firstPost && isset($_POST['deletePoll']));

				if (isset($_POST['nVisibility'])) {
					foreach ($_POST['nVisibility'] as $rollID => $nVisibility) {
						if (intval($nVisibility) != intval($_POST['oVisibility'][$rollID])) {
							$mysql->query('UPDATE rolls SET visibility = ' . intval($nVisibility) . " WHERE rollID = $rollID");
						}
					}
				}
			}
		}

		if (!isset($_POST['edit']) || !$minorChange) {
			$subbedUsers = $mysql->query("SELECT u.email FROM forumSubs s INNER JOIN users u ON s.userID = u.userID WHERE s.userID <> {$currentUser->userID} AND ((s.`type` = 'f' AND s.ID = {$threadManager->getThreadProperty('forumID')}) OR (s.`type` = 't' AND s.ID = {$threadManager->getThreadID()}))");
			$subs = [];
			if ($subbedUsers->rowCount()) {
				foreach ($subbedUsers as $user) {
					$subs[] = $user['email'];
				}
			}
			if (sizeof($subs)) {
				$subs = array_unique($subs);
				ob_start();
				if(!isset($_POST['edit'])){
					include('forums/process/threadSubEmail.php');
				} else {
					include('forums/process/majorEditSubEmail.php');
				}
				$email = ob_get_contents();
				ob_end_clean();

				$mail = getMailObj();
				$mail->Subject = "New Posts";
				$mail->msgHTML($email);

				foreach ($subs as $sub) {
					$mail->clearAddresses();
					$mail->addAddress($sub);
					$mail->send();
				}
			}
		}

		header('Location: /forums/thread/' . $threadManager->threadID . '/?p=' . $post->getPostID() . '#p' . $post->getPostID());
	} else header('Location: /forums/thread/' . $threadID);
?>
