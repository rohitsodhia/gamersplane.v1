<?
	addPackage('forum');
	$postID = intval($_POST['postID'] ?? 0);
	$post = new Post($postID);
	if (!$post->getPostID() || !$post->getThreadID()) { echo 0; exit; }
	$threadManager = new ThreadManager($post->getThreadID());
	if (!$threadManager->thread) { echo 0; exit; }
	$deleteType = ($threadManager->getFirstPostID() == $postID)?'thread':'post';

	if (isset($_POST['delete'])) {
 		if (($threadManager->getPermissions('moderate') || $post->getAuthor('userID') == $currentUser->userID) && $postID != $threadManager->getFirstPostID() && ($threadManager->getPermissions('deletePost') || $threadManager->getThreadProperty('states[publicPosting]'))) {
			try {
				echo $threadManager->deletePost($post) ? 'refresh' : '0';
			} catch (Throwable $error) {
				if (Forum::isLockConflict($error)) { http_response_code(409); echo 'The forum is busy. Please retry.'; exit; }
				throw $error;
			}
		} elseif (($threadManager->getPermissions('moderate') || $post->getAuthor('userID') == $currentUser->userID) && $postID == $threadManager->getFirstPostID() && $threadManager->getPermissions('deleteThread')) {
			try {
				if ($threadManager->deleteThread()) echo $threadManager->getForumProperty('forumID');
				else echo 0;
			} catch (Throwable $error) {
				if (Forum::isLockConflict($error)) { http_response_code(409); echo 'The forum is busy. Please retry.'; exit; }
				throw $error;
			}
		} else echo 0;
	} else echo 0;
?>