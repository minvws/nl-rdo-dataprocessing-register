alter table
  "algorithm_records"
add
  column "process" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_120000_add_process_to_algorithm_records"',
    now(),
    now()
  );