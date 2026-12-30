# Dear Future Reader

Shared context files that let many agent sessions work on the same task.

## Why

Agents reach their session limit fast. When many sessions run at the same time, it is difficult to keep track of what goes in which session.

## How it works

Each thing gets its own folder. A thing can be a task, a feature, a bug fix, a planning session and so on.

All sessions on the same thing read, write and update the same context files. Context files can be plans, todos, affected files, prompts, instructions, progress, reports, facts and so on.

## Parts

Dear Future Reader comes in three parts:

- **CLI**: the `dfr` command to create and update the context files.
- **Skills**: Claude Code skills that teach agents how to use `dfr`.
- **Web UI**: a page that lists each thing and lets you read and edit its context files.

## Install

Dear Future Reader is a Laravel 13 app on the TALL stack: Tailwind, Alpine.js, Laravel and Livewire.

1. Clone the repository.
2. Run `composer install` and `npm install`.
3. Optional: install ripgrep, for example with `brew install ripgrep`. It makes the search faster.
4. Optional: install [QMD](https://github.com/tobi/qmd), the `qmd` command. The Web UI then can search the things by meaning.
5. Add the `dfr` script in the project root to your `PATH`.

The `dfr` script calls `php artisan` inside the project.

The things are in `~/.dfr/things/` and the shared facts are in `~/.dfr/facts/`. To use a different folder than `~/.dfr/`, set `path` in `~/.config/dfr/config.json`. See [doc/decisions.md](doc/decisions.md).

## Quick start

Create a thing:

```shell
ID="$(dfr init name-of-thing)"
```

The command returns an ID. Use this ID in all other commands for the thing.

Write a context file:

```shell
echo "Build the login page" | dfr $ID write plan.md
```

## CLI usage

### Things

```shell
dfr init [NAME]                         # Make a new thing and show its ID.
dfr init [NAME] --parent [PARENT_ID]    # Make a new thing as a child of another thing.
dfr list                                # List all things with their IDs.
dfr list --tree                         # Show the things as a tree, with each child under its parent.
dfr search [WORDS...]                   # Find the things that contain all the words.
dfr $ID rename [NAME]                   # Change the name of the thing. The ID stays the same.
dfr $ID log                             # Show which session ran which command on the thing, and when.
dfr $ID parent [PARENT_ID]              # Make the thing a child of another thing.
dfr $ID parent:remove                   # Remove the parent of the thing.
dfr $ID git:add [HASH]                  # Connect a git commit to the thing.
dfr $ID git:remove [HASH]               # Remove the connection to a git commit.
dfr $ID project:add [PATH]              # Add the git repository of the folder to the projects. The current folder when no path.
dfr $ID project:remove [PATH]           # Remove a project that project:add added.
```

`init` stores the git repository of the current folder, if there is one.

A thing relates to projects. A project is a git repository: the repository where `init` ran, each repository from `project:add`, and the repository of each commit from `git:add`.

`list` shows one thing on each line: the ID, the name and the projects, with a tab between them. The projects show as folder names, with ", " between them. A thing with no projects has no projects column. `--tree` puts each child under its parent, with two spaces of indent for each level. `--tree` does not work together with `--json`.

`search` finds the things where each word is in the context files, the name or the project names. The words can be on different lines and in different files. It ignores case and takes the words as plain text. It does not search archived files. It uses [ripgrep](https://github.com/BurntSushi/ripgrep), the `rg` command, when it is installed. Without ripgrep, a slower scan in PHP does the search.

The things where the name contains all the words come first. Then the things with the most matched lines come first.

For each thing, `search` shows a line with the ID and the name. Then it shows one line for each line that contains a word: the ID, the filename, the line number and the line. A tab is between the columns. After the things, `search` shows the shared facts that contain all the words in the file, the name or the tags. The first column of a fact is `fact:NAME`, and the first line gives its first heading. `search --json` gives `things`, each thing with its matches, and `facts`, each fact with its matches.

`log` shows one command on each line: the time in UTC, the session, the exit code and the command, with a tab between them. A failed command is in the log too. `init` is not in the log.

Add `--json` to `list`, `search`, `read`, `read:all` and `log` to get the output as JSON. `list --json` gives the full path of each project. With `--json`, `read` and `read:all` give the frontmatter and the body of each file apart.

A thing has one parent at most. The parent must not be the thing itself, or a child of the thing at any level. If it is, the command fails and changes nothing.

`git:add` stores the full hash together with the path of the git repository in the current folder. If the commit does not exist in that repository, the command fails. `git:remove` takes the full hash or the first 4 or more characters of it.

### Read

```shell
dfr $ID read [FILENAME]   # Show one file.
dfr $ID read [FOLDER]/    # Show all files of a folder.
dfr $ID read:all          # Show the content of all files, in order.
dfr $ID read:all --fm     # Show only the frontmatter of each file. Also --frontmatter.
```

When the thing has projects, `read:all` starts with a line like `Projects: /path/one, /path/two` and a blank line. `read:all --json` does not show the projects.

`read:all` cuts long files, so that they do not fill the context of the reader:

- `work.log`: only the last session, the part from the last session line. A note says how many sessions it left out. A last session longer than 60 lines gets the same cut as a Markdown file.
- A table file (`.csv`, `.tsv`, `.xlsx`): the first 5 rows as CSV. A note gives the number of rows.
- Each other `.log` file: the last 5 lines. A note gives the number of lines.
- A Markdown file longer than 60 lines: the first 30 lines, a line that says how many lines it left out, and the last 30 lines.
- Each file that is still larger than 20 KB, like a data export: only the size.

`read:all` shows a folder as a list: the name of each file in it and its first `# ` heading, under a header like `==> plan/ (folder) <==`. When the thing has a folder, the output starts with one line that gives the `read FOLDER/` command. `read:all --json` and `read:all --fm` show the files in folders as other files.

When the thing has a parent with a `goal.md`, `read:all` first shows that file, under a header like `==> goal.md of the parent abc <==`. When the thing has children, `read:all` ends with a `==> children <==` section: one line for each child, with the ID, the name and the first todo item that is not ticked.

When the output of `read:all` is larger than 20 KB, it ends with a note that gives the size and asks the agent to move files into folders or to split the thing.

The header of a cut file ends with `(compacted)`, like `==> notes.md (compacted) <==`. When `read:all` cuts a file, the output starts with one line that gives the `read` command. `read FILE` shows all of a file. `read:all --json` shows all files in full.

### Shared facts

A shared fact is knowledge that more than one thing needs, like how the SAP gift card solution works. Each fact is one Markdown file in `~/.dfr/facts/`. Its tags are in its frontmatter, like `tags: [sap, outnordic]`. A tag is a global topic, like `sap`, or the name of a project, like `outnordic`.

```shell
dfr fact:write [NAME] --tag [TAG]   # Write a shared fact. Give --tag once for each tag.
dfr fact:read [NAME]                # Show a shared fact.
dfr facts                           # List all facts with their tags and first headings.
dfr $ID tag:add [TAG...]            # Add tags to the thing.
dfr $ID tag:remove [TAG...]         # Remove tags from the thing.
```

A name and a tag use lowercase letters, digits and `-`, like `sap-gift-cards`. dfr makes each tag lowercase. `fact:write` overwrites the fact. The content comes from the arguments or from a pipe, the same as `write`. Without `--tag`, the fact keeps its old tags. A new fact needs one tag or more. `fact:write` keeps the other keys of the frontmatter in the content.

`read:all` lists the facts that have one or more of the tags of the thing, under a header like `==> shared facts for the tags sap <==`. Each line gives the name of the fact and its first `# ` heading. `read:all` does not show the body of a fact.

To move a file of a thing to the shared facts, pipe it to `fact:write`, then archive it:

```shell
dfr $ID read sap.md | dfr fact:write sap-gift-cards --tag sap
dfr $ID files:archive sap.md
dfr $ID tag:add sap
```

### Write

```shell
dfr $ID write [FILENAME]          # Write the file. Overwrites the file if it exists.
dfr $ID write:append [FILENAME]   # Same as write, but adds to the end of the file.
dfr $ID write:prepend [FILENAME]  # Same as write, but adds to the start of the file, after the frontmatter.
```

The filename is required. The content comes from the arguments or from a pipe. The arguments become one line, with a space between each argument. With arguments, dfr does not read the pipe.

A filename can have one folder, like `plan/plan.md`. `write` makes the folder. No part of the name can start with `.`. `files:archive` keeps the folder in the archive, like `.archive/plan/plan.md`.

### Work log

```shell
dfr $ID work:log [TEXT]   # Add what you did, or the next step, to work.log.
```

`work.log` is plain text, and dfr only adds to the end of it. Each line of the text gets the time in UTC first, like `2026-11-14T12:00:00Z Did X.`. Blank lines are left out. The text comes from the arguments or from a pipe, the same as `write`.

The first `work:log` of a Claude Code session first adds a session line, like `2026-11-14T12:00:00Z session 3 SESSION-ID`. The session ID comes from `CLAUDE_CODE_SESSION_ID`.

The Web UI shows a `.log` file as plain text.

### Frontmatter

```shell
dfr $ID fm [FILENAME] [YAML]      # Write or replace all of the frontmatter.
dfr $ID fm:add [FILENAME] [YAML]  # Add or replace the given attributes. Keeps the other attributes.
```

### Todo

A todo list is a run of Markdown todo items, like `- [ ] Install packages`. Blank lines between the items are part of the list. The first other line ends the list.

The title of the list is the nearest line above the first item that is not blank. The `#` marks and a `:` at the end are not part of the title. Lines in the frontmatter and in code blocks are never items.

```shell
dfr $ID todo add [ITEM...] --list [NAME]
```

The `--list` flag is optional. It gives the name of the todo list.

- With `--list`, the command looks only in that todo list.
- Without `--list`, the command looks in all todo lists. Each argument must then match one unique line across all lists.
- Without `--list`, `add` and `next` need one todo list in the thing. If there are more, the command fails.
- When no list matches `--list`, `add` makes a new list with a `##` title at the end of `todo.md`.
- When the thing has no todo list and there is no `--list`, `add` makes the list `## Todo` in `todo.md`.

An argument matches an item when the item contains the argument, with case ignored. When an item is equal to the argument, only that item matches. The `--list` name matches a title with the same rule.

Examples:

```shell
dfr $ID todo add "Define dependencies" "Install packages" "Run build command" --list "Setup"
dfr $ID todo add:after "install" "Verify installation" --list "Setup"
dfr $ID todo add:before "build" "Clear the cache" --list "Setup"
dfr $ID todo tick "dependencies" "packages" "build" --list "Setup"
dfr $ID todo untick "dependencies" "packages" "build" --list "Setup"
dfr $ID todo next --list "Setup"
dfr $ID todo tick "verify"
```

- `add` adds the items to the end of the list.
- `add:after` adds the items after the matching item.
- `add:before` adds the items before the matching item.
- `tick` ticks each matching item.
- `untick` unticks each matching item.
- `next` shows the first item that is not ticked. When all items are ticked, it shows nothing.

Each argument must match one unique line. If one argument does not match, the command fails and changes nothing.

### Files

```shell
dfr $ID files              # List the files.
dfr $ID files:reorder      # Put the files in a new order.
dfr $ID files:archive      # Archive the given files.
```

`files:reorder` takes filenames in the new order. The files that are not given come after them, in their old order.

`files:archive` takes filenames as arguments. Each name must match a file exactly. If one name does not match, the command fails and archives nothing.

## Skills

The skills are in the `skills/` folder. Copy or link them into `~/.claude/skills/`:

```shell
ln -s "$PWD/skills/dfr" ~/.claude/skills/dfr
```

The `dfr` skill makes a new thing when you give no ID. When you give an ID, it reads the context files of that thing and continues the work.

## Hooks (opt-in)

Claude Code hooks can connect each session to a thing, and make the agent keep the thing updated. The hooks are off until you add them to `~/.claude/settings.json`:

```json
{
  "hooks": {
    "UserPromptSubmit": [{ "hooks": [{ "type": "command", "command": "dfr hook:prompt" }] }],
    "SessionStart": [{ "matcher": "compact", "hooks": [{ "type": "command", "command": "dfr hook:compact" }] }],
    "PostToolUse": [{ "matcher": "Edit|Write|NotebookEdit", "hooks": [{ "type": "command", "command": "dfr hook:edit" }] }],
    "Stop": [{ "hooks": [{ "type": "command", "command": "dfr hook:stop" }] }]
  }
}
```

- `hook:prompt` makes a thing on the first prompt of a session, in the current folder, with the name "unnamed". The agent renames it. When a prompt starts with `dfr ID`, the session connects to that thing instead. When the first prompt has the words `dfr parent ID`, like the brief of a side session, the new thing is a child of that thing. On each prompt, the hook reminds the agent to keep the thing updated. On the prompt that connects the session to its first thing, the hook also prints the text of `skills/dfr/SKILL.md`. Claude Code shortens hook output over 10,000 characters, so the skill must stay below that.
- `hook:compact` prints the thing of the session and the skill again after Claude Code compacts the conversation.
- `hook:edit` stores the time of each file edit.
- `hook:stop` blocks the end of a turn when the session edited files after its last change to the thing. The agent then updates the thing. It blocks only once in a row.

The hooks keep one file for each session in the `.sessions` folder of the things folder.

Edits through Bash, like `sed`, do not reach `hook:edit`, so the stop hook does not see them.

## Web UI

Start the Web UI:

```shell
php artisan serve
```

Then open http://localhost:8000. Run `npm run build` first if `public/build/` does not exist.

- The sidebar has two modes: **Active** and **Projects**. It starts in Active.
- Active lists the Claude Code sessions that were active in the last 7 days and are not archived. The last updated session is first. Each row shows the title, the project and the time. A click opens the thing of the session. **Open in app** opens the session in the Claude desktop app. A session with no thing opens in the app on a click.
- A mark of 3x3 LEDs shows what each session needs:
  - Two strong beats in lime: the session waits for a decision. The row shows the question.
  - The corners swell slowly: unread. The turn ended after you went to another session.
  - A light goes around the edge: Claude works on a turn. A turn that waits for a permission shows this mark too.
- Active reads the session files of the Claude desktop app on macOS. The app does not document them, so an update of the app can break this mode.
- Projects lists the projects. A click on a project lists its things as a tree, with the ID, the name and the time of the last command. The most recently active thing is first. A parent moves up when one of its children is active. The sidebar updates every 30 seconds.
- Each thing in the sidebar shows its hotness as 0 to 4 stars. The hottest of all things has 4 stars. The hotness comes from the recent commands, the recent and active sessions and the Markdown files. See `ThingHeat`.
- The sidebar shows the folder names of the projects of each thing.
- The **Facts** button at the top of the sidebar opens the list of all shared facts. The page of a fact shows its tags and its body as Markdown. The Web UI does not change facts.
- The search box at the top of the sidebar finds things in all projects and shared facts, the same as `dfr search`. The results show the first lines that match in each thing and each fact. The search text stays when you open a result.
- Under the search results, **Search with QMD** searches the things and the shared facts by meaning. It takes about ten seconds, so it runs only when you click it. Each result shows a score from 0 to 1 for how well it fits. The button shows only when `qmd` is installed.
- The cog in the bottom right of each page opens the search tools. It shows where `rg` and `qmd` are and their versions. It also shows the status of the QMD index and has these buttons:
  - **Make index** adds the things and the shared facts to the QMD index, as the collections `things` and `facts`, and indexes the files. Click it once. On an index that has only `things`, it adds `facts`.
  - **Update** indexes the new and changed files.
  - **Embed** makes the vectors for the search by meaning. It runs in the background, and the modal shows its progress.

The things have their own QMD index, `dfr`. Your default QMD index stays as it is. The index takes the files in the folders of a thing too. Archived files are not in the index.
- The page of a thing shows the full paths of its projects, its tags and links to the shared facts that match its tags.
- The page of a thing shows its context files in order. Archived files do not show. The type of a file sets how it shows:
  - `.md`: the body as Markdown, and the frontmatter as YAML.
  - `.log`: plain text.
  - `.csv`, `.tsv` and `.xlsx`: a table, 50 rows to a page, with buttons that copy it as CSV or TSV. A list sets 50, 200 or 1000 rows to a page. The top right shows the number of rows and a **Show in Finder** button. An `.xlsx` file shows its first sheet, and a date shows as the number that Excel stores.
- A click on the name of a file folds it shut or opens it. A folded file stays folded when you open the page again.
  - `.txt`: plain text in a code block.
  - `.sql` and `.py`: colored code.
  - Any other type: only the name. The Web UI does not read the file, because it can be binary.
- The header of a file with todo items shows how many are ticked, like `2/3`.
- A click on the checkbox of a todo item ticks or unticks it. The click fails when the file changed after the page loaded. The page then shows the new content.
- **Edit** opens the full content of a file, with its frontmatter. **Save** writes the file.

Save fails when the file changed after you opened it, for example when a session wrote to it. Your text stays in the editor, so you can copy it.

Each save and each tick writes a log line with the session `web`.

The Web UI shows the title of each Claude Code session in place of its ID: in the session lines of `work.log`, and in the list of sessions under the projects. The title comes from the transcript of the session in `~/.claude/projects`, or in `CLAUDE_CONFIG_DIR` when it is set. A session with no title shows its ID.

The Web UI has no login. `php artisan serve` listens only on your own machine.

## License

MIT. See [LICENSE](LICENSE).
