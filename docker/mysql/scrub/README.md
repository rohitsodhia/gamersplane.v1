# Scrubbed database export

Produces a copy of a prod backup that is safe to share for analysis. Free text is replaced with lengths, and secrets and contact data are removed. It needs Docker and `zstd`, and disk of roughly 2–3× the uncompressed dump while it runs.

```
./run.sh /path/to/backup.sql.zst /path/to/scrubbed.sql.zst
```

It restores into a throwaway `mysql:8.4` container (`gp-scrub`), runs `scrub.sql`, dumps the result, and runs `verify.sh`. It never touches prod. Read the verify output before sharing the file. Then run `./cleanup.sh` to remove the container and volume. The scratch DB holds the unscrubbed restore until you do.

The backup must already have `DEFINER` clauses stripped, which `backup.sh` does.

## What changed

**Kept tables**: `users`, `usermeta`, `games`, `players`, `gameHistory`, `characters`, `characterHistory`, `forums`, `forums_heritage`, `threads`, `posts`, `rolls`, `systems`, `lfg`, `forums_polls`, `forums_pollOptions`, `forums_pollVotes`, `forums_postPollVotes`, `forums_postFFGFlips`, and the views `userPosts` and `threads_relPosts`. Every other table and view is dropped, which includes all PMs, permissions, read tracking, notifications, decks, maps, music, user history, autocomplete lists, and site content (`dispatch`, `faqs`, and so on). `scrub.sql` has the full list, and `verify.sh` fails if the dump contains a table outside the kept set.

**Dropped columns**: `users.password`, `users.salt`, `users.email`, `threads.discordWebhook`, `characterHistory.additionalInfo`.

**`usermeta`** keeps only these keys: `enableFilter`, `showAvatars`, `showTZ`, `showAge`, `newGameMail`, `postSide`, `pmMail`, `gmMail`, `showPubGames`, `isGM`, `avatarExt`. Everything else, including birthday, gender, and location, is removed.

**Text replaced by lengths** (`<column>Len`, in characters):

| Table | New columns |
| --- | --- |
| `posts` | `titleLen`, `messageLen`, `wordCount` |
| `games` | `titleLen`, `descriptionLen`, `charGenInfoLen` |
| `forums` | `titleLen`, `descriptionLen` |
| `forums_polls` / `forums_pollOptions` | `pollLen` / `optionLen` |
| `characters` | `labelLen`, `nameLen`, `dataLen` |
| `rolls` | `reasonLen` |

`wordCount` counts whitespace-separated words in `posts.messageFullText`, the copy with BBCode and `[private]`/`[note]` contents already removed. If that column is empty on an old row, it counts words in `message` with `[...]` tags stripped.

**`games.gameOptions`** keeps each game's option keys with the values set to `null`, except `diceRules`. Dice rules are kept with their dice syntax and highlight styles. The typed-text fields (`reason`, `contentAppend`, `content`, `result`) become `reasonLen` and so on, and unrecognised keys are dropped. Rules keep their order.

**Kept as-is**: user IDs, usernames, all timestamps, `lfg`, poll votes, and dice results. `games.customSystem` is kept because it is a system name.
