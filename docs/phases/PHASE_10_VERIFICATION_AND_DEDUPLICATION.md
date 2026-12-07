# Phase 10 · Data verification and duplicate detection

An administrator with `recruitments.verify` can open **Automation Center → Data Verification** from a completed extraction. **Duplicate Detection** uses the same proposals and exposes scoped identity candidates. Reviewers can hold a proposal with a reason, reject it, or confirm and link it to an existing recruitment. If the recruitment is genuinely new, create its draft using the existing recruitment form before linking evidence.

The identity check requires the confirmed organization, recruitment year and advertisement reference. It matches normalized advertisement references and existing scoped identifiers. A known discovery URL is shown as an additional match signal. Linking is blocked when the selected record disagrees with the confirmed identity, multiple records match, the discovery changed, or the source URL is already linked to a different record.

Linking requires a reviewer-attested HTTPS evidence URL on a `.gov.in` or `.nic.in` host. The server stores the URL without fetching it. Reviewer corrections, evidence, and decisions are preserved beside the original extraction. Differences between AI and confirmed advertisement numbers, deadlines, vacancies or apply URLs are recorded. Confirmed recruitment fields stay in the review record for downstream workflows.

A reviewed syllabus, exam date, call letter, answer key or result can be linked as an update on the existing recruitment. This also requires `recruitments.updates.manage`. The official notice URL and corrected kind identify a repeat update on that recruitment. A title conflict requires review before a second link. The update remains a draft, and the original recruitment retains its public ID and slug.

Verification uses fictional isolated fixtures for two independent discovery sources, one repeated notice, and a distinct recruitment. The test covers invalid identity and non-government URLs, reviewer hold, category correction, preserved identity, repeat submission, and a single unpublished update. The local MySQL deployment adds a nullable review payload to the existing decision table.
