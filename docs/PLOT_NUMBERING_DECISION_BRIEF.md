# Plot Numbering Decision Brief

Background: `plots` carried two numbering series side by side — padded
(`A-001`, `B-012`, …) and unpadded (`A-1`, `B-2`, …) — so the plot grid
showed near-duplicate-looking numbers. Only the unpadded series carried
real sold/booked/available states; the padded series was mostly `hold`.

## What was done (2026-12-18/19)

1. **Backup first**: all 281 padded-series plot rows were backed up to
   `storage/app/backup_plots_padded_series_20261218.json`.
2. **Deletion of unreferenced padded rows**: 281 padded rows were
   deleted (only unreferenced ones; rows still referenced by
   `plot_bookings` / other FKs were kept).
3. **FK safety check (this record)**: queried
   `information_schema.KEY_COLUMN_USAGE` for tables referencing
   `plots`, then counted deleted plot ids in each referencing column.
   Result: 10 FK tables reference `plots`; 0 rows reference any of the
   281 deleted ids → **SAFE: no references remain**. The backup file
   is kept in place (and committed at
   `storage/app/backup_plots_padded_series_20261218.json`) in case a
   restore is ever needed.
4. **Current state**: `plots` now has 677 rows. Suryaday available
   count is unchanged (246).

## Verification
- Standalone probe (`testing/workflow_probe.php`): 15 PASS / 0 FAIL
  (the master-suite run that showed 14/1 was the known parallel-load
  session-tear flake; the standalone run is green).
- Plot grid block headers already show near-duplicate group counts
  (normalized digit comparison) as a UI hint for any remaining
  near-duplicate numbering.

## Open decision (owner pending)
Options for the final numbering policy:
1. **Keep both series** (current state after cleanup) + add a series
   marker column so the UI can tell `A-001` from `A-1`.
2. **Merge** the padded and unpadded series into one scheme.
3. **Leave** as is (UI already flags near-duplicates).

The cleanup removed only the unreferenced padded rows; referenced
padded rows were kept, so a merge (option 2) would still need those
rows reconciled.
