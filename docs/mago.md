# FalconMedia_SupplierInventory

Imports supplier stock into products (based on FireGento FastSimpleImport2) and calculates the delivery time per product.

**Settings:** Stores > Configuration > Falcon Media > Supplier Inventory
- Cron: `fm_supplier_inventory/cron/last_run_at`, `fm_supplier_inventory/cron/frequency_minutes`
- Delivery Time: `falconmedia_supplierinventory/delivery_time/fallback_shipping_days`

Also: Stores > Configuration > Services > FastSimpleImport 2 (`fastsimpleimport/default/*`, `fastsimpleimport/database/*`). Admin: menu under Catalog with Suppliers, Import Runs, Import Reports. CLI: `falconmedia:supplierstock:import`, `falconmedia:supplier:cost-crawl`, `falconmedia:supplier:remap-legacy-values`.
