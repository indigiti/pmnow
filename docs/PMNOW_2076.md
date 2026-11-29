# PMNow 2076 — three-stage implementation baseline

## Stage 1 (M19–M25)
- Fixed source registry for PMRDA tenders, Pune Metro project updates and OGD India.
- Bounded Python HTTPS HTML link discovery; admin-only, candidates stored privately, no auto-publish.
- Editor-reviewed project records, 30-day review staleness, source links, optional coordinates, GeoJSON and project RSS.
- Reliability: existing certified releases plus archive export/verification tooling; actual full encrypted backups, offsite replication and disaster-recovery rehearsal remain operator duties.

## Stage 2 (M26–M31)
- Project/story evidence retrieval, human-reviewed translations and private citizen submission queue.
- For You and unpersonalized Latest editions. Existing opt-in affinity and reset retained.
- Private project/story revision ledger and portable public-metadata archive export.
- This is not a general entity graph, trained AI model or generated RAG answer engine. No public exposure of unpublished tips or superseded story bodies.

## Stage 3 (M32–M35)
- Admin-reviewed business/event listings, explicit sponsored labels and automatic past-event exclusion.
- Membership interest registration/withdrawal (no payments or recurring subscriptions).
- Explicit-license-only civic data export; per-record source/attribution.
- Public principles and correction submission channel.
- Governance policy draft must be adopted by actual editorial/ownership leadership; legal review required.

## Operating gates
- Source owners' permission, API/robots/terms, freshness and quotas must be verified before scheduled acquisition. Public HTML discovery is not authoritative data extraction.
- External Web Push, email and messaging delivery still need transport implementations and credentials, monitoring and unsubscribe verification.
- M13–M15 legacy PR remains conflicted; reconcile its features and tests separately. M18 PostgreSQL is deferred, not replaced by these features.
- Project evidence and listing entries must be supplied and reviewed by actual newsroom staff. Do not use fabricated production entries.
- Do not treat all milestones as production complete until end-to-end acceptance criteria pass.

## Recovery and preservation
1. Pause PHP writes, scheduler and workers or take a consistent filesystem snapshot.
2. Back up private storage/data, indexes, events, imports, media masters, config and secrets using authenticated encryption and separate keys, offsite storage and access controls. Never put raw backups in public_html or release artifacts.
3. Run `python tools/city-archive.py export /private/storage/data /private/archive/new-snapshot` for a separate metadata preservation export. Run `python tools/city-archive.py verify /private/archive/new-snapshot`. It is not a full backup or a restore command.
4. Test restore into isolated private staging and verify counts, authentication, public/private split, canonical URLs and sample safety. Rebuild indexes as required. Record restore duration and data age. No production overwrite without a verified recovery point and operator approval.
5. Establish deletion/retention policy for user data, tips and logs separately from journalism preservation.

Utility updates with explicit expired end times are excluded from active feeds. Future-start updates do not notify immediately. Projects can be withdrawn from public view; private audit history is retained. Review-overdue information is returned in the utility API, not an assertion of live validity.
