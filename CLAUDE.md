# Dear Future Reader

Read [README.md](README.md) to learn what the project does.

## Style

Follow the rules in @STYLE.md for all code.

## Phases

The work is split into the phases in [PHASES.md](PHASES.md). Do the phases in order.

When a phase is done, write a report in `doc/report/`. Start the filename with the time in UTC, in this format: `20261025T143000Z-phase-0.md`.

Each report has these sections:

- **Done**: what the phase built or changed.
- **Decisions**: each decision and the reason for it.
- **Open**: problems and questions that are not solved yet.

After the report, update "Current status" below.

## Current status

- The README describes all the commands of the CLI.
- PHASES.md lists the phases.
- Phase 0 is done. The decisions are in [doc/decisions.md](doc/decisions.md).
- Phase 1 is done. The Laravel app, Pest, Larastan and the `dfr` script are set up.
- Run the tests with `./vendor/bin/pest --parallel`. Run Larastan with `./vendor/bin/phpstan analyse`.
- Phase 2 is done. The core commands are in the Dfr domain in `domain/Dfr/`.
- Phase 3 is done. The todo commands are in the Dfr domain too.
- Phase 4 is done. All commands in the README work. Each command on a thing goes through `RunOnThing`, which checks the ID and writes the log.
- Phase 5 is done. The `dfr` skill is in `skills/dfr/`. Thing `mpg` ran over two sessions with the skill.
- Phase 6 is done. The Web UI is in the Dfr domain. Valet or Herd serves it at the folder name plus `.test`, for example https://dear-future-reader.test/.
- All phases are done.
- Each thing shows its projects: the git repository where `init` ran, the repositories from `project:add` and the repositories of its commits. See `ThingProjects`.
- The Web UI sidebar has two modes. Active lists the Claude Code sessions of the last 7 days, with a mark for a decision, unread or running. Projects has two levels: the projects, then the things of the selected project. The session keeps the mode and the selected project. See `ThingList` and `ListActiveSessionsInClaudeApp`.
- The search matches words per thing and uses ripgrep through the `FindLines` contract. Without ripgrep, `FindLinesWithPhp` scans the files. The Web UI sidebar has a search box. See `SearchThings`.
- The opt-in Claude Code hooks are the `dfr hook:*` commands. The README section "Hooks (opt-in)" shows how to add them.
- A thing can hold files in one level of folders, like `research/facts.md`. `read:all` shows a folder only as a list, and `read FOLDER/` shows all of it. A child shows the goal of its parent, and a parent lists its children. The skill section "Split a thing" tells the agent when and how to split. See `ReadAllCommand`.
- The things are in `~/.dfr/things/`. Shared facts are Markdown files in `~/.dfr/facts/`, with tags in the frontmatter. A thing gets tags with `tag:add`, and `read:all` lists the facts that match a tag. See `FactWriteCommand` and `ReadFacts`.
- Each session of a thing in the Web UI links to the session in the Claude desktop app, with `claude://code/continue?session=local_ID`. The app maps its IDs to the Claude Code session IDs in undocumented files. See `FindDesktopSessionInClaudeApp`.
