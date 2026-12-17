create table "domains" (
  "id" uuid not null,
  "organisation_id" uuid not null,
  "name" text not null,
  "enabled" boolean not null default '1',
  "created_at" timestamp(0) without time zone null,
  "updated_at" timestamp(0) without time zone null
);

ALTER TABLE
  "domains" owner TO "dpr";

alter table
  "domains"
add
  constraint "domains_organisations_id_foreign" foreign key ("organisation_id") references "organisations" ("id") on delete cascade;

alter table
  "domains"
add
  primary key ("id");

create index "domains_name_index" on "domains" ("name");

create table "departments" (
  "id" uuid not null,
  "organisation_id" uuid not null,
  "name" text not null,
  "enabled" boolean not null default '1',
  "created_at" timestamp(0) without time zone null,
  "updated_at" timestamp(0) without time zone null
);

ALTER TABLE
  "departments" owner TO "dpr";

alter table
  "departments"
add
  constraint "departments_organisations_id_foreign" foreign key ("organisation_id") references "organisations" ("id") on delete cascade;

alter table
  "departments"
add
  primary key ("id");

create index "departments_name_index" on "departments" ("name");

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_23_100000_create_domains_and_departments"',
    now(),
    now()
  );