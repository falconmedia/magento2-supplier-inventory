# FalconMedia_SupplierInventory

Importeert leveranciersvoorraad naar producten (op basis van FireGento FastSimpleImport2) en berekent de levertijd per product. Weergave en opslag van de levertijd zitten in FalconMedia_DeliveryInformation.

**Instellingen:** Stores > Configuration > Falcon Media > Supplier Inventory
- Cron: `fm_supplier_inventory/cron/last_run_at`, `fm_supplier_inventory/cron/frequency_minutes`
- Delivery Time: `falconmedia_supplierinventory/delivery_time/fallback_shipping_days` (de overige levertijd-instellingen staan nu in FalconMedia_DeliveryInformation)

Ook: Stores > Configuration > Services > FastSimpleImport 2 (`fastsimpleimport/default/*`, `fastsimpleimport/database/*`). Beheer: menu onder Catalog met Suppliers, Import Runs, Import Reports. CLI: `falconmedia:supplierstock:import`, `falconmedia:supplier:cost-crawl`, `falconmedia:supplier:remap-legacy-values`.
