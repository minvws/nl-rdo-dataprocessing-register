alter table
  "algorithm_records"
add
  column "type_explanation" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_110000_add_type_explanation_to_algorithm_records"',
    now(),
    now()
  );