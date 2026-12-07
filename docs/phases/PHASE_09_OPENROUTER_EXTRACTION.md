# Phase 09 · OpenRouter extraction

Status is partially verified. The public notice extraction flow passed mocked tests and a live OpenRouter run for the HTAT syllabus notice.

## Admin workflow

1. Open **Settings → OpenRouter API Keys** as a super administrator. Add up to five authorized keys, choose their priority, and test them. Admin responses expose only the label, last four characters, priority, enabled state, and status. Laravel encrypts each full key before storage.
2. Open **Automation Center → Source Registry → Discovered Items** for FreeJobAlert or Maru Gujarat. Queue a public HTML notice for extraction. A source and its feed must still be enabled and permitted.
3. Open **Automation Center → AI Extraction**. The list shows queue and retry states. Successful jobs expose an unverified proposal with its source URL and the supported recruitment facts. Missing fields remain empty. This phase leaves recruitment publication and notice matching to later workflows.

## Execution and security

- Laravel uses the fixed OpenRouter API with `openrouter/free`, strict JSON Schema, and zero-price provider limits. A credential rejection can move to the next enabled key. Free quota responses pause provider calls across the queue until the cooldown expires. Provider unavailability uses bounded retries. Credits and policy rejections surface as errors. Separate accounts may not be used to bypass OpenRouter limits.
- The shared internal bearer token authenticates Python to Laravel. The extraction worker fetches only the permitted source's public HTML with the existing DNS, host, redirect, robots and response-size checks. It submits bounded visible text and links. Roster-sensitive notices use the public listing title only. Students, private records and linked PDFs are outside the extraction input.
- Laravel deduplicates jobs by discovery snapshot, validates output against the submitted evidence, and records attempts and proposals in MySQL. A lease protects work against duplicate completions. If a gateway call is interrupted with an unknown outcome, the task is marked for review without automatically replaying it.
- To enable the worker, set `OPENROUTER_EXECUTION_ENABLED=true` and `OPENROUTER_DETAIL_SOURCES=freejobalert,maru-gujarat` in Laravel after reviewing article retrieval scope. The existing exact RSS allowlist still controls both sources. Set `EXTRACTION_ENABLED=true` for Celery Beat and run a worker. Both execution gates default to disabled.

## Verification

- An isolated Laravel and Python smoke test fetched a public FreeJobAlert recruitment and a Maru Gujarat call-letter page through the guarded transport. Two mocked gateway requests produced two unverified proposals and zero recruitments. Enqueuing the same snapshots twice produced two jobs total.
- Backend tests cover encrypted key storage, access control, credential failover, rate-limit cooldown, schema and evidence validation, and extraction lease recovery. Frontend and Python checks cover the admin workflow and worker evidence parsing.

- A live HTAT notice response initially stopped at the 600-token limit. With a 2,048-token limit and low reasoning effort, retrying the same job saved an unverified proposal using `particle-ai/particle-1:free`. The live model classified the syllabus notice as `exam_date`, so the notice type still needs reviewer input.

### Scheduled extraction intake

`OPENROUTER_AUTO_QUEUE_ENABLED=true` with `OPENROUTER_EXECUTION_ENABLED=true` schedules intake every two minutes. Each invocation considers up to 50 recent candidate snapshots from the configured sources and queues up to five eligible pages from the past seven days. Previously queued snapshots are skipped. The intake uses the same source policy as the admin queue. Celery polls extraction every minute and applies the provider's existing cooldown and retry rules. Successful proposals enter verification as unverified. This intake does not establish official evidence.

For a local restart, use `JOBSMITRA_DEV_AUTOMATION=true bash scripts/development/dev.sh` to start Laravel scheduling and Celery alongside the app. The backend and crawler environment flags control what the services process.
