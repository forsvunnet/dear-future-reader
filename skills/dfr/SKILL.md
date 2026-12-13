---
name: dfr
description: Keep the context of a task in shared files with the `dfr` CLI, so that a later session can continue the work. Use when the user says dfr or "dear future reader", gives a dfr thing ID, when a hook names the dfr thing of the session, or asks to make work that continues over many sessions.
---

# Dear Future Reader

A thing is one piece of work, like a task, a feature or a bug fix. Each thing has an ID and a set of context files. All sessions on the thing read and write the same files.

Write each file for a future reader who was not in this session. That reader can be you after the session limit.

## Keep the thing updated

A session can stop at any time. Work that is not in the thing is lost for the next session. After each piece of work, before you go on:

1. Log what you did and the next step: `dfr $ID work:log "Did X. Next: Y."`. Each line gets the time. The first log of a session adds a session line.
2. Tick the todo items that are done.
3. Write each new decision and its reason in `plan.md`.
4. Connect each new commit: `dfr $ID git:add HEAD`.

Do not wait for the end of the task.

## Tidy

Each session reads all the files of the thing. Text that is no longer true misleads that session. Text that is no longer useful costs it time.

Tidy at the end of each step of a change or an inquiry, and when you find that a file is wrong. Rewrite each file so it holds only what is still true and useful:

- `plan.md`: remove the options you dropped and the parts of the plan that changed. Keep each decision and its reason.
- `facts.md`, `files.md`, `current-behaviour.md`: remove each line that is no longer true.
- `work.log`: do not tidy or change it. dfr only adds to the end. `read:all` shows only the last session. Log a correction as a new line. An old thing can also have a `work-log.md` from before `work:log`. Leave it as it is.
- `todo.md`: keep the ticked items. The Web UI counts them for the progress.
- A file that no longer has a purpose: archive it.

Archive a file before a big rewrite: `dfr $ID files:archive FILE`, then `dfr $ID write FILE`. A rewrite is big when it removes whole sections or changes the direction of the work. The archive keeps the old version, because nothing else keeps it. `read:all` and `search` skip archived files. For a small cut, use `write` with no archive.

## Start

A hook can name the thing of the session, in a line that starts with "dfr:". Use that thing. If the hook made the thing, read the prompt, then give the thing a short name: `dfr $ID rename "short name"`.

When the user gives an ID, continue that thing:

```shell
dfr $ID read:all
```

Read all of the output before you do other work. Then continue from the next step in the files.

`read:all` cuts long files and marks each with `(compacted)` in its header. It shows the first 5 rows of a table, the last 5 lines of a log, and the first and last 30 lines of a long Markdown file or a long last session of `work.log`. It leaves out a file larger than 20 KB. Read a cut file with `dfr $ID read FILE` only when the work needs it.

`read:all` shows only the file names and the first headings of the files in a folder. Read the folder of your current step with `dfr $ID read FOLDER/`, for example `dfr $ID read research/`. Read other folders only when the work needs them.

When the thing has a parent, `read:all` first shows `goal.md` of the parent. When the thing has children, it ends with one line for each child: the ID, the name and the next todo item. Continue a child with `dfr CHILD_ID read:all` only when the work is about that child.

When the output is larger than 20 KB, `read:all` ends with a note. Then make the thing smaller before other work: move step files into folders, or split the thing.

The first line of the output can name the projects of the thing. A project is the folder of a git repository. Work in those folders.

When the user gives no ID and no hook names a thing, make a new thing:

```shell
dfr init "short name of the task"
```

Run `init` in the folder of the project. The thing stores the git repository of that folder.

When the work is about more than one project, add each other project: `dfr $ID project:add [PATH]`. Also add a project that the work only reads.

The command shows the ID. Tell the user the ID, so that a new session can continue the work.

Use `dfr list` and `dfr search [TEXT]` only when the user asks you to find a thing.

Shell variables do not stay between Bash calls. Write the ID itself in each command.

## Split a thing

A thing is one task. When a new task appears during the work, split the thing. A new task has its own goal and can go on in its own sessions.

1. Make a parent for the whole work: `dfr init "name of the whole work"`.
2. Make the current thing a child of it: `dfr $ID parent PARENT_ID`.
3. Make a child for the new task: `dfr init "name of the task" --parent PARENT_ID`.
4. Write the goal of the whole work in `goal.md` of the parent.
5. Move the files that serve more than one task, like reference facts, to the parent. Archive them in the child.

When the current thing already has a parent, add the new task as a child of that parent. Skip steps 1 and 2.

## Shared facts

Tag the thing with each system and project of the work, like `dfr $ID tag:add sap`. `dfr facts` shows the tags in use. Write knowledge that other tasks need as a shared fact: `dfr fact:write NAME --tag sap`, from a heredoc or from `dfr $ID read FILE`.

## Side sessions

A side session is always a child of the thing of this session. Put the line `dfr parent $ID` in the brief of each side session. The hook then makes a child thing for it.

## Change and inquiry

A change makes the state of something outside the conversation different. An inquiry gives knowledge and changes nothing. Read [change.md](change.md) for the full model.

A change goes through align, research, plan, apply and verify. An inquiry goes through align, research and answer. Write the result of each step in the thing:

Keep `goal.md`, `plan.md`, `todo.md` and `work.log` at the root of the thing, so each session sees them. Put the files of the other steps in a folder for the step: `research/`, `apply/`, `verify/`. Write a file into a folder with its path, like `dfr $ID write research/facts.md`.

- Align: the requirement that verify can check, in `goal.md`. For an inquiry, the question in `question.md`.
- Research: the current state in `research/files.md`, `research/facts.md` or `research/current-behaviour.md`. Write the before state in `verify/verify.md`.
- Plan: `plan.md`, the steps in `todo.md` and the blast radius in `research/blast-radius.md`.
- Apply: each edited file in `apply/edited-files.md`.
- Verify: the after state in `verify/verify.md`, next to the before state.
- Answer: `findings.md`, at the root.

## Files

Start each Markdown file with a `# ` heading that names the file and its job. `read:all` shows this heading for a file in a folder.

Keep files short, focused and concise. New information and new work may change the direction of the work, and the files may need complete rewrites. Keeping them short makes this easier to manage.

Suggested filenames and content

- `plan.md`: the plan, the approach and the decisions with their reasons.
- `todo.md`: the steps as a Markdown todo list.
- `work.log`: what each session did, and the next step. Write to it only with `work:log`.
- `review-instructions.md`: the instructions for reviewing the work. This is the verbatim text used to spawn a fresh agent for the review.
- `review.md`: the review result and feedback on the work.
- `qa.md`: the questions and answers related to the work.

More files for each kind of work. Use them when the work is of that kind:

- Planning: `constraints.md` for the limits, `options.md` for the possible paths.
- Investigation: `question.md` for the question to answer, `facts.md` for what is known, `findings.md` for what the work finds.
- Bug fix: `symptom.md` for what goes wrong, `reproduce.md` for the exact steps, `root-cause.md` for the cause.
- Change of behaviour: `current-behaviour.md` and `wanted-behaviour.md`.
- Code change: `blast-radius.md` for the things that the change can affect, `verify.md` for the before state, the after state and how you observed them.

Write the content through a pipe with a heredoc:

```shell
dfr $ID write plan.md <<'EOF'
# Plan
...
EOF
```

`write` replaces the file. `write:append` adds to the end of the file.

## While you work

Follow "Keep the thing updated" after each change. Also:

- Tick a todo item with `dfr $ID todo tick "item"`.
- Add a step when you find one: `dfr $ID todo add "item"`.
- Add each new project you work in: `dfr $ID project:add [PATH]`.

## More commands

Run `dfr` with no arguments to see all commands. The main ones:

```shell
dfr $ID read [FILENAME]               # Show one file.
dfr $ID files                         # List the files.
dfr $ID files:archive [FILENAME...]   # Archive files that are no longer correct, or before a big rewrite.
dfr $ID todo next                     # Show the first item that is not ticked.
dfr $ID log                           # Show which session ran which command, and when.
dfr init "name" --parent [PARENT_ID]  # Make a child thing for a large part of the work.
```

When a thing has more than one todo list, give `--list [NAME]` to `todo add` and `todo next`.
