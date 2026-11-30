# AI Log

Tool used: Claude (chat). Entries are in the order they happened.

## Entry 1: Planning the design
- **My prompt:** I uploaded the Assignment 2 brief and asked to build it.
- **What the AI gave me:** A plan with a unique code inside each box, one-use codes, a lockout after wrong tries, and an owner page. It answered the brief's three questions (proof of purchase, fraud and reuse, owner management).
- **Correct?** Yes. I checked each part against the three questions in the brief.
- **What I did:** Used it as the base for ASSUMPTIONS.md and ARCHITECTURE.md.

## Entry 2: A separate SQL file (AI was wrong)
- **My prompt:** I asked for the next step after the architecture.
- **What the AI gave me:** A `schema.sql` file to create the tables.
- **Correct?** Not what I wanted. I did not want a separate SQL file.
- **How I noticed:** I read the file list and told the AI I did not need it.
- **How I fixed it:** The AI moved the table definitions into `init_db.php`, which creates them when run once. I updated ARCHITECTURE.md and ASSUMPTIONS.md to match.

## Entry 3: A path written as if it were a command (AI was wrong)
- **My prompt:** I asked where to create the `.env` file.
- **What the AI gave me:** A line with the file path on its own, which I typed into PowerShell.
- **Correct?** No. PowerShell tried to run the path as a program and printed "not recognized".
- **How I noticed:** The error message showed my path as a command name.
- **How I fixed it:** The AI explained the line only showed the location, and gave real commands (`cd`, `Copy-Item`, `notepad`).

## Entry 4: Cleanup command used the wrong path (AI was wrong)
- **My prompt:** I asked how to clear the lockout so I could keep testing.
- **What the AI gave me:** `php -r "require 'db.php'; ..."`.
- **Correct?** No. It failed with "Failed to open stream: No such file or directory".
- **How I noticed:** PHP printed the error, and the file was in my folder.
- **How I fixed it:** PHP's `-r` mode does not look in the current folder, so the command needed the full path to `db.php`.

## Entry 5: Wrong guess about a missing folder (AI was wrong)
- **My prompt:** I sent a screenshot of my project files.
- **What the AI gave me:** It said the `data` folder was missing.
- **Correct?** No. The screenshot was cut off, and the folder existed.
- **How I noticed:** I ran `mkdir data` and PowerShell said it already existed.
- **How I fixed it:** I ignored that step. The lesson is to check with a command before trusting a guess made from a partial screenshot.

## Entry 6: Files that were never saved
- **My prompt:** I ran `init_db.php`.
- **What the AI gave me:** Earlier it had sent `config.php`, `db.php` and `admin_batches.php`.
- **Correct?** The code was right, but those files were not in my folder, so `init_db.php` failed with "Failed opening required db.php".
- **How I noticed:** I read the error, then listed the files with `dir`.
- **How I fixed it:** I recreated `config.php` and `db.php` with PowerShell `Set-Content` commands, then ran `php -l` on each to check them.

## Entry 7: A file saved cut off (AI was wrong)
- **My prompt:** I asked for the owner's batch page, `admin_batches.php`.
- **What the AI gave me:** A long file that I pasted and saved.
- **Correct?** The file I ended up with was incomplete.
- **How I noticed:** `php -l admin_batches.php` said "Unclosed '{' on line 52", and the line count was only about 56.
- **How I fixed it:** I saved the file again in three smaller parts, then checked the line count and ran `php -l` again.

## Entry 8: Code redemption logic
- **My prompt:** I asked for the customer's code entry page.
- **What the AI gave me:** `redeem.php`, with a lockout check, a single `UPDATE` that checks and marks the code used inside `BEGIN IMMEDIATE`, and one error message for every failure.
- **Correct?** I tested it: a valid code worked, the same code again was refused, a code from an inactive batch was refused, and a voided batch was refused. After 5 wrong codes, even a correct code was blocked.
- **What I learned:** The single `UPDATE` is what stops two people from using the same code at the same moment.

<!-- Add your own entries below as you test the rewards, claims and dashboard. -->