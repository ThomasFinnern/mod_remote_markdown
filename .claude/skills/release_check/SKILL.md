---
name: release_check
description: Walk through the release checklist of mod_remotemarkdown in a fixed order, check what can be checked automatically, ask the user for each task whether it is done, and keep the progress in a file so that the release can be continued later.
argument-hint: "[version] [restart]"
disable-model-invocation: true
---

# Release checklist for mod_remotemarkdown

Arguments: `$ARGUMENTS`.
- Argument 1 is the **release version**, e.g. `0.1.0`. Without it, take the topmost `<version>` of
  `src/changelog.xml` and ask the user to confirm it.
- `restart` (as argument 1 or 2) starts the checklist from the beginning, else an existing progress file is continued.

The source of the list is the KanbanFlow card "Release Component" (copy in `doc/release.htm`). The order here is
improved for this module; the reasons are in the column "Why here". Tasks of the card that do not apply to a module
are kept as "n/a" so that nothing is forgotten silently.

## Rules

- **One task at a time**, in the order of the table. Show the task number, the name and what you checked, then ask.
- Ask with `AskUserQuestion`, options:
  `Done` / `Do it now` (Claude does it, if the column "Claude" allows it) / `Skip for this release` / `Not applicable`.
  Ask for a short reason with Skip.
- Before asking, run the **automatic check** of the task and report its result. If the check fails, say so clearly
  and recommend not to mark the task as done.
- A failed check in a **blocking** task (marked ⛔) stops the walk-through until it is fixed or the user explicitly
  skips it.
- Follow the project rules in `CLAUDE.md`: commit only after the user agreed in this task, always directly on `main`,
  **never push** (pushing, the tag push and the GitHub release are done by the user, unless the user explicitly asks
  for it in this task). Never change files that belong to a task before the user chose `Do it now`.
- The other skills (`/build`, `/install`, `/jed_checker`) can be started only by the user. When a task needs one,
  tell the user the exact command (e.g. `/build -r`) and wait; after it, continue with the automatic check.

## Progress file

`.packages/release_check/<version>.md` (`.packages/` is ignored by git). Create it at the start with all tasks as
`[ ]`. After each answer, update the line: `[x]` done, `[-] skipped: <reason>`, `[~] n/a`, plus the date.
When the skill starts and the file exists (and no `restart`), show the list and continue at the first open task.
At the end, show the complete list and point out every skipped task.

## Checklist

| # | Task | Automatic check | Claude | Why here |
|---|---|---|---|---|
| 1 | Prerequisites ⛔ | `git status --short`, branch is `main`; `src/mod_remotemarkdown.xml` `<version>`; the tag `v<version>` does not exist yet (`git tag -l v<version>`) | — | uncommitted work or an existing tag would spoil the release |
| 2 | Update `@since` tags | `grep -rn "@since" src --include=*.php --exclude-dir=vendor`: list missing or placeholder values (`__DEPLOY_VERSION__`, `xxx`). The card's `.cleanPHP` batch (from RSG2) does not exist in this repo: done by hand or by Claude | yes | code changes are finished before the docs describe them |
| 3 | Update README.md | show `git log --oneline <last tag>..HEAD -- src` (or all, if no tag) and ask whether the README covers new or changed parameters; compare the parameter names in the manifest `<config>` with the README | yes | README describes the released state; it is committed with the release |
| 4 | Update changelog | topmost `<changelog>` in `src/changelog.xml` has `<version>` = release version; list `git log` since the last tag and point out changes that have no item | yes | the changelog goes into the zip, so it must be ready before the build |
| 5 | Check consistency of changelog.xml ⛔ | XML is well-formed (PHP `simplexml_load_file`); each `<changelog>` has `element` = `mod_remotemarkdown`, `type` = `module`, a version and a date; versions are unique and descending; topmost `<date>` is today (`YYYY-MM-DD`), else offer to set it (the build does not change it); only the allowed groups (security, fix, language, addition, change, remove, note) | yes (date, fixes after asking) | errors here break the update display in Joomla |
| 6 | Create new *.sql file | `src/sql` exists? The module has no database tables, so normally **n/a** | — | from the component card, kept so it is not forgotten if tables come later |
| 7 | Test the actual code ⛔ | if `tests/phpunit.xml` exists: run PHPUnit; else ask the user to test on the local site (`/build -d`, `/install 6`, module instance with a few URLs from `testData/`, a GitHub blob URL, a wrong URL in debug mode and without) | tests only | test before the version number is raised |
| 8 | Increase release, build release *.zip ⛔ | user runs `/build -r` (from 0.0.x to 0.1.0, use `-r`; check the expected version first). Afterwards: manifest `<version>` = release version, `<creationDate>` = today (else `/isDoNotUpdateCreationDate` is set in `.buildPHP/build.tsk`), copyright lines end with the current year (`/mani:isUpdateActCopyrightYear`), new zip `.packages/mod_remotemarkdown.<version>_<date>.zip` exists | — | build after changelog and README are final |
| 9 | Install the release zip | user runs `/install 6`; installed version = release version | — | added: the JED check does not show install errors |
| 10 | Use JED checker ⛔ | user runs `/jed_checker 6`; read `.packages/jed_checker/jed_checker6x/<zip>.json`: no errors; list warnings | — | moved behind the build: the checker needs the final zip. After fixes: back to task 4 (changelog item), rebuild with `/build -d` |
| 11 | git commit manifest, changelog, README, ... | `git status --short`; propose the files (`src/mod_remotemarkdown.xml`, `src/changelog.xml`, `README.md`, code with `@since` or copyright years changed by the build) and the message `Release <version>`; commit only after `Do it now` | yes, after asking | one commit that the tag points to |
| 12 | Tag version | `git tag -l v<version>`; propose `git tag -a v<version> -m "Release <version>"` on the release commit | yes, after asking | the tag must point to the release commit |
| 13 | Push commit and tag | `git status -sb` shows `ahead`; tell the user: `git push origin main` and `git push origin v<version>` | no (user) | added: GitHub needs the tag for the release |
| 14 | GitHub create release | `gh release view v<version>` (if `gh` is available): release exists and has the zip attached under exactly its build name | no (user), unless asked | the asset must exist **before** the update server announces it |
| 15 | Update 'update server xml' file | `.update/mod_remotemarkdown_update.xml` exists (create it on the first release, after asking) and has an `<update>` for the release version | yes | moved behind the GitHub release: Joomla sites read this file from `main`, an entry with a missing zip would offer a broken update |
| 16 | Check consistency of 'update server xml' file ⛔ | well-formed XML; for the new entry: `<element>` `mod_remotemarkdown`, `<type>` `module`, `<client>` `site`, `<version>` = release, `<downloadurl type="full" format="zip">` = `https://github.com/ThomasFinnern/mod_remote_markdown/releases/download/v<version>/<zip name>` and the URL answers (`curl -sIL` → 200), `<targetplatform name="joomla" version="6.*"/>`, `<php_minimum>` 8.3, `<infourl>` / `<changelogurl>` reachable; the update server URL in the manifest `<updateservers>` points to this file on `main` | fixes after asking | catches typos before users get the update |
| 17 | Commit and push the update server file | propose the commit `Update server: <version>`; the user pushes | commit after asking | separate commit after the release asset exists |
| 18 | Upload to JED and update description | ask: is the extension listed on the JED? (Not yet for the first release: listing request, needs the JED checker result of task 10.) Remind of the version, Joomla 6 only, the download / update server URLs | no (user) | after everything is public |
| 19 | Tell in Mattermost | offer a short announcement text (version, what is new from the changelog, link to the GitHub release) | text only | last: everything is public and installable |

## End

Show the complete progress file. List skipped tasks with their reasons and tasks that are still open. Suggest to
update the roadmap in `CLAUDE.md` (step 6d) only if the release is complete, and only after asking.
