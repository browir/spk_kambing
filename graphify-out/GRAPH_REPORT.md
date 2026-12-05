# Graph Report - spk_kambing  (2026-12-05)

## Corpus Check
- Corpus is ~18,499 words - fits in a single context window. You may not need a graph.

## Summary
- 88 nodes · 53 edges · 40 communities (3 shown, 37 thin omitted)
- Extraction: 100% EXTRACTED · 0% INFERRED · 0% AMBIGUOUS
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Admin Dashboard Chart
- User Dashboard Chart
- Admin Data Kambing UI
- Rekomendasi Mapping
- Auth Session Role
- User Data Kambing UI
- Kriteria Page UI

## God Nodes (most connected - your core abstractions)
1. `is_logged_in()` - 3 edges
2. `formatRupiahDisplay()` - 2 edges
3. `renderValueDisplay()` - 2 edges
4. `getColValue()` - 2 edges
5. `{closure#1}()` - 2 edges
6. `require_login()` - 2 edges
7. `require_role()` - 2 edges
8. `formatRupiahDisplay()` - 2 edges
9. `renderValueDisplay()` - 2 edges
10. `ctx` - 1 edges

## Surprising Connections (you probably didn't know these)
- None detected - all connections are within the same source files.

## Import Cycles
- None detected.

## Communities (40 total, 37 thin omitted)

### Community 0 - "Admin Dashboard Chart"
Cohesion: 0.33
Nodes (3): chartBorderColors, chartColors, ctx

### Community 1 - "User Dashboard Chart"
Cohesion: 0.33
Nodes (3): chartBorderColors, chartColors, ctx

### Community 5 - "Auth Session Role"
Cohesion: 0.60
Nodes (3): is_logged_in(), require_login(), require_role()

## Knowledge Gaps
- **37 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Not enough signal to generate questions. This usually means the corpus has no AMBIGUOUS edges, no bridge nodes, no INFERRED relationships, and all communities are tightly cohesive. Add more files or run with --mode deep to extract richer edges._