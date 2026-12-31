# Scheduled import and export

Module `CommerceMigration_ScheduledJobs`, folder `magento/CommerceMigration/ScheduledJobs/`. Design page: `docs/areas/33-category-rules-and-jobs.md`.

Daily, weekly or monthly export or import jobs.

**Look here for business logic about:** which data is exported or imported and how often.

## Where to change things

| To change | Go to |
|---|---|
| Export | Service/Exporter.php |
| Import | Service/Importer.php |
| FTP | Service/RemoteFile.php, Model/FileInfo.php |
| Failure email | Service/FailureMail.php |

## Rules to keep

- Local files stay under var/; remote files are on an FTP server, as in Commerce.
- A failed job emails its receiver.

## Facts from the code

- Tables: `magento_scheduled_operations`
- Admin address: `jobsadmin/`
- Cron `commerce_scheduled_jobs`: `Cron\Run`
- Tests: 2 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/Exporter.php`
Writes one export file under var or to the FTP server.
- `export(string $entity, array $info=…): string`

### `Service/Importer.php`
Imports one file that lies under var.
- `import(string $entity, string $behavior, string $path): void`

### `Service/FailureMail.php`
Tells the job's receiver that it failed, as Commerce does.
- `send(array $job, string $reason): void`

### `Service/RemoteFile.php`
Fetches and stores a job's file on an FTP server.
- `fetch(array $info): string`
- `store(array $info, string $name, string $content): void`

### `Service/JobService.php`
Runs the jobs that are due.
- `runDue(): void`
- `run(int $id): bool`
- `add(array $input): void`
- `delete(int $id): void`
