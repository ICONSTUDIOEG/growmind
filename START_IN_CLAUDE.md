# Start in Claude Code

Extract the ZIP, open the GrowMind_Claude_Build folder in Claude Code and send this message.

> Read CLAUDE.md, then docs/Build_Spec.md and docs/Source_Decisions.md. Inspect the existing PHP app and the seed data. Use tools/prepare_baseline.py to assemble the existing app assets. Verify the baseline and implement the build milestones in order. Report test results, deployment requirements, and any open product decisions. Use the included test fixtures first and keep external generation disabled until credentials and permissions are configured.

The package contains source code, original reference files, and structured seed data. Start with the compact JSON and Markdown. Open the PDFs and PNGs by path when working on the part that needs them.

- app/growmind contains the existing PHP application.
- data contains eight scenes, the opening plus eleven mission records, the cast registry, and the asset checksums.
- references contains the original client inputs and production art.
- docs contains implementation requirements and source decisions.
- tools/prepare_baseline.py assembles the existing app's protected assets from the originals.
