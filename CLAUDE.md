# GrowMind Production Studio

Build ICON Studio’s Arabic-first, RTL workspace for developing the GrowMind City classroom screenplay and preparing production. Preserve English screenplay dialogue and support Arabic and English writing inputs and outputs.

1. Read docs/Build_Spec.md and docs/Source_Decisions.md. Run python3 tools/prepare_baseline.py from this root.
2. Work from app/growmind. Preserve existing Hostinger PHP + SQLite deployments, mission IDs, saved revisions, and JSON imports. Keep the route /growmind/ on iconstudio.tech. Read docs/Existing_Hostinger_Setup.md for the previous package’s setup.
3. Use data/scenes.json, data/missions.json, and data/cast.json as the source of truth for seeds and provenance. Keep the client PDF intact. Generated writing stays editable and its source references remain visible.
4. Build from notes or script to scene beats, editable shots, character references, prompts and production breakdown. A scene can be saved, revised, reviewed, and approved by a human. Use docs/Build_Spec.md for acceptance criteria.
5. Treat the visual references as working references where approval is undocumented. Surface conflicts and unknowns from docs/Source_Decisions.md. Resolve factual gaps with a status field. Keep learner choices and evidence explicit.
6. Keep permissions and credentials server-side. Use local rules and mock providers for development. External generation is configurable and requires an explicit action by an authorized studio user. Publishing and live deployment require the owner’s direction.
7. Deliver a runnable app, migration instructions, test outcomes and a Hostinger package. State any dependencies or checks still open.
