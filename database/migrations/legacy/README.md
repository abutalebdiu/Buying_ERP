# Legacy migrations (not run)

These 14 tables were in the old code but are not on the live server database
(`database/DB/buying_erp_fresh.sql`). Laravel only runs files directly inside
`database/migrations`, so files in this folder are kept for history and are not run.

Batch B0 (`2026_12_15_000001_cleanup_migration_records.php`) removes their old
records from the `migrations` table. See `docs/plan/Buying_ERP_Database_Design.md`.
