# Phase 12 · Examination and resource management

The Examination Management workspace manages recruitment stages and versioned schedules, call letters, syllabi, question papers, answer keys, results, merit lists, cut-offs and study materials. A resource can attach to a recruitment and one of its stages, or stand independently under a master examination type. An exam year is required. The archive filters by year and resource type.

Each revision stores a title, source evidence URL, optional attachment URL, date when applicable, and the editor's reason. Attachments are external HTTPS references. Laravel does not fetch or upload files. The existing recruitment view, update, verify, publish and archive capabilities govern resource access.

Publishing selects a specific revision. A newer draft leaves the previous public revision available. Archiving keeps the published revision accessible. Resources attached to a recruitment are public only while that recruitment is public and verified. Review and revision history are available in Admin.

The isolated test verifies an independent historical paper, attachment revision history, stale-write rejection, cross-recruitment stage rejection, and access after archival. The local MySQL migration adds resource and revision tables. Existing specialized exam records have no automatic import into this archive.
