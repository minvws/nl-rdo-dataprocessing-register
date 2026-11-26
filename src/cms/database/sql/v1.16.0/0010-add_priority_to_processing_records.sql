alter table
  "avg_processor_processing_records"
add
  column "priority" varchar(255) null;

alter table
  "avg_responsible_processing_records"
add
  column "priority" varchar(255) null;

alter table
  "wpg_processing_records"
add
  column "priority" varchar(255) null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_09_120000_add_priority_to_processing_records"',
    now(),
    now()
  );