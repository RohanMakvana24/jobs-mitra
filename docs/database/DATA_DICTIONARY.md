# Data dictionary

Generated from the isolated development MySQL-compatible schema. Migration files are authoritative.

## administrative_actions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| actor_id | bigint(20) unsigned | YES | NULL | MUL |  |
| action | varchar(80) | NO |  |  |  |
| status | varchar(24) | NO |  |  |  |
| safe_summary | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## analytics_events

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | YES | NULL | MUL |  |
| event_type | varchar(40) | NO |  |  |  |
| dedupe_hash | char(64) | YES | NULL |  |  |
| bot_suspected | tinyint(1) | NO | 0 |  |  |
| occurred_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## answer_keys

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| version_type | varchar(24) | NO |  |  |  |
| paper_set | varchar(24) | YES | NULL |  |  |
| published_on | date | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## audit_logs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| actor_id | bigint(20) unsigned | YES | NULL | MUL |  |
| action | varchar(80) | NO |  |  |  |
| entity_type | varchar(80) | NO |  | MUL |  |
| entity_id | bigint(20) unsigned | YES | NULL |  |  |
| before_values | longtext | YES | NULL |  |  |
| after_values | longtext | YES | NULL |  |  |
| correlation_id | varchar(255) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## blogs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| author_id | bigint(20) unsigned | YES | NULL | MUL |  |
| blog_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| featured_media_asset_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| excerpt | text | YES | NULL |  |  |
| content | longtext | YES | NULL |  |  |
| publication_status | varchar(24) | NO | 'draft' | MUL |  |
| scheduled_at | timestamp | YES | NULL |  |  |
| published_at | timestamp | YES | NULL |  |  |
| archived_at | timestamp | YES | NULL |  |  |
| seo_title | varchar(255) | YES | NULL |  |  |
| seo_description | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## blog_categories

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## blog_related_recruitments

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| blog_id | bigint(20) unsigned | NO |  | PRI |  |
| recruitment_id | bigint(20) unsigned | NO |  | PRI |  |

## blog_revisions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| blog_id | bigint(20) unsigned | NO |  | MUL |  |
| editor_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| content | longtext | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## blog_tags

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## blog_tag_relations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| blog_id | bigint(20) unsigned | NO |  | PRI |  |
| blog_tag_id | bigint(20) unsigned | NO |  | PRI |  |

## cache

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| key | varchar(255) | NO |  | PRI |  |
| value | mediumtext | NO |  |  |  |
| expiration | int(11) | NO |  |  |  |

## cache_locks

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| key | varchar(255) | NO |  | PRI |  |
| owner | varchar(255) | NO |  |  |  |
| expiration | int(11) | NO |  |  |  |

## call_letters

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| official_url | varchar(2048) | NO |  |  |  |
| available_from | date | YES | NULL |  |  |
| available_until | date | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## crawl_errors

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| crawl_task_id | bigint(20) unsigned | NO |  | MUL |  |
| error_code | varchar(64) | NO |  |  |  |
| safe_message | text | NO |  |  |  |
| occurred_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## crawl_runs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| mode | varchar(24) | NO |  |  |  |
| status | varchar(24) | NO | 'pending' |  |  |
| started_at | timestamp | YES | NULL |  |  |
| completed_at | timestamp | YES | NULL |  |  |
| items_discovered | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## crawl_tasks

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| crawl_run_id | bigint(20) unsigned | NO |  | MUL |  |
| source_endpoint_id | bigint(20) unsigned | YES | NULL | MUL |  |
| status | varchar(24) | NO | 'pending' | MUL |  |
| attempts | smallint(5) unsigned | NO | 0 |  |  |
| next_retry_at | timestamp | YES | NULL |  |  |
| started_at | timestamp | YES | NULL |  |  |
| completed_at | timestamp | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## departments

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| parent_id | bigint(20) unsigned | YES | NULL | MUL |  |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| description | text | YES | NULL |  |  |
| official_website_url | varchar(2048) | YES | NULL |  |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## discovered_items

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| crawl_run_id | bigint(20) unsigned | YES | NULL | MUL |  |
| external_identifier | varchar(255) | YES | NULL |  |  |
| url | varchar(2048) | NO |  |  |  |
| url_hash | char(64) | NO |  |  |  |
| content_fingerprint | char(64) | YES | NULL |  |  |
| status | varchar(24) | NO | 'discovered' |  |  |
| discovered_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## districts

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| state_id | bigint(20) unsigned | NO |  | MUL |  |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## documents

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| title | varchar(255) | NO |  |  |  |
| document_type | varchar(40) | NO |  |  |  |
| language | varchar(8) | YES | NULL |  |  |
| official_publication_date | date | YES | NULL |  |  |
| verification_status | varchar(24) | NO | 'unverified' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## document_source_links

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| document_id | bigint(20) unsigned | NO |  | MUL |  |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| url | varchar(2048) | NO |  |  |  |
| url_hash | char(64) | NO |  |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## document_versions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| document_id | bigint(20) unsigned | NO |  | MUL |  |
| version_number | int(10) unsigned | NO |  |  |  |
| source_url | varchar(2048) | YES | NULL |  |  |
| mime_type | varchar(255) | YES | NULL |  |  |
| file_extension | varchar(20) | YES | NULL |  |  |
| file_size | bigint(20) unsigned | YES | NULL |  |  |
| sha256 | char(64) | YES | NULL | UNI |  |
| storage_disk | varchar(255) | YES | NULL |  |  |
| storage_path | varchar(2048) | YES | NULL |  |  |
| download_status | varchar(24) | NO | 'external' |  |  |
| extraction_status | varchar(24) | NO | 'pending' |  |  |
| page_count | int(10) unsigned | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## eligibility_rules

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| eligibility_rule_group_id | bigint(20) unsigned | NO |  | MUL |  |
| rule_type | varchar(40) | NO |  |  |  |
| operator | varchar(16) | YES | NULL |  |  |
| value | varchar(255) | YES | NULL |  |  |
| official_text | text | YES | NULL |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## eligibility_rule_groups

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| parent_group_id | bigint(20) unsigned | YES | NULL | MUL |  |
| operator | varchar(3) | NO |  |  |  |
| sort_order | smallint(5) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## employment_types

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## examination_types

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## exam_patterns

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| total_marks | decimal(8,2) | YES | NULL |  |  |
| duration_minutes | int(10) unsigned | YES | NULL |  |  |
| negative_marking | decimal(5,2) | YES | NULL |  |  |
| official_text | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## exam_schedules

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| exam_date | date | YES | NULL |  |  |
| starts_at | timestamp | YES | NULL |  |  |
| ends_at | timestamp | YES | NULL |  |  |
| shift | varchar(255) | YES | NULL |  |  |
| status | varchar(24) | NO | 'tentative' |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## exam_subjects

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| name | varchar(255) | NO |  |  |  |
| marks | decimal(8,2) | YES | NULL |  |  |
| sort_order | smallint(5) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## extracted_records

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extraction_attempt_id | bigint(20) unsigned | NO |  | MUL |  |
| payload | longtext | NO |  |  |  |
| schema_version | varchar(32) | NO |  |  |  |
| status | varchar(24) | NO | 'unverified' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |
| confidence_metadata | longtext | YES | NULL |  |  |
| completed_at | timestamp | YES | NULL |  |  |

## extraction_attempts

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extraction_job_id | bigint(20) unsigned | NO |  | MUL |  |
| method | varchar(32) | NO |  |  |  |
| status | varchar(24) | NO |  |  |  |
| model_alias | varchar(255) | YES | NULL |  |  |
| duration_ms | int(10) unsigned | YES | NULL |  |  |
| safe_error | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |
| gateway | varchar(32) | YES | NULL |  |  |
| prompt_version | varchar(32) | YES | NULL |  |  |
| input_tokens | int(10) unsigned | YES | NULL |  |  |
| output_tokens | int(10) unsigned | YES | NULL |  |  |
| error_category | varchar(48) | YES | NULL |  |  |

## extraction_jobs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| discovered_item_id | bigint(20) unsigned | NO |  | MUL |  |
| status | varchar(24) | NO | 'pending' | MUL |  |
| attempts | smallint(5) unsigned | NO | 0 |  |  |
| next_retry_at | timestamp | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| input_fingerprint | char(64) | YES | NULL |  |  |
| completed_at | timestamp | YES | NULL |  |  |

## extraction_validation_errors

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extracted_record_id | bigint(20) unsigned | NO |  | MUL |  |
| field_path | varchar(255) | YES | NULL |  |  |
| error_code | varchar(64) | NO |  |  |  |
| safe_message | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## failed_jobs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| uuid | varchar(255) | NO |  | UNI |  |
| connection | text | NO |  |  |  |
| queue | text | NO |  |  |  |
| payload | longtext | NO |  |  |  |
| exception | longtext | NO |  |  |  |
| failed_at | timestamp | NO | current_timestamp() |  |  |

## feature_flags

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| key | varchar(255) | NO |  | UNI |  |
| is_enabled | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## historical_backfill_checkpoints

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| historical_backfill_run_id | bigint(20) unsigned | NO |  | MUL |  |
| cursor | varchar(2048) | YES | NULL |  |  |
| processed_count | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## historical_backfill_runs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| start_year | smallint(5) unsigned | YES | NULL |  |  |
| end_year | smallint(5) unsigned | YES | NULL |  |  |
| status | varchar(24) | NO | 'pending' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## ingestion_events

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extracted_record_id | bigint(20) unsigned | YES | NULL | MUL |  |
| recruitment_id | bigint(20) unsigned | YES | NULL | MUL |  |
| decision | varchar(24) | NO |  |  |  |
| idempotency_key | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## jobs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| queue | varchar(255) | NO |  | MUL |  |
| payload | longtext | NO |  |  |  |
| attempts | tinyint(3) unsigned | NO |  |  |  |
| reserved_at | int(10) unsigned | YES | NULL |  |  |
| available_at | int(10) unsigned | NO |  |  |  |
| created_at | int(10) unsigned | NO |  |  |  |

## job_batches

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | varchar(255) | NO |  | PRI |  |
| name | varchar(255) | NO |  |  |  |
| total_jobs | int(11) | NO |  |  |  |
| pending_jobs | int(11) | NO |  |  |  |
| failed_jobs | int(11) | NO |  |  |  |
| failed_job_ids | longtext | NO |  |  |  |
| options | mediumtext | YES | NULL |  |  |
| cancelled_at | int(11) | YES | NULL |  |  |
| created_at | int(11) | NO |  |  |  |
| finished_at | int(11) | YES | NULL |  |  |

## job_categories

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| parent_id | bigint(20) unsigned | YES | NULL | MUL |  |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## media_assets

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| uploaded_by | bigint(20) unsigned | YES | NULL | MUL |  |
| storage_disk | varchar(255) | NO |  |  |  |
| storage_path | varchar(2048) | NO |  |  |  |
| mime_type | varchar(255) | NO |  |  |  |
| file_size | bigint(20) unsigned | NO |  |  |  |
| alt_text | varchar(255) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## merit_lists

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| revision_number | smallint(5) unsigned | NO | 1 |  |  |
| status | varchar(24) | NO | 'provisional' |  |  |
| published_on | date | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## migrations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | int(10) unsigned | NO |  | PRI | auto_increment |
| migration | varchar(255) | NO |  |  |  |
| batch | int(11) | NO |  |  |  |

## notifications

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | YES | NULL | MUL |  |
| recruitment_update_id | bigint(20) unsigned | YES | NULL | MUL |  |
| type | varchar(48) | NO |  |  |  |
| title | varchar(255) | NO |  |  |  |
| body | text | YES | NULL |  |  |
| read_at | timestamp | YES | NULL |  |  |
| event_key | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## notification_deliveries

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| notification_id | bigint(20) unsigned | NO |  | MUL |  |
| channel | varchar(24) | NO |  |  |  |
| status | varchar(24) | NO | 'pending' | MUL |  |
| attempts | smallint(5) unsigned | NO | 0 |  |  |
| scheduled_at | timestamp | YES | NULL |  |  |
| sent_at | timestamp | YES | NULL |  |  |
| failed_at | timestamp | YES | NULL |  |  |
| safe_failure_reason | text | YES | NULL |  |  |
| idempotency_key | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## notification_preferences

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | MUL |  |
| notification_type | varchar(48) | NO |  |  |  |
| in_app_enabled | tinyint(1) | NO | 1 |  |  |
| email_enabled | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## notification_templates

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| notification_type | varchar(48) | NO |  | MUL |  |
| channel | varchar(24) | NO |  |  |  |
| language | varchar(8) | NO |  |  |  |
| subject | varchar(255) | YES | NULL |  |  |
| body | text | NO |  |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## organizations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| department_id | bigint(20) unsigned | YES | NULL | MUL |  |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| official_website_url | varchar(2048) | YES | NULL |  |  |
| description | text | YES | NULL |  |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## outbox_events

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| event_type | varchar(80) | NO |  |  |  |
| aggregate_type | varchar(80) | NO |  |  |  |
| aggregate_id | bigint(20) unsigned | NO |  |  |  |
| payload | longtext | NO |  |  |  |
| idempotency_key | varchar(255) | NO |  | UNI |  |
| available_at | timestamp | YES | NULL |  |  |
| published_at | timestamp | YES | NULL | MUL |  |
| attempts | smallint(5) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## password_reset_tokens

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| email | varchar(255) | NO |  | PRI |  |
| token | varchar(255) | NO |  |  |  |
| created_at | timestamp | YES | NULL |  |  |

## permissions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  | UNI |  |
| slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## permission_role

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| permission_id | bigint(20) unsigned | NO |  | PRI |  |
| role_id | bigint(20) unsigned | NO |  | PRI |  |

## platform_settings

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| key | varchar(255) | NO |  | UNI |  |
| value | longtext | YES | NULL |  |  |
| value_type | varchar(24) | NO |  |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## publishing_jobs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| status | varchar(24) | NO | 'pending' | MUL |  |
| attempts | smallint(5) unsigned | NO | 0 |  |  |
| next_retry_at | timestamp | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## qualifications

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| level | varchar(40) | YES | NULL |  |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## qualification_aliases

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| qualification_id | bigint(20) unsigned | NO |  | MUL |  |
| alias | varchar(255) | NO |  |  |  |
| normalized_alias | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## qualification_specializations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| qualification_id | bigint(20) unsigned | NO |  | MUL |  |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## question_papers

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | YES | NULL | MUL |  |
| organization_id | bigint(20) unsigned | YES | NULL | MUL |  |
| examination_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| exam_year | smallint(5) unsigned | NO |  |  |  |
| paper_set | varchar(24) | YES | NULL |  |  |
| language | varchar(8) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitments

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| public_id | char(26) | NO |  | UNI |  |
| slug | varchar(255) | NO |  | UNI |  |
| advertisement_number | varchar(255) | YES | NULL |  |  |
| normalized_advertisement_number | varchar(255) | YES | NULL |  |  |
| title | varchar(255) | NO |  |  |  |
| title_gu | varchar(255) | YES | NULL |  |  |
| organization_id | bigint(20) unsigned | NO |  | MUL |  |
| department_id | bigint(20) unsigned | YES | NULL | MUL |  |
| job_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| employment_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| recruitment_year | smallint(5) unsigned | NO |  | MUL |  |
| description | longtext | YES | NULL |  |  |
| official_publication_date | date | YES | NULL |  |  |
| application_start_date | date | YES | NULL |  |  |
| application_deadline | date | YES | NULL |  |  |
| total_advertised_vacancies | int(10) unsigned | YES | NULL |  |  |
| lifecycle_status | varchar(32) | NO | 'upcoming' | MUL |  |
| publication_status | varchar(24) | NO | 'draft' | MUL |  |
| verification_status | varchar(24) | NO | 'unverified' |  |  |
| official_notification_url | varchar(2048) | YES | NULL |  |  |
| official_application_url | varchar(2048) | YES | NULL |  |  |
| official_website_url | varchar(2048) | YES | NULL |  |  |
| first_discovered_at | timestamp | YES | NULL |  |  |
| last_discovered_at | timestamp | YES | NULL |  |  |
| last_verified_at | timestamp | YES | NULL |  |  |
| first_published_at | timestamp | YES | NULL |  |  |
| last_material_update_at | timestamp | YES | NULL |  |  |
| archived_at | timestamp | YES | NULL |  |  |
| cancellation_reason | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_age_relaxations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| reservation_category_id | bigint(20) unsigned | NO |  | MUL |  |
| years | tinyint(3) unsigned | YES | NULL |  |  |
| official_text | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_application_fees

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| reservation_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| amount | decimal(10,2) | YES | NULL |  |  |
| currency | varchar(3) | NO | 'INR' |  |  |
| official_text | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_cutoffs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| reservation_category_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_post_id | bigint(20) unsigned | YES | NULL | MUL |  |
| marks | decimal(8,2) | NO |  |  |  |
| revision_number | smallint(5) unsigned | NO | 1 |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_daily_metrics

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| metric_date | date | NO |  |  |  |
| unique_views | int(10) unsigned | NO | 0 |  |  |
| watchlist_additions | int(10) unsigned | NO | 0 |  |  |
| save_additions | int(10) unsigned | NO | 0 |  |  |
| apply_clicks | int(10) unsigned | NO | 0 |  |  |
| verified_updates | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_date_revisions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_important_date_id | bigint(20) unsigned | NO |  | MUL |  |
| old_start_date | date | YES | NULL |  |  |
| new_start_date | date | YES | NULL |  |  |
| old_start_at | timestamp | YES | NULL |  |  |
| new_start_at | timestamp | YES | NULL |  |  |
| old_end_date | date | YES | NULL |  |  |
| new_end_date | date | YES | NULL |  |  |
| old_end_at | timestamp | YES | NULL |  |  |
| new_end_at | timestamp | YES | NULL |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| reason | varchar(255) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_documents

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| recruitment_id | bigint(20) unsigned | NO |  | PRI |  |
| document_id | bigint(20) unsigned | NO |  | PRI |  |
| role | varchar(40) | YES | NULL |  |  |

## recruitment_duplicate_candidates

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| candidate_recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| status | varchar(24) | NO | 'pending' |  |  |
| reason | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_exam_stages

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| examination_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| name | varchar(255) | NO |  |  |  |
| sequence | smallint(5) unsigned | NO | 1 |  |  |
| status | varchar(24) | NO | 'planned' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_experience_requirements

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| minimum_months | smallint(5) unsigned | YES | NULL |  |  |
| field | varchar(255) | YES | NULL |  |  |
| official_text | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_identifiers

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| organization_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_year | smallint(5) unsigned | NO |  |  |  |
| identifier_type | varchar(40) | NO |  | MUL |  |
| raw_value | varchar(255) | NO |  |  |  |
| normalized_value | varchar(255) | NO |  |  |  |
| is_verified | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_important_dates

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_exam_stage_id | bigint(20) unsigned | YES | NULL | MUL |  |
| event_type | varchar(48) | NO |  |  |  |
| title | varchar(255) | YES | NULL |  |  |
| start_date | date | YES | NULL |  |  |
| start_at | timestamp | YES | NULL |  |  |
| end_date | date | YES | NULL |  |  |
| end_at | timestamp | YES | NULL |  |  |
| precision | varchar(16) | NO | 'unknown' |  |  |
| timezone | varchar(64) | YES | NULL |  |  |
| status | varchar(24) | NO | 'tentative' |  |  |
| verification_status | varchar(24) | NO | 'unverified' |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_posts

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| job_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| employment_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| post_code | varchar(255) | YES | NULL |  |  |
| advertised_vacancies | int(10) unsigned | YES | NULL |  |  |
| salary_min | decimal(12,2) | YES | NULL |  |  |
| salary_max | decimal(12,2) | YES | NULL |  |  |
| pay_level | varchar(255) | YES | NULL |  |  |
| experience_months | smallint(5) unsigned | YES | NULL |  |  |
| minimum_age | tinyint(3) unsigned | YES | NULL |  |  |
| maximum_age | tinyint(3) unsigned | YES | NULL |  |  |
| age_cutoff_date | date | YES | NULL |  |  |
| additional_requirements | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_post_locations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| state_id | bigint(20) unsigned | YES | NULL | MUL |  |
| district_id | bigint(20) unsigned | YES | NULL | MUL |  |
| location_text | varchar(255) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_post_qualifications

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| qualification_id | bigint(20) unsigned | NO |  | MUL |  |
| qualification_specialization_id | bigint(20) unsigned | YES | NULL | MUL |  |
| eligibility_rule_group_id | bigint(20) unsigned | YES | NULL | MUL |  |
| minimum_marks | decimal(5,2) | YES | NULL |  |  |
| official_text | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_post_vacancies

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_post_id | bigint(20) unsigned | NO |  | MUL |  |
| reservation_category_id | bigint(20) unsigned | NO |  | MUL |  |
| vacancies | int(10) unsigned | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_results

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | NO |  | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| revision_number | smallint(5) unsigned | NO | 1 |  |  |
| published_on | date | YES | NULL |  |  |
| status | varchar(24) | NO | 'provisional' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_revisions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_update_id | bigint(20) unsigned | YES | NULL | MUL |  |
| field_name | varchar(255) | NO |  |  |  |
| old_value | longtext | YES | NULL |  |  |
| new_value | longtext | YES | NULL |  |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_slug_redirects

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| old_slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_source_links

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| external_identifier | varchar(255) | YES | NULL |  |  |
| source_url | varchar(2048) | NO |  |  |  |
| source_url_hash | varchar(64) | NO |  |  |  |
| first_seen_at | timestamp | YES | NULL |  |  |
| last_seen_at | timestamp | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_status_history

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| status_type | varchar(24) | NO |  |  |  |
| old_status | varchar(32) | YES | NULL |  |  |
| new_status | varchar(32) | NO |  |  |  |
| recruitment_update_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_timeline_events

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_update_id | bigint(20) unsigned | YES | NULL | MUL |  |
| recruitment_exam_stage_id | bigint(20) unsigned | YES | NULL | MUL |  |
| event_type | varchar(48) | NO |  |  |  |
| title | varchar(255) | NO |  |  |  |
| event_date | date | YES | NULL |  |  |
| event_at | timestamp | YES | NULL |  |  |
| precision | varchar(16) | NO | 'unknown' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_trending_scores

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| score | decimal(12,4) | NO |  | MUL |  |
| calculated_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_updates

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_post_id | bigint(20) unsigned | YES | NULL | MUL |  |
| recruitment_exam_stage_id | bigint(20) unsigned | YES | NULL | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| update_type | varchar(48) | NO |  | MUL |  |
| title | varchar(255) | NO |  |  |  |
| summary | text | YES | NULL |  |  |
| changes | longtext | YES | NULL |  |  |
| official_publication_date | date | YES | NULL |  |  |
| effective_date | date | YES | NULL |  |  |
| discovered_at | timestamp | YES | NULL |  |  |
| verified_at | timestamp | YES | NULL |  |  |
| published_at | timestamp | YES | NULL |  |  |
| content_fingerprint | char(64) | YES | NULL |  |  |
| verification_status | varchar(24) | NO | 'unverified' |  |  |
| publication_status | varchar(24) | NO | 'draft' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## recruitment_watchlists

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| event_preferences | longtext | YES | NULL |  |  |
| notifications_enabled | tinyint(1) | NO | 1 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## reservation_categories

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## roles

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  | UNI |  |
| slug | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## role_user

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| role_id | bigint(20) unsigned | NO |  | PRI |  |
| user_id | bigint(20) unsigned | NO |  | PRI |  |

## saved_recruitments

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| user_id | bigint(20) unsigned | NO |  | PRI |  |
| recruitment_id | bigint(20) unsigned | NO |  | PRI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## scheduled_reminders

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| reminder_type | varchar(40) | NO |  |  |  |
| scheduled_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| status | varchar(24) | NO | 'pending' | MUL |  |
| idempotency_key | varchar(255) | NO |  | UNI |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## seo_metadata

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| entity_type | varchar(80) | NO |  | MUL |  |
| entity_id | bigint(20) unsigned | NO |  |  |  |
| canonical_url | varchar(2048) | YES | NULL |  |  |
| meta_title | varchar(255) | YES | NULL |  |  |
| meta_description | text | YES | NULL |  |  |
| og_image_url | varchar(2048) | YES | NULL |  |  |
| is_indexable | tinyint(1) | NO | 1 |  |  |
| include_in_sitemap | tinyint(1) | NO | 1 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## sessions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | varchar(255) | NO |  | PRI |  |
| user_id | bigint(20) unsigned | YES | NULL | MUL |  |
| ip_address | varchar(45) | YES | NULL |  |  |
| user_agent | text | YES | NULL |  |  |
| payload | longtext | NO |  |  |  |
| last_activity | int(11) | NO |  | MUL |  |

## sources

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| organization_id | bigint(20) unsigned | YES | NULL | MUL |  |
| name | varchar(255) | NO |  |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| base_url | varchar(2048) | NO |  |  |  |
| source_type | varchar(16) | NO |  |  |  |
| language | varchar(8) | YES | NULL |  |  |
| verification_status | varchar(24) | NO | 'unreviewed' |  |  |
| permission_status | varchar(24) | NO | 'unreviewed' |  |  |
| robots_review_status | varchar(24) | NO | 'unreviewed' |  |  |
| terms_review_status | varchar(24) | NO | 'unreviewed' |  |  |
| priority | smallint(5) unsigned | NO | 100 |  |  |
| is_enabled | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## source_crawl_configs

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | UNI |  |
| parser_adapter | varchar(255) | YES | NULL |  |  |
| interval_minutes | int(10) unsigned | NO | 1440 |  |  |
| request_timeout_seconds | smallint(5) unsigned | NO | 30 |  |  |
| max_concurrency | tinyint(3) unsigned | NO | 1 |  |  |
| metadata | longtext | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## source_endpoints

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | MUL |  |
| endpoint_type | varchar(40) | NO |  |  |  |
| url | varchar(2048) | NO |  |  |  |
| url_hash | varchar(64) | NO |  |  |  |
| is_enabled | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## source_snapshots

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| discovered_item_id | bigint(20) unsigned | NO |  | MUL |  |
| content_fingerprint | char(64) | NO |  |  |  |
| storage_path | varchar(2048) | YES | NULL |  |  |
| captured_at | timestamp | NO | current_timestamp() |  | on update current_timestamp() |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## source_sync_states

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| source_id | bigint(20) unsigned | NO |  | UNI |  |
| last_success_at | timestamp | YES | NULL |  |  |
| last_failure_at | timestamp | YES | NULL |  |  |
| next_sync_at | timestamp | YES | NULL |  |  |
| consecutive_failures | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## states

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name_en | varchar(255) | NO |  |  |  |
| name_gu | varchar(255) | YES | NULL |  |  |
| slug | varchar(255) | NO |  | UNI |  |
| code | varchar(12) | NO |  | UNI |  |
| is_active | tinyint(1) | NO | 1 |  |  |
| sort_order | int(10) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## student_applications

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_post_id | bigint(20) unsigned | YES | NULL | MUL |  |
| status | varchar(32) | NO | 'interested' |  |  |
| applied_on | date | YES | NULL |  |  |
| private_notes | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## student_application_status_history

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| student_application_id | bigint(20) unsigned | NO |  | MUL |  |
| old_status | varchar(32) | YES | NULL |  |  |
| new_status | varchar(32) | NO |  |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## student_educations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| student_profile_id | bigint(20) unsigned | NO |  | MUL |  |
| qualification_id | bigint(20) unsigned | NO |  | MUL |  |
| qualification_specialization_id | bigint(20) unsigned | YES | NULL | MUL |  |
| passing_year | smallint(5) unsigned | YES | NULL |  |  |
| completion_status | varchar(24) | NO |  |  |  |
| score | decimal(6,2) | YES | NULL |  |  |
| score_type | varchar(16) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## student_job_preferences

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| student_profile_id | bigint(20) unsigned | NO |  | MUL |  |
| job_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| employment_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## student_preferred_categories

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| student_profile_id | bigint(20) unsigned | NO |  | PRI |  |
| job_category_id | bigint(20) unsigned | NO |  | PRI |  |

## student_preferred_departments

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| student_profile_id | bigint(20) unsigned | NO |  | PRI |  |
| department_id | bigint(20) unsigned | NO |  | PRI |  |

## student_preferred_districts

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| student_profile_id | bigint(20) unsigned | NO |  | PRI |  |
| district_id | bigint(20) unsigned | NO |  | PRI |  |

## student_profiles

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| user_id | bigint(20) unsigned | NO |  | UNI |  |
| date_of_birth | date | YES | NULL |  |  |
| reservation_category_id | bigint(20) unsigned | YES | NULL | MUL |  |
| district_id | bigint(20) unsigned | YES | NULL | MUL |  |
| state_id | bigint(20) unsigned | YES | NULL | MUL |  |
| preferred_language | varchar(8) | NO | 'en' |  |  |
| experience_months | smallint(5) unsigned | YES | NULL |  |  |
| completion_percent | tinyint(3) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## syllabi

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| recruitment_exam_stage_id | bigint(20) unsigned | YES | NULL | MUL |  |
| organization_id | bigint(20) unsigned | YES | NULL | MUL |  |
| examination_type_id | bigint(20) unsigned | YES | NULL | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| year | smallint(5) unsigned | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## syllabus_topics

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| syllabus_id | bigint(20) unsigned | NO |  | MUL |  |
| parent_id | bigint(20) unsigned | YES | NULL | MUL |  |
| title | varchar(255) | NO |  |  |  |
| sort_order | smallint(5) unsigned | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## trending_configurations

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  | UNI |  |
| weights | longtext | NO |  |  |  |
| window_days | smallint(5) unsigned | NO | 7 |  |  |
| is_active | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## url_redirects

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| old_path | varchar(255) | NO |  | UNI |  |
| new_path | varchar(255) | NO |  |  |  |
| http_status | smallint(5) unsigned | NO | 301 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## users

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| name | varchar(255) | NO |  |  |  |
| email | varchar(255) | NO |  | UNI |  |
| email_verified_at | timestamp | YES | NULL |  |  |
| password | varchar(255) | NO |  |  |  |
| remember_token | varchar(100) | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |
| account_status | varchar(24) | NO | 'active' |  |  |
| preferred_language | varchar(8) | NO | 'en' |  |  |
| timezone | varchar(64) | NO | 'Asia/Kolkata' |  |  |
| last_login_at | timestamp | YES | NULL |  |  |
| suspended_at | timestamp | YES | NULL |  |  |
| suspension_reason | text | YES | NULL |  |  |

## verification_cases

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extracted_record_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | YES | NULL | MUL |  |
| status | varchar(24) | NO | 'pending' | MUL |  |
| proposed_decision | varchar(24) | YES | NULL |  |  |
| reviewer_id | bigint(20) unsigned | YES | NULL | MUL |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## verification_conflicts

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extracted_record_id | bigint(20) unsigned | NO |  | MUL |  |
| recruitment_id | bigint(20) unsigned | YES | NULL | MUL |  |
| field_name | varchar(255) | NO |  |  |  |
| proposed_value | longtext | YES | NULL |  |  |
| official_value | longtext | YES | NULL |  |  |
| status | varchar(24) | NO | 'open' |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## verification_decisions

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| extracted_record_id | bigint(20) unsigned | NO |  | MUL |  |
| reviewer_id | bigint(20) unsigned | YES | NULL | MUL |  |
| decision | varchar(24) | NO |  |  |  |
| reason | text | YES | NULL |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

## verification_evidence

| Column | Type | Nullable | Default | Key | Extra |
|---|---|---|---|---|---|
| id | bigint(20) unsigned | NO |  | PRI | auto_increment |
| verification_case_id | bigint(20) unsigned | NO |  | MUL |  |
| source_id | bigint(20) unsigned | YES | NULL | MUL |  |
| document_id | bigint(20) unsigned | YES | NULL | MUL |  |
| field_path | varchar(255) | YES | NULL |  |  |
| source_url | varchar(2048) | YES | NULL |  |  |
| source_excerpt | text | YES | NULL |  |  |
| is_official | tinyint(1) | NO | 0 |  |  |
| created_at | timestamp | YES | NULL |  |  |
| updated_at | timestamp | YES | NULL |  |  |

