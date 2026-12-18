# Development

> 🚧 Partial – local setup steps will be added after the Laravel scaffold.

## Rules
Project rules for humans and AI agents live in [`AGENTS.md`](../AGENTS.md).

## Tooling
- Format: `vendor/bin/pint`
- Static analysis: `vendor/bin/phpstan analyse` (Larastan, level 5)
- Commits: Conventional Commits (`feat:`, `fix:`, `chore:` …), required by release-please
- Migrations must pass `migrate:fresh` and `migrate:rollback` (checked in CI)

## AI agents
See [AI agent tooling](ai-tooling.md).
