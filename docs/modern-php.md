# Modern PHP and component migrations

The development package accepts PHP 8.4, 8.5 and 8.6 after verification on
8.4.28, 8.5.13 and 8.6.0 on Linux with MariaDB 11.8.9. Existing Composer
identity, installation directory and the conflict with `fuel/oil` are retained.

When generating a migration on the new remastered core, Oil obtains its
namespace from `Migrate_Namespace::for_component()`. Application and module
migrations therefore follow the core's component namespace policy and explicit
`migrations.namespaces` overrides. The helper does not initialize migration
history or query the database during generation. Existing older cores retain
the legacy `Fuel\Migrations` generator namespace.

The new core still discovers historical migrations in `Fuel\Migrations`; it
also detects cross-component class collisions before executing a selected
migration plan. Use the core migration namespace documentation when converting
existing files. Historical migration identifiers and tables are not renamed by
this generator change.

The core's `tools/verify-companions.php --group=oil` passed 26 checks on each
runtime: real generated task dispatch, generated model syntax, database-free
migration generation, application/module namespace selection and an explicit
override, and real MariaDB up/down operations for three components whose class
basenames are identical. The checks operate only in a disposable synthetic app.

Scaffolding templates, every generator flag, interactive console commands and
every historical project are not covered by this acceptance subset. See the
core's `docs/companion-acceptance.md` for reproducible commands and release scope.
