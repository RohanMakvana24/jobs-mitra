# Recruitment architecture

Recruitments retain their immutable public IDs and normal edits preserve canonical slugs. Scope advertisement identities by organization and recruitment year. Use the existing database records for dates, posts, updates and audit. The aggregate lock keeps child writes, public update events and outbox writes in one transaction. A source evidence URL is a manual reviewer attestation. No automatic document retrieval occurs.

See the [Phase 07 report](../phases/PHASE_07_RECRUITMENT_LIFECYCLE.md) for implemented behavior and open acceptance criteria.
