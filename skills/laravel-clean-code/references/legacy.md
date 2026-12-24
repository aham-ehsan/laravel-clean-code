# Moving an old PHP system to Laravel

Move one screen at a time. The old and the new run together on the same database until the last screen is moved.

## Order for one screen

1. **Read the old screen fully.** List its actions, rules, messages, permissions, and who links to it.
2. **Pin its behavior** with tests or saved output.
3. **Display first.** The new page shows the data, and its buttons still open the old forms. Ask people to compare.
4. **Then add, edit and delete**, one record type at a time.
5. **Switch the links:** menu, dashboard, notifications, mail. Keep old addresses as redirects, because people have bookmarks.
6. **Delete the old code** in its own change, after a search shows that nothing calls it.

Leave money, payroll and approvals for last, and keep changes there to bug fixes until someone who owns them agrees.

## Living next to the old code

| Need | Way |
|---|---|
| Old table and column names | `#[Table('old_name', key: 'old_id', timestamps: false)]`, and explicit keys on relations |
| The old code has a model for the same table | A separate model in `app/Models`. Casts on the old one break code that expects numbers |
| Links to screens not moved yet | One class builds old addresses, so the last step is deleting that class |
| Menu | One config file maps each moved screen to its new address |
| Old rule that is still needed | Call the old function from the new model until its other callers have moved. Do not copy it |
| Same action in old and new pages | Both call one model method |
| Signed-in user | Shared session. Check sign-in and sign-out in both directions |

## Rules worth keeping

- The new screen first does what the old one did. An improvement is a separate change with its own decision.
- An odd rule usually has a reason. Ask before removing it.
- Compare permissions exactly. An admin exception that the old screen did not have is a new hole.
- Look at the real data before adding a cast, a `NOT NULL` or a unique index.
- Apply a schema change before the code that needs it, and write that order in the pull request.
- Empty strings: older code often saves `''` where Laravel saves `null`. Pick what the readers expect.

## Splitting the work

- One pull request per screen or decision. A reviewer should be able to read it in one sitting.
- Moves, behavior changes and deletions in separate commits.
- When one pull request depends on another, say so in the first line, and merge in order.
- Security fixes go alone and first, so they can be released without the rest.
- Say in the text what was tested, what was not, and what must run on the server.

## Upgrading packages

- Remove unused packages first. Fewer packages, fewer conflicts.
- Resolve for the PHP version of the server: `composer config platform.php 8.4.0`.
- Framework upgrade in one change, other packages in another, a template engine in a third.
- Run `composer audit` before and after.
- Record the output of many pages before the upgrade, and compare after it. Tests rarely cover old screens.
