alter table
  "wpg_goals"
add
  column "article_5" boolean not null default '0';

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_210000_add_article_5_to_wpg_goals"',
    now(),
    now()
  );