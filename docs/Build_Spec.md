# Build specification

## Users and flow

- Writer and client can draft prose or import a script, choose a scene, change its text and cast, and review the generated breakdown.
- Studio operator can control references and defaults, track review, record approvals and enable generation within a budget.
- The scene editor shows the source and the editable draft side by side where space permits. Every suggested beat retains a link to its source text. Regenerate one beat or one output at a time while preserving other edits.
- Automatic cast matching supports the aliases in data/cast.json. Users can add or remove a character per scene or per shot. A mention in dialogue is not evidence that a character appears. Show the source match and allow correction.
- Use the six original PNGs as selectable framing and continuity references. PDFs open page by page in the workspace or through a protected browser viewer. Mark Companion as design pending. Maintain references and approvals independently of scene revisions.

## Build order

1. Verify the included baseline with PHP 8.1+ and PDO SQLite. Use an empty local database and a test password. Check that the eight scenes, mission editor, six reference images, PDFs and local prompts are accessible.
2. Separate editable draft records from canonical seed content. Keep stable shot IDs, linked scene revision, source paragraph/span, location, on-screen cast IDs, action, camera, sound, timing estimate, classroom pause, props and image/video prompt. Support reorder, edit, review and export in JSON and Markdown. Preserve migration from existing project JSON version 1, including the current `versions` strings. M02 retains its ID and appears first among story missions. Display revision conflicts and preserve draft recovery.
3. Add optional AI writing and scene analysis behind an adapter configured on the server. Validate structured output, enforce known reference IDs, distinguish invention from adapted source text and give the user a reviewable result. Implement a deterministic fallback. Treat screenplay and imported data as untrusted content. Start with one configured text provider. Keep system instructions separate and disable tool execution by returned text. Display failures and usage. Provider choice, live credentials and spending limits are installation inputs.
4. Add studio-controlled review and generation. Use named roles for studio admin, editor and reviewer. Legacy shared password stays a development or migration mode. Persist approvals with author, timestamp and revision. An edit opens a new draft. When enabling an image or video provider, require explicit per-job authorization, use the selected reference assets, track provider job IDs and retries, prevent duplicate spend, and expose output/status and actual or estimated cost. Use fixture results until a provider is configured.
5. Document production configuration, migrations, backup and restore. Keep private app data and credentials out of the public web root. Check that deployment can preserve the existing config and data. Do not include runtime secrets in any ZIP or exported project.

## Acceptance fixtures

| Fixture | Expected |
| --- | --- |
| S04 factory and blue button | Separate assembly, failed reach and classroom test. Make stop position and arm reach independent alternatives. Maintain AELOS scale 34.6 cm for the illustrated Smart reference. |
| S05 and S06 museum | Distinguish 6:49 recorded frame from 6:52 call. Classroom choice can reveal transfer log or live image first. Keep the case's answer hidden until students examine the evidence. The guard validates the result. |
| Arabic free draft “تدخل المدرّبة. ينظر يوسف وملك إلى إيلوس.” | Recognize the named cast with proper references and permit manual correction. Story art uses manual on-screen cast as authority. |
| Companion in S03 | Role is visible in breakdown with a pending design status. |
| Import of a version-1 export | Saved M02 notes, scene versions, project revision and UTF-8 text survive. |
| Two editors saving the same revision | The second editor sees a conflict, can recover the local draft, and can reload and reconcile. |
| Unauthorized PDF access and edits | Server declines access. Client reviewer cannot trigger paid jobs. |
| Provider disabled or request fails | Draft remains editable. Local prompt and export work. No output is marked complete without a result. |

Before packaging, run PHP lint and a full UI smoke test against a disposable database if the environment provides PHP and a browser. Verify reference file integrity and that all paths resolve under /growmind/.
