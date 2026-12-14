# Migration generators

Scripts that wrote the B2–B9 migrations from the database design
(`docs/plan/Buying_ERP_Database_Design.md`).

- `dbdata.py` — the 156 new tables (columns, batches, modules).
- `gen_new.py <out_dir>` — writes the create-table migrations.
- `gen_alter.py <out_dir>` — writes the alter migrations for existing tables (B3, B5).

Hand-written migrations (not generated): B0 record cleanup, B1 column type fix,
`030011` users party types, `030012` stocks into warehouses, `050119` product_stocks,
`099999` deferred foreign keys.

Change the design first, then regenerate into a temp folder and compare before copying.
