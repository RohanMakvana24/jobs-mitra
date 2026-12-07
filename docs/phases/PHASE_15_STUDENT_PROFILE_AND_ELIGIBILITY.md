# Phase 15 · Student profile and eligibility

Students manage their age information, reservation category, home district, language, experience, qualification history, and job preferences under **Dashboard → Student profile**. The API derives ownership from the authenticated student session. Preferences generate a list of verified public jobs with upcoming deadlines that match at least one district, category or department. These suggestions do not imply eligibility.

Each verified public recruitment links to **Check eligibility**. The Laravel rules compare the student's profile against the structured criteria for each post. They use the official age cutoff, minimum and maximum age, explicitly configured category relaxation, completed qualifications, comparable percentage marks, and recorded minimum experience. Unknown values, equivalent credentials, unstructured conditions, and ambiguous groups remain unresolved. A positive result is labeled **Recorded criteria met**. Applicants must still read the official notice.

Admin can enter the supported criteria when adding a post before verification. The implementation uses the existing student, recruitment and qualification tables. It sends no profile data to external services.

Isolated tests cover exact minimum and maximum ages, missing cutoff, preference matching, hidden unverified jobs and cross-account education access. Complex official rule groups and broader eligibility authoring remain open. Saved jobs, watchlists and alerts belong to a later phase.
