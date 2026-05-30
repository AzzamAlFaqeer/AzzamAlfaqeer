# GitHub Release Checklist

## Readiness Score

**72 / 100**

The project is substantial and demonstrates real business depth, but it still carries internal-development residue that should be cleaned before a polished public launch.

## Strengths

- Broad business coverage across operations and accounting
- Multi-tenant capability with platform administration
- Real-world finance features such as period locking and annual closing
- Arabic-first UI and business workflows
- Optional React frontend alongside classic PHP views
- Good amount of operational tooling and smoke-check scripts

## Weaknesses

- Security posture was originally local-development oriented
- API controller is monolithic and only lightly structured
- Documentation existed, but much of it was internal and not recruiter-facing
- Test coverage is sparse
- Repository contains many one-off scripts, backups, and local artifacts
- Public deployment guidance is not yet production-grade

## Temporary Files Audit

### Safe to Delete

- `annual_closing_report.txt`
- `super_admin_update.md`
- `aggressive_fix.php`
- `check_print_mode.php`
- `fix_all_encodings.php`
- `fix_encoding.php`
- `smart_fix.php`
- `test_perm.php`
- `test_render_audit.php`
- `test_view.php`

### Review Before Deleting

- `docs/*`
  Many files are useful internally, but not all belong in a polished public repository.

- `scripts/fix_annual_closing_encoding*.php`
- `scripts/check_*`
- `scripts/cleanup_*`
- `scripts/gen.php`
- `scripts/test_deepseek.php`
- `scripts/seed_azzam_data.php`

These should be triaged into:

- keep as supported tooling
- move to `tools/internal/`
- remove entirely

### Keep

- `config/database.sql`
- `scripts/apply_migrations.php`
- smoke checks that validate supported modules
- docs that explain architecture, backups, and major workflows

## Code Quality Review

### Key Findings

- `api/index.php`
  A single switch-based controller handles many unrelated actions. This increases coupling and makes permissions, validation, and tests harder to scale.

- `scripts/`
  The scripts directory mixes migrations, supported maintenance tasks, diagnostics, local experiments, and repair one-offs. This creates onboarding noise.

- `modules/*`
  Some modules duplicate patterns for CRUD, filtering, printing, and form handling instead of sharing reusable services.

- SQL migration strategy
  Large monolithic SQL files are practical but difficult to audit over time compared with discrete migration units.

### Performance / Maintainability Recommendations

- Break `api/index.php` into dedicated endpoint handlers
- Consolidate shared CRUD and reporting helpers
- Add explicit service classes for accounting periods, annual closing, and fixed assets
- Replace ad hoc scripts with documented CLI commands where possible
- Add targeted integration tests for the most sensitive financial workflows

## Remaining Tasks

### Security

- **Critical** Rotate any secrets previously committed in Git history
- **High** Restrict CORS in `api/index.php`
- **High** Remove or harden predictable-password seed scripts
- **High** Purge backups, screenshots, and runtime traces from public history
- **Medium** Add security headers and deployment hardening notes

### Documentation

- **High** Add real screenshots and sample workflow GIFs
- **Medium** Add deployment guide for Apache + PostgreSQL
- **Medium** Add module-by-module user guide in English
- **Low** Add architecture diagrams

### Features

- **Medium** Separate public sample/demo data from real operational seed data
- **Medium** Expose stable API contracts if external integrations are intended
- **Low** Add English UI localization path

### Testing

- **High** Add regression coverage for annual closing, period locks, and invoice posting
- **High** Add auth and permission tests
- **Medium** Add API contract tests for `api/index.php`
- **Medium** Add smoke coverage for super admin tenant provisioning

### UI / UX

- **Medium** Standardize remaining legacy screens to the modern theme
- **Low** Add recruiter-friendly screenshots and demo tenant walkthrough

### Performance

- **Medium** Review dashboard aggregate queries for indexing opportunities
- **Medium** Audit repeated table existence checks in hot paths
- **Low** Profile heavy reporting and Jasper generation flows

## Final Pre-Publish Checklist

- [ ] Remove non-public runtime artifacts from the working tree
- [ ] Decide which internal docs should stay public
- [ ] Add a license
- [ ] Add screenshots
- [ ] Rotate secrets
- [ ] Validate clean install from `.env.example`
- [ ] Run smoke checks on a clean database
