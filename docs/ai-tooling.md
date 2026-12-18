# AI agent tooling

One shared setup for all AI coding agents (Claude Code, Codex, Cursor, Copilot, Gemini CLI, Junie, …).

## Structure

```
AGENTS.md                      # rules for every agent – edit this one
CLAUDE.md                      # contains only "@AGENTS.md" (Claude doesn't read AGENTS.md natively)
.agents/skills/<name>/SKILL.md # shared skills (Agent Skills format)
.claude/skills -> ../.agents/skills   # symlink so Claude Code sees the same skills
.claude/settings.json          # shared Claude Code permissions (committed)
.mcp.json                      # Laravel Boost MCP server
```

## Rules
- Write project rules in `AGENTS.md` only. Never put rules in `CLAUDE.md`.
- Laravel Boost adds its own section to `AGENTS.md` between `<laravel-boost-guidelines>` markers. Don't edit that block by hand; run `php artisan boost:update`.
- Personal overrides go in `.claude/settings.local.json` (ignored by git).

## Adding a skill
1. Create `.agents/skills/<skill-name>/SKILL.md`:
   ```markdown
   ---
   name: skill-name
   description: When the agent should use this skill.
   ---

   Step-by-step instructions…
   ```
2. Commit it. Claude finds it through the `.claude/skills` symlink; other agents read `.agents/skills` directly.

## MCP (Laravel Boost)
After `composer install`, run `php artisan boost:install` once. `.mcp.json` (Claude Code) is committed. Editor-specific configs (`.cursor/`, `.junie/`, Copilot) are generated locally and ignored.

## Windows
The `.claude/skills` symlink needs symlink support in git:
```
git config core.symlinks true
```
(and Developer Mode enabled, or an elevated shell, when cloning).
