# Complete ERP — Buying House & Direct Export Company

**Scope:** Garments, Textiles, Accessories and other export goods.  
**Version:** 1.0 | **Date:** 14 December 2026

## Objective
Integrated ERP for buying-house operations, direct export, merchandising, sourcing, production coordination, logistics, commercial, banking, accounting, HR, payroll and management reporting.

## A. Modules and Submodules

### 01. Organization & ERP Administration
- Company/Branch/Business Unit, Department, Cost Center, Financial Year, Currency, Units, Master Data, Workflow Settings.

### 02. User Access & Segregation of Duties
- RBAC, Department Permissions, Maker-Checker-Approver, Approval Limits, Conflict Rules, MFA, Audit Logs.

### 03. Buyer, Supplier & CRM
- Buyer/Brand Profiles, Supplier/Factory Onboarding, Contacts, Leads, Opportunities, Communication, Compliance Records.

### 04. Product, Style & Specification
- Category, Style/SKU, Size-Color Matrix, BOM, Tech Pack, Quality Standard, Catalog.

### 05. Merchandising & Buyer Orders
- Inquiry/RFQ, Costing, Quotation, Negotiation, Buyer PO, Contract, Amendments, Delivery Calendar, Margin.

### 06. Buying House & Sourcing
- Factory Sourcing/Evaluation, Vendor Quotations, Comparison, Nomination, Factory PO, Commission, Service Fees.

### 07. Direct Export Sales
- Export Sales Order, Contract, Proforma Invoice, Allocation, Export Pricing, Shipment Planning, Realization.

### 08. Sample Development
- Proto/Fit/Size Set/PP Samples, Lab Dip, Trims Approval, Buyer Comments, Revision, Dispatch.

### 09. Procurement & Vendor Management
- Purchase Requisition, RFQ, Bid Comparison, PO, Local/Import Purchase, GRN, Vendor Invoice, Return.

### 10. Production Planning & Coordination
- Capacity Planning, Time & Action, Material Readiness, WIP, Subcontracting, Factory Follow-up, Delay Alert.

### 11. Inventory & Warehouse
- Raw Materials, Finished Goods, Bin/Lot/Batch, Stock Receive/Issue/Transfer, Reservation, Stocktake, Valuation.

### 12. Quality Assurance & Inspection
- Incoming/Inline/Final QC, AQL, Defects, CAPA, Lab Tests, Third Party Inspection, NCR.

### 13. Export Documentation & Commercial
- Commercial Invoice, Packing List, HS Code, COO, EXP Workflow, Shipping Instruction, Document Checklist.

### 14. LC, Banking & Trade Finance
- Export LC/Contract, Amendments, Back-to-Back LC where applicable, Negotiation, Discrepancies, Realization, Bank Charges.

### 15. Logistics & Shipment
- Freight Booking, Forwarders, Container/Seal, ETD/ETA, Partial Shipment, BL/AWB, Incoterms, Freight Cost.

### 16. Customs & Regulatory Compliance
- Customs Clearance, Export Permits, Bonded Warehouse where applicable, VAT/Tax, Restricted Party Screening.

### 17. Finance, Accounting & Treasury
- COA, GL, AR/AP, Cash/Bank, Receipt/Payment, Reconciliation, Multi-Currency, FX Gain/Loss, Budget.

### 18. Export Costing & Commission
- Pre/Post Costing, Freight/Insurance/Bank Charges, Order Profitability, Buying House Commission, Variance.

### 19. HR, Attendance & Payroll
- Employee, Recruitment, Attendance, Leave, Payroll, Overtime, Advance, Loans, Expense Claim, Settlement.

### 20. Fixed Assets & Administration
- Assets, Depreciation, Maintenance, Office Purchase, Travel, Vehicle, Facilities, Utilities.

### 21. Workflow, Tasks & Communication
- Task Queue, Approval Workflow, SLA Alerts, Notes, Email/SMS Integration, Escalation.

### 22. Document Management
- Repository, Order/Shipment Folders, Versioning, Access Control, Signature Integration, Archive.

### 23. Buyer/Supplier/Management Portals
- Buyer Order Tracking, Shipment Visibility, Supplier PO Updates, Document Upload, Self-Service.

### 24. BI, MIS & Executive Reporting
- Sales/Export Dashboard, Delays, Supplier KPIs, AR Aging, Cash Flow, Margins, Drilldown.

### 25. Integration, Security & IT Operations
- Bank/Shipping APIs, SMS/Email, Backup, Monitoring, Security Logs, Import/Export, DR.

## B. Department-wise Segregation of Duties

| Department | Prepares / Operates | Approves |
|---|---|---|
| Merchandising / Sales | Inquiry, Quotation, Buyer Order | Sales/Commercial Head |
| Sourcing / Procurement | RFQ, Factory/Vendor PO | Procurement Manager |
| Production / QA | Production Updates, Inspection | Production/QA Manager |
| Commercial / Export | Shipment, Export Documents | Commercial Manager |
| Finance / Treasury | Bills, Collections, Banking | Finance Manager/CFO |
| HR / Admin | Employee and Office Administration | HR/Admin Head |
| Executive Management | KPIs, Exceptional Approvals | CEO/MD |
| IT / System Admin | User/Permission Maintenance | Authorized System Owner |

**Control:** No user should both create and approve the same sensitive transaction; log every approval and change.

## C. Core Workflows

### Buying House
1. Buyer Inquiry and Quotation
2. Factory Sourcing and Evaluation
3. Buyer PO and Factory PO
4. Sampling and Buyer Approval
5. Production Follow-up and Quality Inspection
6. Shipment Coordination
7. Commission Invoicing and Collection

### Direct Export
1. Buyer Inquiry and Costing
2. Sales Contract / Buyer PO
3. Procurement or Production
4. Quality Inspection
5. Export Documentation and Customs
6. Logistics and Shipment
7. Bank Document Handling
8. Export Proceeds Collection and Accounting Closure

## D. Implementation Roadmap

1. **Phase 1 — Foundation:** Company, Roles, CRM, Product, Merchandising, Sourcing, Sales Orders, Basic Dashboard.
2. **Phase 2 — Operations:** Procurement, Sampling, Production, Inventory, QA, Commercial, Logistics.
3. **Phase 3 — Finance and Back Office:** LC, Banking, Accounting, Costing, HR, Payroll, Assets, Portals.
4. **Phase 4 — Optimization:** Integrations, Workflow Automation, BI, Predictive Alerts, Compliance Extensions.

## E. Architecture and Controls

- Multi-company, branch, warehouse, buyer and currency support.
- Role-based access and configurable approval matrix.
- Buyer Order → Production/Procurement → Shipment → Collection → Profitability traceability.
- Document versioning, audit trails, backup, disaster recovery and monitoring.
- Bangladesh export/customs/tax and destination-country requirements must be validated during detailed SRS.

**Next step:** Detailed SRS should define screens, data fields, database entities, business rules, approval flows, reports, API integrations and acceptance criteria for each module.