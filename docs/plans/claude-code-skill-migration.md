# Migrate project skills to Claude Code

Approved by the user's task request on 2026-12-08. Claude Code is the sole target.

## Changes
1. Move `.agents/skills/{scope-control,code-testing}` to `.claude/skills/`, and `code-review` to `.claude/skills/project-code-review`.
2. Edit skill text only for the rename, cross-references and Claude Code behavior. Keep all rules and verdict criteria.
3. Leave `AGENTS.md` unchanged and add no `CLAUDE.md`.
4. Update `PROJECT_CONTEXT.md`. Keep historical reports byte-identical and add an index explaining them.

## Validation
- Static: frontmatter checks and `claude plugin validate`.
- Discovery: fresh sessions, `/skills`, explicit invocation.
- Behavior: nine synthetic cases in disposable repositories outside the project, in default permission mode.
- No commits, dependency installs or real data.
