# Indexing strategy

Composite indexes target year and organization archives, publication and deadline lists, crawl retry queues, source fingerprints, notification delivery, and trending retrieval. Verify with EXPLAIN on realistic volumes; small fixtures cannot predict production performance.

| Table | Index | Unique | Columns |
|---|---|---|---|
| administrative_actions | administrative_actions_actor_id_foreign | No | actor_id |
| administrative_actions | PRIMARY | Yes | id |
| analytics_events | analytics_events_recruitment_id_occurred_at_index | No | recruitment_id, occurred_at |
| analytics_events | PRIMARY | Yes | id |
| answer_keys | answer_keys_document_id_foreign | No | document_id |
| answer_keys | answer_keys_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| answer_keys | PRIMARY | Yes | id |
| audit_logs | audit_logs_actor_id_foreign | No | actor_id |
| audit_logs | audit_logs_entity_type_entity_id_index | No | entity_type, entity_id |
| audit_logs | PRIMARY | Yes | id |
| blogs | blogs_author_id_foreign | No | author_id |
| blogs | blogs_blog_category_id_foreign | No | blog_category_id |
| blogs | blogs_featured_media_asset_id_foreign | No | featured_media_asset_id |
| blogs | blogs_publication_status_published_at_index | No | publication_status, published_at |
| blogs | blogs_slug_unique | Yes | slug |
| blogs | PRIMARY | Yes | id |
| blog_categories | blog_categories_slug_unique | Yes | slug |
| blog_categories | PRIMARY | Yes | id |
| blog_related_recruitments | blog_related_recruitments_recruitment_id_foreign | No | recruitment_id |
| blog_related_recruitments | PRIMARY | Yes | blog_id, recruitment_id |
| blog_revisions | blog_revisions_blog_id_foreign | No | blog_id |
| blog_revisions | blog_revisions_editor_id_foreign | No | editor_id |
| blog_revisions | PRIMARY | Yes | id |
| blog_tags | blog_tags_slug_unique | Yes | slug |
| blog_tags | PRIMARY | Yes | id |
| blog_tag_relations | blog_tag_relations_blog_tag_id_foreign | No | blog_tag_id |
| blog_tag_relations | PRIMARY | Yes | blog_id, blog_tag_id |
| cache | PRIMARY | Yes | key |
| cache_locks | PRIMARY | Yes | key |
| call_letters | call_letters_document_id_foreign | No | document_id |
| call_letters | call_letters_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| call_letters | PRIMARY | Yes | id |
| crawl_errors | crawl_errors_crawl_task_id_foreign | No | crawl_task_id |
| crawl_errors | PRIMARY | Yes | id |
| crawl_runs | crawl_runs_source_id_started_at_index | No | source_id, started_at |
| crawl_runs | PRIMARY | Yes | id |
| crawl_tasks | crawl_tasks_crawl_run_id_foreign | No | crawl_run_id |
| crawl_tasks | crawl_tasks_source_endpoint_id_foreign | No | source_endpoint_id |
| crawl_tasks | crawl_tasks_status_next_retry_at_index | No | status, next_retry_at |
| crawl_tasks | PRIMARY | Yes | id |
| departments | departments_parent_id_foreign | No | parent_id |
| departments | departments_slug_unique | Yes | slug |
| departments | PRIMARY | Yes | id |
| discovered_items | discovered_items_crawl_run_id_foreign | No | crawl_run_id |
| discovered_items | discovered_items_source_id_content_fingerprint_index | No | source_id, content_fingerprint |
| discovered_items | discovered_items_source_id_external_identifier_index | No | source_id, external_identifier |
| discovered_items | discovered_items_source_id_url_hash_unique | Yes | source_id, url_hash |
| discovered_items | PRIMARY | Yes | id |
| districts | districts_slug_unique | Yes | slug |
| districts | districts_state_id_foreign | No | state_id |
| districts | PRIMARY | Yes | id |
| documents | PRIMARY | Yes | id |
| document_source_links | document_source_links_document_id_foreign | No | document_id |
| document_source_links | document_source_links_source_id_url_hash_unique | Yes | source_id, url_hash |
| document_source_links | PRIMARY | Yes | id |
| document_versions | document_versions_document_id_version_number_unique | Yes | document_id, version_number |
| document_versions | document_versions_sha256_unique | Yes | sha256 |
| document_versions | PRIMARY | Yes | id |
| eligibility_rules | eligibility_rules_document_id_foreign | No | document_id |
| eligibility_rules | eligibility_rules_eligibility_rule_group_id_foreign | No | eligibility_rule_group_id |
| eligibility_rules | PRIMARY | Yes | id |
| eligibility_rule_groups | eligibility_rule_groups_parent_group_id_foreign | No | parent_group_id |
| eligibility_rule_groups | eligibility_rule_groups_recruitment_post_id_foreign | No | recruitment_post_id |
| eligibility_rule_groups | PRIMARY | Yes | id |
| employment_types | employment_types_slug_unique | Yes | slug |
| employment_types | PRIMARY | Yes | id |
| examination_types | examination_types_slug_unique | Yes | slug |
| examination_types | PRIMARY | Yes | id |
| exam_patterns | exam_patterns_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| exam_patterns | PRIMARY | Yes | id |
| exam_schedules | exam_schedules_document_id_foreign | No | document_id |
| exam_schedules | exam_schedules_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| exam_schedules | PRIMARY | Yes | id |
| exam_subjects | exam_subjects_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| exam_subjects | PRIMARY | Yes | id |
| extracted_records | extracted_records_extraction_attempt_id_foreign | No | extraction_attempt_id |
| extracted_records | PRIMARY | Yes | id |
| extraction_attempts | extraction_attempts_extraction_job_id_foreign | No | extraction_job_id |
| extraction_attempts | PRIMARY | Yes | id |
| extraction_jobs | extraction_jobs_discovered_item_id_foreign | No | discovered_item_id |
| extraction_jobs | extraction_jobs_document_id_foreign | No | document_id |
| extraction_jobs | extraction_jobs_status_next_retry_at_index | No | status, next_retry_at |
| extraction_jobs | PRIMARY | Yes | id |
| extraction_validation_errors | extraction_validation_errors_extracted_record_id_foreign | No | extracted_record_id |
| extraction_validation_errors | PRIMARY | Yes | id |
| failed_jobs | failed_jobs_uuid_unique | Yes | uuid |
| failed_jobs | PRIMARY | Yes | id |
| feature_flags | feature_flags_key_unique | Yes | key |
| feature_flags | PRIMARY | Yes | id |
| historical_backfill_checkpoints | backfill_checkpoint_run_fk | No | historical_backfill_run_id |
| historical_backfill_checkpoints | PRIMARY | Yes | id |
| historical_backfill_runs | historical_backfill_runs_source_id_foreign | No | source_id |
| historical_backfill_runs | PRIMARY | Yes | id |
| ingestion_events | ingestion_events_extracted_record_id_foreign | No | extracted_record_id |
| ingestion_events | ingestion_events_idempotency_key_unique | Yes | idempotency_key |
| ingestion_events | ingestion_events_recruitment_id_foreign | No | recruitment_id |
| ingestion_events | PRIMARY | Yes | id |
| jobs | jobs_queue_index | No | queue |
| jobs | PRIMARY | Yes | id |
| job_batches | PRIMARY | Yes | id |
| job_categories | job_categories_parent_id_foreign | No | parent_id |
| job_categories | job_categories_slug_unique | Yes | slug |
| job_categories | PRIMARY | Yes | id |
| media_assets | media_assets_uploaded_by_foreign | No | uploaded_by |
| media_assets | PRIMARY | Yes | id |
| merit_lists | merit_lists_document_id_foreign | No | document_id |
| merit_lists | merit_lists_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| merit_lists | PRIMARY | Yes | id |
| migrations | PRIMARY | Yes | id |
| notifications | notifications_event_key_unique | Yes | event_key |
| notifications | notifications_recruitment_id_foreign | No | recruitment_id |
| notifications | notifications_recruitment_update_id_foreign | No | recruitment_update_id |
| notifications | notifications_user_id_read_at_index | No | user_id, read_at |
| notifications | PRIMARY | Yes | id |
| notification_deliveries | notification_deliveries_idempotency_key_unique | Yes | idempotency_key |
| notification_deliveries | notification_deliveries_notification_id_channel_unique | Yes | notification_id, channel |
| notification_deliveries | notification_deliveries_status_scheduled_at_index | No | status, scheduled_at |
| notification_deliveries | PRIMARY | Yes | id |
| notification_preferences | notification_preferences_user_id_notification_type_unique | Yes | user_id, notification_type |
| notification_preferences | PRIMARY | Yes | id |
| notification_templates | notification_template_unique | Yes | notification_type, channel, language |
| notification_templates | PRIMARY | Yes | id |
| organizations | organizations_department_id_foreign | No | department_id |
| organizations | organizations_slug_unique | Yes | slug |
| organizations | PRIMARY | Yes | id |
| outbox_events | outbox_events_idempotency_key_unique | Yes | idempotency_key |
| outbox_events | outbox_events_published_at_available_at_index | No | published_at, available_at |
| outbox_events | PRIMARY | Yes | id |
| password_reset_tokens | PRIMARY | Yes | email |
| permissions | permissions_name_unique | Yes | name |
| permissions | permissions_slug_unique | Yes | slug |
| permissions | PRIMARY | Yes | id |
| permission_role | permission_role_role_id_foreign | No | role_id |
| permission_role | PRIMARY | Yes | permission_id, role_id |
| platform_settings | platform_settings_key_unique | Yes | key |
| platform_settings | PRIMARY | Yes | id |
| publishing_jobs | PRIMARY | Yes | id |
| publishing_jobs | publishing_jobs_recruitment_id_foreign | No | recruitment_id |
| publishing_jobs | publishing_jobs_status_next_retry_at_index | No | status, next_retry_at |
| qualifications | PRIMARY | Yes | id |
| qualifications | qualifications_slug_unique | Yes | slug |
| qualification_aliases | PRIMARY | Yes | id |
| qualification_aliases | qualification_aliases_normalized_alias_unique | Yes | normalized_alias |
| qualification_aliases | qualification_aliases_qualification_id_foreign | No | qualification_id |
| qualification_specializations | PRIMARY | Yes | id |
| qualification_specializations | qualification_specializations_qualification_id_foreign | No | qualification_id |
| qualification_specializations | qualification_specializations_slug_unique | Yes | slug |
| question_papers | PRIMARY | Yes | id |
| question_papers | question_papers_document_id_foreign | No | document_id |
| question_papers | question_papers_examination_type_id_foreign | No | examination_type_id |
| question_papers | question_papers_organization_id_exam_year_index | No | organization_id, exam_year |
| question_papers | question_papers_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| recruitments | PRIMARY | Yes | id |
| recruitments | recruitments_department_id_foreign | No | department_id |
| recruitments | recruitments_employment_type_id_foreign | No | employment_type_id |
| recruitments | recruitments_job_category_id_foreign | No | job_category_id |
| recruitments | recruitments_lifecycle_status_application_deadline_index | No | lifecycle_status, application_deadline |
| recruitments | recruitments_publication_status_first_published_at_index | No | publication_status, first_published_at |
| recruitments | recruitments_public_id_unique | Yes | public_id |
| recruitments | recruitments_recruitment_year_organization_id_index | No | recruitment_year, organization_id |
| recruitments | recruitments_recruitment_year_publication_status_index | No | recruitment_year, publication_status |
| recruitments | recruitments_slug_unique | Yes | slug |
| recruitments | recruitment_advert_lookup | No | organization_id, normalized_advertisement_number, recruitment_year |
| recruitment_age_relaxations | post_age_relax_unique | Yes | recruitment_post_id, reservation_category_id |
| recruitment_age_relaxations | PRIMARY | Yes | id |
| recruitment_age_relaxations | recruitment_age_relaxations_reservation_category_id_foreign | No | reservation_category_id |
| recruitment_application_fees | PRIMARY | Yes | id |
| recruitment_application_fees | recruitment_application_fees_recruitment_id_foreign | No | recruitment_id |
| recruitment_application_fees | recruitment_application_fees_reservation_category_id_foreign | No | reservation_category_id |
| recruitment_cutoffs | PRIMARY | Yes | id |
| recruitment_cutoffs | recruitment_cutoffs_document_id_foreign | No | document_id |
| recruitment_cutoffs | recruitment_cutoffs_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| recruitment_cutoffs | recruitment_cutoffs_recruitment_post_id_foreign | No | recruitment_post_id |
| recruitment_cutoffs | recruitment_cutoffs_reservation_category_id_foreign | No | reservation_category_id |
| recruitment_daily_metrics | PRIMARY | Yes | id |
| recruitment_daily_metrics | recruitment_daily_metrics_recruitment_id_metric_date_unique | Yes | recruitment_id, metric_date |
| recruitment_date_revisions | PRIMARY | Yes | id |
| recruitment_date_revisions | recruitment_date_revisions_document_id_foreign | No | document_id |
| recruitment_date_revisions | recruitment_date_revisions_recruitment_important_date_id_foreign | No | recruitment_important_date_id |
| recruitment_documents | PRIMARY | Yes | recruitment_id, document_id |
| recruitment_documents | recruitment_documents_document_id_foreign | No | document_id |
| recruitment_duplicate_candidates | duplicate_candidate_fk | No | candidate_recruitment_id |
| recruitment_duplicate_candidates | PRIMARY | Yes | id |
| recruitment_duplicate_candidates | recruitment_duplicate_pair_unique | Yes | recruitment_id, candidate_recruitment_id |
| recruitment_exam_stages | PRIMARY | Yes | id |
| recruitment_exam_stages | recruitment_exam_stages_examination_type_id_foreign | No | examination_type_id |
| recruitment_exam_stages | recruitment_exam_stages_recruitment_id_sequence_index | No | recruitment_id, sequence |
| recruitment_experience_requirements | PRIMARY | Yes | id |
| recruitment_experience_requirements | recruitment_experience_requirements_recruitment_post_id_foreign | No | recruitment_post_id |
| recruitment_identifiers | PRIMARY | Yes | id |
| recruitment_identifiers | recruitment_identifiers_identifier_type_normalized_value_index | No | identifier_type, normalized_value |
| recruitment_identifiers | recruitment_identifiers_recruitment_id_foreign | No | recruitment_id |
| recruitment_identifiers | recruitment_identifier_scope_unique | Yes | organization_id, recruitment_year, identifier_type, normalized_value |
| recruitment_important_dates | PRIMARY | Yes | id |
| recruitment_important_dates | recruitment_important_dates_document_id_foreign | No | document_id |
| recruitment_important_dates | recruitment_important_dates_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| recruitment_important_dates | recruitment_important_dates_recruitment_id_event_type_index | No | recruitment_id, event_type |
| recruitment_posts | PRIMARY | Yes | id |
| recruitment_posts | recruitment_posts_employment_type_id_foreign | No | employment_type_id |
| recruitment_posts | recruitment_posts_job_category_id_foreign | No | job_category_id |
| recruitment_posts | recruitment_posts_recruitment_id_post_code_index | No | recruitment_id, post_code |
| recruitment_post_locations | PRIMARY | Yes | id |
| recruitment_post_locations | recruitment_post_locations_district_id_foreign | No | district_id |
| recruitment_post_locations | recruitment_post_locations_recruitment_post_id_foreign | No | recruitment_post_id |
| recruitment_post_locations | recruitment_post_locations_state_id_foreign | No | state_id |
| recruitment_post_qualifications | post_eligibility_group_fk | No | eligibility_rule_group_id |
| recruitment_post_qualifications | post_qualification_lookup | No | qualification_id, recruitment_post_id |
| recruitment_post_qualifications | post_qualification_specialization_fk | No | qualification_specialization_id |
| recruitment_post_qualifications | PRIMARY | Yes | id |
| recruitment_post_qualifications | recruitment_post_qualifications_recruitment_post_id_foreign | No | recruitment_post_id |
| recruitment_post_vacancies | post_category_vacancy_unique | Yes | recruitment_post_id, reservation_category_id |
| recruitment_post_vacancies | PRIMARY | Yes | id |
| recruitment_post_vacancies | recruitment_post_vacancies_reservation_category_id_foreign | No | reservation_category_id |
| recruitment_results | exam_result_revision_unique | Yes | recruitment_exam_stage_id, revision_number |
| recruitment_results | PRIMARY | Yes | id |
| recruitment_results | recruitment_results_document_id_foreign | No | document_id |
| recruitment_revisions | PRIMARY | Yes | id |
| recruitment_revisions | recruitment_revisions_document_id_foreign | No | document_id |
| recruitment_revisions | recruitment_revisions_recruitment_id_foreign | No | recruitment_id |
| recruitment_revisions | recruitment_revisions_recruitment_update_id_foreign | No | recruitment_update_id |
| recruitment_slug_redirects | PRIMARY | Yes | id |
| recruitment_slug_redirects | recruitment_slug_redirects_old_slug_unique | Yes | old_slug |
| recruitment_slug_redirects | recruitment_slug_redirects_recruitment_id_foreign | No | recruitment_id |
| recruitment_source_links | PRIMARY | Yes | id |
| recruitment_source_links | recruitment_source_links_recruitment_id_foreign | No | recruitment_id |
| recruitment_source_links | recruitment_source_links_source_id_external_identifier_unique | Yes | source_id, external_identifier |
| recruitment_source_links | recruitment_source_links_source_id_source_url_hash_unique | Yes | source_id, source_url_hash |
| recruitment_status_history | PRIMARY | Yes | id |
| recruitment_status_history | recruitment_status_history_recruitment_id_foreign | No | recruitment_id |
| recruitment_status_history | recruitment_status_history_recruitment_update_id_foreign | No | recruitment_update_id |
| recruitment_timeline_events | PRIMARY | Yes | id |
| recruitment_timeline_events | recruitment_timeline_events_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| recruitment_timeline_events | recruitment_timeline_events_recruitment_id_event_date_index | No | recruitment_id, event_date |
| recruitment_timeline_events | recruitment_timeline_events_recruitment_update_id_foreign | No | recruitment_update_id |
| recruitment_trending_scores | PRIMARY | Yes | id |
| recruitment_trending_scores | recruitment_trending_scores_recruitment_id_foreign | No | recruitment_id |
| recruitment_trending_scores | recruitment_trending_scores_score_calculated_at_index | No | score, calculated_at |
| recruitment_updates | PRIMARY | Yes | id |
| recruitment_updates | recruitment_updates_document_id_foreign | No | document_id |
| recruitment_updates | recruitment_updates_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| recruitment_updates | recruitment_updates_recruitment_id_published_at_index | No | recruitment_id, published_at |
| recruitment_updates | recruitment_updates_recruitment_post_id_foreign | No | recruitment_post_id |
| recruitment_updates | recruitment_updates_update_type_published_at_index | No | update_type, published_at |
| recruitment_watchlists | PRIMARY | Yes | id |
| recruitment_watchlists | recruitment_watchlists_recruitment_id_foreign | No | recruitment_id |
| recruitment_watchlists | recruitment_watchlists_user_id_recruitment_id_unique | Yes | user_id, recruitment_id |
| reservation_categories | PRIMARY | Yes | id |
| reservation_categories | reservation_categories_slug_unique | Yes | slug |
| roles | PRIMARY | Yes | id |
| roles | roles_name_unique | Yes | name |
| roles | roles_slug_unique | Yes | slug |
| role_user | PRIMARY | Yes | role_id, user_id |
| role_user | role_user_user_id_foreign | No | user_id |
| saved_recruitments | PRIMARY | Yes | user_id, recruitment_id |
| saved_recruitments | saved_recruitments_recruitment_id_foreign | No | recruitment_id |
| scheduled_reminders | PRIMARY | Yes | id |
| scheduled_reminders | scheduled_reminders_idempotency_key_unique | Yes | idempotency_key |
| scheduled_reminders | scheduled_reminders_recruitment_id_foreign | No | recruitment_id |
| scheduled_reminders | scheduled_reminders_status_scheduled_at_index | No | status, scheduled_at |
| scheduled_reminders | scheduled_reminders_user_id_foreign | No | user_id |
| seo_metadata | PRIMARY | Yes | id |
| seo_metadata | seo_metadata_entity_type_entity_id_unique | Yes | entity_type, entity_id |
| sessions | PRIMARY | Yes | id |
| sessions | sessions_last_activity_index | No | last_activity |
| sessions | sessions_user_id_index | No | user_id |
| sources | PRIMARY | Yes | id |
| sources | sources_organization_id_foreign | No | organization_id |
| sources | sources_slug_unique | Yes | slug |
| source_crawl_configs | PRIMARY | Yes | id |
| source_crawl_configs | source_crawl_configs_source_id_unique | Yes | source_id |
| source_endpoints | PRIMARY | Yes | id |
| source_endpoints | source_endpoints_source_id_url_hash_unique | Yes | source_id, url_hash |
| source_snapshots | PRIMARY | Yes | id |
| source_snapshots | snapshot_item_fingerprint_unique | Yes | discovered_item_id, content_fingerprint |
| source_sync_states | PRIMARY | Yes | id |
| source_sync_states | source_sync_states_source_id_unique | Yes | source_id |
| states | PRIMARY | Yes | id |
| states | states_code_unique | Yes | code |
| states | states_slug_unique | Yes | slug |
| student_applications | PRIMARY | Yes | id |
| student_applications | student_applications_recruitment_id_foreign | No | recruitment_id |
| student_applications | student_applications_recruitment_post_id_foreign | No | recruitment_post_id |
| student_applications | student_applications_user_id_status_index | No | user_id, status |
| student_application_status_history | application_status_history_fk | No | student_application_id |
| student_application_status_history | PRIMARY | Yes | id |
| student_educations | PRIMARY | Yes | id |
| student_educations | student_educations_qualification_id_foreign | No | qualification_id |
| student_educations | student_educations_qualification_specialization_id_foreign | No | qualification_specialization_id |
| student_educations | student_educations_student_profile_id_foreign | No | student_profile_id |
| student_job_preferences | PRIMARY | Yes | id |
| student_job_preferences | student_job_preferences_employment_type_id_foreign | No | employment_type_id |
| student_job_preferences | student_job_preferences_job_category_id_foreign | No | job_category_id |
| student_job_preferences | student_job_pref_unique | Yes | student_profile_id, job_category_id, employment_type_id |
| student_preferred_categories | PRIMARY | Yes | student_profile_id, job_category_id |
| student_preferred_categories | student_preferred_categories_job_category_id_foreign | No | job_category_id |
| student_preferred_departments | PRIMARY | Yes | student_profile_id, department_id |
| student_preferred_departments | student_preferred_departments_department_id_foreign | No | department_id |
| student_preferred_districts | PRIMARY | Yes | student_profile_id, district_id |
| student_preferred_districts | student_preferred_districts_district_id_foreign | No | district_id |
| student_profiles | PRIMARY | Yes | id |
| student_profiles | student_profiles_district_id_foreign | No | district_id |
| student_profiles | student_profiles_reservation_category_id_foreign | No | reservation_category_id |
| student_profiles | student_profiles_state_id_foreign | No | state_id |
| student_profiles | student_profiles_user_id_unique | Yes | user_id |
| syllabi | PRIMARY | Yes | id |
| syllabi | syllabi_document_id_foreign | No | document_id |
| syllabi | syllabi_examination_type_id_foreign | No | examination_type_id |
| syllabi | syllabi_organization_id_foreign | No | organization_id |
| syllabi | syllabi_recruitment_exam_stage_id_foreign | No | recruitment_exam_stage_id |
| syllabus_topics | PRIMARY | Yes | id |
| syllabus_topics | syllabus_topics_parent_id_foreign | No | parent_id |
| syllabus_topics | syllabus_topics_syllabus_id_foreign | No | syllabus_id |
| trending_configurations | PRIMARY | Yes | id |
| trending_configurations | trending_configurations_name_unique | Yes | name |
| url_redirects | PRIMARY | Yes | id |
| url_redirects | url_redirects_old_path_unique | Yes | old_path |
| users | PRIMARY | Yes | id |
| users | users_email_unique | Yes | email |
| verification_cases | PRIMARY | Yes | id |
| verification_cases | verification_cases_extracted_record_id_foreign | No | extracted_record_id |
| verification_cases | verification_cases_recruitment_id_foreign | No | recruitment_id |
| verification_cases | verification_cases_reviewer_id_foreign | No | reviewer_id |
| verification_cases | verification_cases_status_created_at_index | No | status, created_at |
| verification_conflicts | PRIMARY | Yes | id |
| verification_conflicts | verification_conflicts_extracted_record_id_foreign | No | extracted_record_id |
| verification_conflicts | verification_conflicts_recruitment_id_foreign | No | recruitment_id |
| verification_decisions | PRIMARY | Yes | id |
| verification_decisions | verification_decisions_extracted_record_id_foreign | No | extracted_record_id |
| verification_decisions | verification_decisions_reviewer_id_foreign | No | reviewer_id |
| verification_evidence | PRIMARY | Yes | id |
| verification_evidence | verification_evidence_document_id_foreign | No | document_id |
| verification_evidence | verification_evidence_source_id_foreign | No | source_id |
| verification_evidence | verification_evidence_verification_case_id_foreign | No | verification_case_id |
