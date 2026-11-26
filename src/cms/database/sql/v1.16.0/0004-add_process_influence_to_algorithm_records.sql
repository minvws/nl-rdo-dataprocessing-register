alter table
  "algorithm_records"
add
  column "process_influence" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_130000_add_process_influence_to_algorithm_records"',
    now(),
    now()
  );