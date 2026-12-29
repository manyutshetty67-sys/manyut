# Student Admission Portal

PHP admission form with a protected PostgreSQL-backed production mode and a non-collecting public demo mode.

## Free Render demo

The `render.yaml` Blueprint creates only a free Singapore web service. It sets `APP_MODE=demo`, which disables every submission and administration endpoint. The form controls are disabled, and the site warns visitors not to enter real personal information. Render's free web service may sleep when idle, so initial loads can be delayed.

This demo has no database, does not retain applications or photos, and is not suitable for real admissions.

## Production deployment

Real admissions require durable private database hosting and a production web service. Configure a private PostgreSQL `DATABASE_URL`, `ADMIN_USERNAME`, and a strong `ADMIN_PASSWORD` (at least 32 characters), then unset `APP_MODE=demo`. Do not use Render's free PostgreSQL for real applications: free databases have limited lifetime and do not provide production-grade backups or availability.

The production mode stores applicant details and re-encoded photos in PostgreSQL, protects administration with HTTP Basic Authentication over HTTPS, requires CSRF protection for deletion, and deletes records after 180 days. Review and replace the baseline privacy notice with institution-approved wording before accepting applications.

Do not commit database credentials, admin passwords, or applicant data. The `.gitignore` excludes future uploads.
