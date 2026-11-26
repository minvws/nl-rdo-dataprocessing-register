alter table
  "algorithm_records"
add
  column "type_algorithm" boolean null;

alter table
  "algorithm_records"
add
  column "type_ai_system" boolean null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_100000_add_type_to_algorithm_records"',
    now(),
    now()
  );