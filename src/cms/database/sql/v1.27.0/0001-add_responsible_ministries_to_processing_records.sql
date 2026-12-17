alter table
  "avg_responsible_processing_records"
add
  column "responsible_ministries" text null;

alter table
  "avg_processor_processing_records"
add
  column "responsible_ministries" text null;

alter table
  "wpg_processing_records"
add
  column "responsible_ministries" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_10_100000_add_responsible_ministries_to_processing_records"',
    now(),
    now()
  );