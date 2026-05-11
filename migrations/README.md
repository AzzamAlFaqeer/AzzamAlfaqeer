# Migrations

This directory stores ordered PostgreSQL migration files for the project.

Conventions:
- Use zero-padded numeric prefixes so files sort correctly.
- Keep each migration idempotent where practical.
- Put only one logical change set in each file.
- Prefer descriptive names such as `001_create_users_table.sql`.

The migration runner is `scripts/apply_migrations.php`.
