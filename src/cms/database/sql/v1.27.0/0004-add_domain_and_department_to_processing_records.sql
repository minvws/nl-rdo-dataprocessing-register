alter table
  "avg_responsible_processing_records"
add
  column "domain_id" uuid null;

alter table
  "avg_responsible_processing_records"
add
  constraint "avg_res_pro_rec_domains_id_foreign" foreign key ("domain_id") references "domains" ("id");

alter table
  "avg_responsible_processing_records"
add
  column "department_id" uuid null;

alter table
  "avg_responsible_processing_records"
add
  constraint "avg_res_pro_rec_departments_id_foreign" foreign key ("department_id") references "departments" ("id");

alter table
  "avg_processor_processing_records"
add
  column "domain_id" uuid null;

alter table
  "avg_processor_processing_records"
add
  constraint "avg_pro_pro_rec_domains_id_foreign" foreign key ("domain_id") references "domains" ("id");

alter table
  "avg_processor_processing_records"
add
  column "department_id" uuid null;

alter table
  "avg_processor_processing_records"
add
  constraint "avg_pro_pro_rec_departments_id_foreign" foreign key ("department_id") references "departments" ("id");

alter table
  "wpg_processing_records"
add
  column "domain_id" uuid null;

alter table
  "wpg_processing_records"
add
  constraint "wpg_proce_recor_domains_id_foreign" foreign key ("domain_id") references "domains" ("id");

alter table
  "wpg_processing_records"
add
  column "department_id" uuid null;

alter table
  "wpg_processing_records"
add
  constraint "wpg_proce_recor_departments_id_foreign" foreign key ("department_id") references "departments" ("id");

INSERT INTO "admin_log_entries" (
  "message", "created_at", "updated_at"
)
values
  (
    'Migrated "2026_11_23_110000_add_domain_and_department_to_processing_records"',
    now(),
    now()
  );