alter table
  "wpg_goals"
add
  column "article_2" boolean not null default '0';

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_10_28_200000_add_article_2_to_wpg_goals"',
    now(),
    now()
  );