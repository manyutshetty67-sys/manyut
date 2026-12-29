# Student Admission Portal

PHP admission form with private PostgreSQL storage for application details and photos.

## Deploy to Render

The `render.yaml` Blueprint creates a Singapore web service, private PostgreSQL database, and hourly retention-cleanup job. Connect this GitHub repository to Render and apply the Blueprint. The minimum plans currently cost approximately $14/month before tax or additional usage: $7/month for the web service, $6/month for PostgreSQL, and at least $1/month for the cleanup job. Confirm current prices in Render before provisioning.

Render supplies `DATABASE_URL` and generates `ADMIN_PASSWORD`. The admin username is `admissions-admin`. Retrieve or rotate the generated password in the Render service's environment settings; do not add credentials to this repository.

Open `/admin.php` over HTTPS and authenticate with the configured admin credentials. Administrators can view application details and photos, and delete individual applications. Applications and photos are removed automatically after 180 days; the hourly cleanup job keeps deletion within one hour of the retention deadline.

## Data handling

- Applicant details and photo bytes are stored in the private PostgreSQL database, not in the public `uploads/` directory.
- Photos are checked and re-encoded before storage to strip metadata.
- The public submission response shows only a random reference number, not the applicant's personal details.
- The administration page uses HTTP Basic Authentication over Render HTTPS, and deletion requests require a CSRF token.
- The privacy notice is a baseline. Replace it with the institution's approved notice and contact information before accepting real applications.

Do not commit database credentials, admin passwords, or real applicant data. The `.gitignore` excludes future uploads.
