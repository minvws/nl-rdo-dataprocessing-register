alter table
  "algorithm_records"
add
  column "risk_high_risk_ai_system" boolean null;

alter table
  "algorithm_records"
add
  column "risk_high_risk_ai_system_explanation" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_140000_add_high_risk_ai_system_to_algorithm_records"',
    now(),
    now()
  );