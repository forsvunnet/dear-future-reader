# Research: make context switching easier for the human

A person who works with many agents changes between many things. This report collects what can make each change easier. It changes no code.

## Done

Two kinds of sources are in this report. Neither is a full review.

- **Web searches:** three open-ended searches on 2026-12-29. Only the search summaries were read, not the pages. Most sources are blogs, forum posts and company pages.
- **Known research:** the work of Leroy and Parnin, written from the memory of the language model. Check the numbers against the papers before you quote them.

### When you leave a task

- Part of the attention stays on the old task after a switch. Sophie Leroy calls this "attention residue" (2009). An unfinished task makes it stronger.
- A short "ready-to-resume plan" reduces the residue: where you are, and what you do when you return (Leroy and Glomb, 2018).
- People advise to [write down the train of thought](https://dev.to/priyayadav9591/how-do-you-actually-get-back-into-a-project-after-being-away-for-a-few-days-4hdk). A to-do list alone does not say why.

### When you return to a task

- Programmers seldom edit code at once after a return. In about 10% of the recorded sessions they did so within a minute (Parnin and Rugaber).
- Programmers with an automatic summary of their past activity finished about twice as often as those with notes alone (Parnin and DeLine, 2010). They preferred code snippets in time order.
- Some games [detect that the player was away](https://gamedeveloper.com/design/catch-up-systems-and-what-the-heck-are-those-).
- Players also [forget the controls](https://kotaku.com/more-games-should-let-us-replay-the-tutorial-1829463145), not only the goal.
- A restart is easier with [the smallest possible step](https://www.washington.edu/drs/academic-skills/working-effectively/taking-effective-breaks/).

### When you have many things at once

- Nurses keep [a personal one-page sheet](https://pabau.com/templates/nurse-brain-sheet/) for each patient, separate from the official record.
- Nurses [decide whom to see first](https://pressbooks.txst.edu/nursinglm/chapter/2-3-tools-for-prioritizing/) at the start of the shift.

### Ideas for dfr

These ideas are inferences from the sources. None is tested.

1. **One sheet over all things:** what waits for the human, what runs, and what can wait.
2. **A timeline for each thing:** what happened, in time order, with real content like code changes.
3. **A leave note:** where the human is and what comes next, written before the switch.
4. **A recap that depends on the time away:** one line after an hour, the full story after weeks.
5. **A short note for the human:** why the thing matters, the last thought, and the smallest next step.

## Decisions

- The search queries were open ended and named no researchers or theories. The goal was a broader view, not support for known ideas.
- The number of searches was limited to three.

## Open

- No idea is chosen. The recommendation is to start with idea 1, because it helps the human choose where to look before they open a thing.
- The studies of Leroy and Parnin look mainly at people who return to their own work. With agents, the human returns to work that an agent did. It is not known how well the results carry over.
- A CHI 2021 paper by Hammad et al. studies [the return to long single-player games](https://ilab.ucalgary.ca/publications/chi-2021-hammad/). It is not read yet.
