<?
	class Forum {
		protected $forumID;
		protected $title;
		protected $description;
		protected $forumType;
		protected $parentID;
		protected $depth;
		protected $childCount;
		protected $order;
		protected $gameID = null;
		protected $threadCount;

		protected $postCount;
		protected $lastPost = null;
		protected $markedRead = 0;
		protected $anyRead = false;
		protected $newPosts = false;

		protected $permissions = array();
		protected $children = array();
		protected $threads = array();

		public function __construct($forumID = null, $forumData = null) {
			if ($forumID === null) return true;

			$this->forumID = (int) $forumID;
			foreach (get_object_vars($this) as $key => $value) {
				if (in_array($key, array('children', 'threads', 'lastPost'))) continue;
				if (is_array($forumData) && !array_key_exists($key, $forumData)) continue;//throw new Exception('Missing data for '.$this->forumID.': '.$key);
				$this->__set($key, $forumData[$key]);
			}
			if (isset($forumData['lastPostID'])) {
				$this->lastPost = new stdClass();
				$this->lastPost->postID = $forumData['lastPostID'];
				$this->lastPost->userID = $forumData['userID'];
				$this->lastPost->username = $forumData['username'];
				$this->lastPost->datePosted = $forumData['datePosted'];
			}
		}

		public function __set($key, $value) {
			if (in_array($key, array('forumID', 'parentID', 'depth', 'childCount', 'order', 'threadCount', 'postCount', 'markedRead')) && $value != null)
				$this->$key = intval($value);
			elseif (in_array($key, array('title', 'description', 'permissions')))
				$this->$key = $value;
			elseif ($key == 'forumType' && in_array(strtolower((string) $value), array('f', 'c')))
				$this->forumType = strtolower($value);
			elseif (in_array($key, ['newPosts', 'anyRead']))
				$this->$key = $value ? true : false;
			elseif ($key == 'gameID' && (intval($value) || $value == null))
				$this->gameID = $value != null ? intval($value) : null;
		}

		public function __get($key) {
			if (isset($this->$key))
				return $this->$key;
		}

		public function getForumID() {
			return $this->forumID;
		}

		public function getTitle($pr = false) {
			if ($pr)
				return printReady($this->title);
			else
				return $this->title;
		}

		public function getDescription($pr = false) {
			if ($pr)
				return printReady($this->description);
			else
				return $this->description;
		}

		public function getType() {
			return $this->forumType;
		}

		public function getParentID() {
			return $this->parentID;
		}

		public function getPermissions($permission = null) {
			if (is_array($this->permissions) && array_key_exists($permission, $this->permissions))
				return $this->permissions[$permission];
			else
				return $this->permissions;
		}

		public function setChild($childID, $order) {
			$this->children[$order] = $childID;
		}

		public function unsetChild($forumID) {
			unset($this->children[array_search($forumID, $this->children)]);
		}

		public function getChildren() {
			return $this->children;
		}

		public function sortChildren() {
			ksort($this->children);
		}

		public function getGameID() {
			return $this->gameID;
		}

		public function isGameForum() {
			return $this->gameID?true:false;
		}

		public function getMarkedRead() {
			return $this->markedRead;
		}

		public function getThreads($page = 1) {
			global $currentUser, $mysql;

			$page = intval($page) > 0?intval($page):1;
			$offset = ($page - 1) * PAGINATE_PER_PAGE;

			$threads = $mysql->query("SELECT t.threadID, t.locked, t.sticky, t.publicPosting, fp.title, fp.authorID, tAuthor.username authorUsername, fp.datePosted, lp.postID lp_postID, lp.authorID lp_authorID, lAuthor.username lp_username, lp.datePosted lp_datePosted, t.postCount, rd.lastRead lastRead FROM threads t INNER JOIN posts fp ON t.firstPostID = fp.postID INNER JOIN users tAuthor ON fp.authorID = tAuthor.userID LEFT JOIN posts lp ON t.lastPostID = lp.postID LEFT JOIN users lAuthor ON lp.authorID = lAuthor.userID LEFT JOIN forums_readData_threads rd ON t.threadID = rd.threadID AND rd.userID = {$currentUser->userID} WHERE t.forumID = {$this->forumID} ORDER BY t.sticky DESC, lp.datePosted DESC LIMIT {$offset}, ".PAGINATE_PER_PAGE);
			foreach ($threads as $thread)
				$this->threads[] = new Thread($thread);
		}

		// Lock ancestors before descendants. Shared ancestor locks let sibling
		// operations proceed, while an exclusive target lock excludes deletion.
		public static function lockTreeChanges($forumIDs) {
			global $mysql;
			if (!$mysql->inTransaction()) throw new LogicException('Forum tree lock requires a transaction');
			$targets = array_fill_keys(array_map('intval', $forumIDs), true);
			$paths = [];
			foreach ($targets as $forumID => $_) {
				$current = $forumID;
				$visited = [];
				$path = [];
				while (true) {
					if (isset($visited[$current])) throw new RuntimeException('Forum hierarchy contains a cycle');
					$visited[$current] = true;
					$row = $mysql->query("SELECT parentID FROM forums WHERE forumID = {$current}")->fetch(PDO::FETCH_ASSOC);
					if ($row === false) return false;
					$path[] = $current;
					$parent = $row['parentID'];
					if ($parent === null || in_array((int)$parent, [0, 1, 2], true)) break;
					$current = (int)$parent;
				}
				$paths[] = array_reverse($path);
			}
			$levels = [];
			foreach ($paths as $path) foreach ($path as $depth => $id) $levels[$id] = $depth;
			uksort($levels, function ($a, $b) use ($levels) { return ($levels[$a] <=> $levels[$b]) ?: ($a <=> $b); });
			foreach ($levels as $id => $_) {
				$mode = isset($targets[$id]) ? 'FOR UPDATE' : 'FOR SHARE';
				if ($mysql->query("SELECT forumID FROM forums WHERE forumID = {$id} {$mode}")->fetchColumn() === false) return false;
			}
			return true;
		}

		public static function isLockConflict($error) {
			return $error instanceof PDOException && in_array((int)($error->errorInfo[1] ?? 0), [1205, 1213], true);
		}

		public static function lockThreadForWrite($threadID) {
			global $mysql;
			$threadID = (int)$threadID;
			$forumID = $mysql->query("SELECT forumID FROM threads WHERE threadID = {$threadID}")->fetchColumn();
			if ($forumID === false) return false;
			$forumID = (int)$forumID;
			if ($mysql->query("SELECT forumID FROM forums WHERE forumID = {$forumID} FOR UPDATE")->fetchColumn() === false) return false;
			$actual = $mysql->query("SELECT forumID FROM threads WHERE threadID = {$threadID} FOR UPDATE")->fetchColumn();
			return $actual !== false && (int)$actual === $forumID;
		}

		private static $deletionTransactionConnection = null;

		// Callers that need atomic writes with deletion must start here, before
		// any transaction or external side effects. SQL errors must escape the
		// callback. Retry the entire operation after a deadlock, not one statement.
		public static function withDeletionTransaction(callable $operation) {
			global $mysql;
			if ($mysql->inTransaction()) throw new LogicException('Forum deletion transaction must start outside an existing transaction');
			$guard = 'forum_transaction_' . bin2hex(random_bytes(8));
			$mysql->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
			$mysql->beginTransaction();
			self::$deletionTransactionConnection = $mysql;
			try {
				$mysql->exec("SAVEPOINT {$guard}");
				$result = $operation();
				if (!$mysql->inTransaction()) throw new LogicException('Forum deletion transaction ended inside callback');
				$mysql->exec("RELEASE SAVEPOINT {$guard}");
				$mysql->commit();
				return $result;
			} catch (Throwable $error) {
				if ($mysql->inTransaction()) {
					try { $mysql->rollBack(); } catch (Throwable $rollbackError) { }
				}
				throw $error;
			} finally { self::$deletionTransactionConnection = null; }
		}

		public function deleteForum() {
			global $mysql;

			$ownTransaction = !$mysql->inTransaction();
			if ($ownTransaction && self::$deletionTransactionConnection === $mysql) throw new LogicException('Forum deletion transaction has ended');
			if (!$ownTransaction && self::$deletionTransactionConnection !== $mysql) throw new LogicException('Use Forum::withDeletionTransaction for caller-owned writes');
			$savepoint = 'forum_delete_' . bin2hex(random_bytes(8));
			if ($ownTransaction) {
				$mysql->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
				$mysql->beginTransaction();
			} else $mysql->exec("SAVEPOINT {$savepoint}");
			try {
				// Protect the selected subtree without excluding sibling operations.
				if (!Forum::lockTreeChanges([$this->forumID])) { if ($ownTransaction) $mysql->commit(); else $mysql->exec("RELEASE SAVEPOINT {$savepoint}"); return; }
				// Lock each parent before discovering its children. Subforum creation
				// takes the same parent lock and rechecks that it still exists.
				$root = $mysql->query("SELECT forumID FROM forums WHERE forumID = {$this->forumID} FOR UPDATE")->fetchColumn();
				$parent = $root === false ? null : $mysql->query("SELECT parentID FROM forums WHERE forumID = {$this->forumID}")->fetchColumn();
				if ($root !== false && (in_array((int)$root, [0, 1, 2, 3], true) || (int)$parent === 2)) throw new LogicException('This forum is protected from deletion');
				$forumIDs = $root === false ? [] : [(int)$root];
				$seen = array_fill_keys($forumIDs, true);
				$frontier = $forumIDs;
				while ($frontier) {
					$next = [];
					foreach (array_chunk($frontier, 500) as $chunk) {
						$values = implode(',', array_map('intval', $chunk));
						$children = $mysql->query("SELECT forumID FROM forums WHERE parentID IN ($values) ORDER BY forumID FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
						foreach ($children as $child) {
							$child = (int)$child;
							if (!isset($seen[$child])) { $seen[$child] = true; $forumIDs[] = $child; $next[] = $child; }
						}
					}
					$frontier = $next;
				}

				// Keep each IN list bounded and delete each relation separately. A single
				// multi-table join multiplies posts, votes, subscriptions and readers.
				$selectIDs = function ($table, $idColumn, $parentColumn, $ids) use ($mysql) {
					$result = [];
					foreach (array_chunk($ids, 500) as $chunk) {
						$values = implode(',', array_map('intval', $chunk));
						$result = array_merge($result, $mysql->query("SELECT `$idColumn` FROM `$table` WHERE `$parentColumn` IN ($values) FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN));
					}
					return $result;
				};
				$deleteIDs = function ($table, $column, $ids, $condition = '') use ($mysql) {
					foreach (array_chunk($ids, 500) as $chunk) {
						$values = implode(',', array_map('intval', $chunk));
						$mysql->query("DELETE FROM `$table` WHERE `$column` IN ($values)$condition");
					}
				};
				$threadIDs = $selectIDs('threads', 'threadID', 'forumID', $forumIDs);
				$postIDs = $selectIDs('posts', 'postID', 'threadID', $threadIDs);
				$optionIDs = $selectIDs('forums_pollOptions', 'pollOptionID', 'threadID', $threadIDs);

				$deleteIDs('forums_pollVotes', 'pollOptionID', $optionIDs);
				foreach (['rolls', 'deckDraws', 'forums_postFFGFlips', 'forums_postPollVotes'] as $table)
					$deleteIDs($table, 'postID', $postIDs);
				foreach (['forums_polls', 'forums_pollOptions', 'forums_readData_threads', 'forumNotifications'] as $table)
					$deleteIDs($table, 'threadID', $threadIDs);
				$deleteIDs('forumSubs', 'ID', $threadIDs, " AND `type` = 't'");
				$deleteIDs('posts', 'postID', $postIDs);
				$deleteIDs('threads', 'threadID', $threadIDs);
				foreach (['forums_permissions_general', 'forums_permissions_groups', 'forums_permissions_users', 'forums_readData_forums', 'forumAdmins'] as $table)
					$deleteIDs($table, 'forumID', $forumIDs);
				$deleteIDs('forumSubs', 'ID', $forumIDs, " AND `type` = 'f'");
				$deleteIDs('forums', 'forumID', $forumIDs);
				if ($ownTransaction) $mysql->commit(); else $mysql->exec("RELEASE SAVEPOINT {$savepoint}");
			} catch (Throwable $error) {
				if ($mysql->inTransaction()) {
					try {
						if ($ownTransaction || ($error instanceof PDOException && (int)($error->errorInfo[1] ?? 0) === 1213)) $mysql->rollBack();
						else { $mysql->exec("ROLLBACK TO SAVEPOINT {$savepoint}"); $mysql->exec("RELEASE SAVEPOINT {$savepoint}"); }
					} catch (Throwable $rollbackError) {
						if ($mysql->inTransaction()) try { $mysql->rollBack(); } catch (Throwable $ignored) { }
					}
				}
				throw $error;
			}
		}
	}
?>
