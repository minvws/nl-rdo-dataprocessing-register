alter table
  "algorithm_records"
add
  column "impact_with_consequences_explanation" text null;

alter table
  "algorithm_records"
add
  column "impact_more_algorithms_applied_explanation" text null;

alter table
  "algorithm_records"
add
  column "impact_effect_on_outcome_explanation" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_160000_add_impact_explanations_to_algorithm_records"',
    now(),
    now()
  );