alter table
  "algorithm_records"
add
  column "risk_transparency_obligations" boolean null;

alter table
  "algorithm_records"
add
  column "risk_transparency_obligations_explanation" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_150000_add_transparency_obligations_to_algorithm_records"',
    now(),
    now()
  );