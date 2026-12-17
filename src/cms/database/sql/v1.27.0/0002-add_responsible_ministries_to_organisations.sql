alter table
  "organisations"
add
  column "responsible_ministries" text null;

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_16_100000_add_responsible_ministries_to_organisations"',
    now(),
    now()
  );