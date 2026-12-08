# How AI was used

Built with Claude (Anthropic) as an agentic pair-programmer. The full prompt-and-response history is submitted alongside this repo (see the chat export / link in the submission email).

**Division of work**
- I chose the scope and stack, and decided what to cut; the AI proposed designs, I accepted or changed them (see DECISIONS.md).
- The AI wrote code in small steps and **tested it**: 21 search cases and 40 end-to-end API checks, including failure paths (declined card rolls stock back, sold-out, other user's order, tampered token).
- Tests caught real bugs while building: an autoloader that missed multi-class files, and search missing swapped-letter typos (fixed with a Damerau-Levenshtein distance).
- A code review pass found a MySQL-only race in key reservation (stale REPEATABLE READ snapshot), fixed with `SELECT … FOR UPDATE`.

**Honest limits**
- The API tests ran on a SQLite stand-in in the AI's sandbox; the MySQL path was verified by running the app on my machine (XAMPP).
- The frontend could not be built in the AI's sandbox (no npm access); it was syntax-checked and then built and run on my machine.
- Colors were set from memory of Eneba's look, not measured from the design reference.
