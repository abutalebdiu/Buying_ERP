# Software Requirements Specification (SRS)
## Integrated ERP for Buying House & Direct Export Company

**Document ID:** ERP-SRS-001  
**Version:** 1.0 (Draft for stakeholder review)  
**Date:** 14 December 2026  
**Status:** Baseline functional specification — not yet approved  
**Industry:** Garments, Textiles, Accessories and other exportable goods  
**Business Models:** (A) Buying House / Sourcing Agent; (B) Direct Exporter

## 1. Executive Summary
Build a configurable, auditable ERP connecting buyer inquiries, merchandising, sourcing, purchasing, production coordination, inventory, quality, commercial documentation, shipment, trade finance, accounting, HR and management reporting. Both business models must coexist without mixing ownership, invoicing, commission and receivable logic.

### 1.1 Goals
- Single source of truth for buyer, order, style, supplier, shipment and financial records.
- End-to-end traceability from inquiry through shipment and settlement.
- Strong departmental segregation of duties (SoD) and approval controls.
- Multi-company, branch, warehouse and currency readiness.
- Reduce manual duplicate entry and improve deadline visibility.

### 1.2 Scope boundaries
**Included:** 25 core modules, role-based workflows, management dashboards, audit logs, configurable document templates and integrations.  
**Conditional:** Factory-floor MES, bonded warehouse, back-to-back LC, country-specific trade filings, tax automation and external bank/customs APIs depend on licensing, operations and provider access.  
**Not assumed:** Manufacturing is owned by the company; buying-house-only orders may be manufactured by external factories. A full factory MES, public marketplace and native mobile apps are not mandatory in initial release.

## 2. Actors & Permission Model
| Role | Typical access |
|---|---|
| Super Admin / IT Admin | System configuration and provisioning; no default payment or commercial approval |
| Sales / Merchandising | Buyer inquiry, quotation, order management |
| Sourcing / Procurement | Factory evaluation, RFQ, supplier PO |
| Production Coordinator | Milestones, production updates |
| QA Officer / QA Head | Inspection entry / release |
| Storekeeper / Inventory Controller | Receipts, issues / stock adjustments approval |
| Commercial / Logistics | Export documents, LC records, shipment tracking |
| Accounts / Treasury / CFO | Posting, reconciliation, bank transaction approval |
| HR / Payroll | Employee and payroll records |
| CEO / MD | Exception approvals, dashboards |
| Buyer / Supplier Portal User | Only authorized external records |

**SoD rules:** Creator cannot approve their own sensitive transaction; procurement approval and goods receipt should be separated; payment preparation and bank authorization separated; finance posting and period reopening separated; role assignment cannot grant self-approval. Emergency overrides require reason, time-limited access and audit.

## 3. Functional Requirements
**Notation:** Each FR identifier is testable; P0=must-have, P1=next release, P2=optional. CRUD operations are permission-scoped and audited for sensitive data.


### 3.1 Organization & ERP Administration (ORG)
**Primary users:** Admin, Finance Head.
**Submodules:** Company/branch/department/cost-center setup, fiscal year, currency, exchange rate and unit masters, business configuration.
- **FR-ORG-01 [P0]:** Authorized users shall create and maintain company/branch/department/cost-center setup records with validation, ownership and audit metadata.
- **FR-ORG-02 [P0]:** System shall support fiscal year, currency, exchange rate and unit masters, business configuration with status tracking and filtered search.
- **FR-ORG-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-ORG-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.2 Identity, Roles & SoD (IAM)
**Primary users:** IT Admin, Compliance.
**Submodules:** User provisioning, role/permission matrix, maker-checker-approver, approval thresholds, conflict validation, access review, MFA.
- **FR-IAM-01 [P0]:** Authorized users shall create and maintain user provisioning records with validation, ownership and audit metadata.
- **FR-IAM-02 [P0]:** System shall support role/permission matrix, maker-checker-approver, approval thresholds with status tracking and filtered search.
- **FR-IAM-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-IAM-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.3 Buyer, Supplier & CRM (CRM)
**Primary users:** Sales, Sourcing.
**Submodules:** Buyer/brand contacts, leads, opportunities, supplier onboarding, communication history, document validity.
- **FR-CRM-01 [P0]:** Authorized users shall create and maintain buyer/brand contacts records with validation, ownership and audit metadata.
- **FR-CRM-02 [P0]:** System shall support leads, opportunities, supplier onboarding with status tracking and filtered search.
- **FR-CRM-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-CRM-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.4 Product & Style Master (PDM)
**Primary users:** Merchandising, Product.
**Submodules:** Product categories, style/SKU, variants, size/color, BOM, technical specifications, HS code mapping.
- **FR-PDM-01 [P0]:** Authorized users shall create and maintain product categories records with validation, ownership and audit metadata.
- **FR-PDM-02 [P0]:** System shall support style/sku, variants, size/color with status tracking and filtered search.
- **FR-PDM-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-PDM-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.5 Merchandising & Buyer Orders (MER)
**Primary users:** Merchandising, Sales.
**Submodules:** Inquiry, costing, quotation, negotiation, buyer PO, sales contract, amendments, T&A calendar.
- **FR-MER-01 [P0]:** Authorized users shall create and maintain inquiry records with validation, ownership and audit metadata.
- **FR-MER-02 [P0]:** System shall support costing, quotation, negotiation with status tracking and filtered search.
- **FR-MER-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-MER-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.6 Buying House Sourcing (SRC)
**Primary users:** Sourcing, Procurement.
**Submodules:** Factory shortlist, evaluation, RFQ, comparative statement, nomination, factory PO, commission agreement.
- **FR-SRC-01 [P0]:** Authorized users shall create and maintain factory shortlist records with validation, ownership and audit metadata.
- **FR-SRC-02 [P0]:** System shall support evaluation, rfq, comparative statement with status tracking and filtered search.
- **FR-SRC-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-SRC-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.7 Direct Export Sales (EXP)
**Primary users:** Export Sales.
**Submodules:** Export sales order, proforma invoice, shipment allocation, export pricing, buyer receivables.
- **FR-EXP-01 [P0]:** Authorized users shall create and maintain export sales order records with validation, ownership and audit metadata.
- **FR-EXP-02 [P0]:** System shall support proforma invoice, shipment allocation, export pricing with status tracking and filtered search.
- **FR-EXP-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-EXP-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.8 Sampling & Approvals (SMP)
**Primary users:** Merchandising, QA.
**Submodules:** Sample request, sample types, lab dip, buyer feedback, revision, dispatch, approval history.
- **FR-SMP-01 [P0]:** Authorized users shall create and maintain sample request records with validation, ownership and audit metadata.
- **FR-SMP-02 [P0]:** System shall support sample types, lab dip, buyer feedback with status tracking and filtered search.
- **FR-SMP-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-SMP-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.9 Procurement (PUR)
**Primary users:** Procurement, Stores.
**Submodules:** Requisition, RFQ, bid comparison, PO, supplier confirmation, GRN, invoice matching, return.
- **FR-PUR-01 [P0]:** Authorized users shall create and maintain requisition records with validation, ownership and audit metadata.
- **FR-PUR-02 [P0]:** System shall support rfq, bid comparison, po with status tracking and filtered search.
- **FR-PUR-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-PUR-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.10 Production Coordination (PRD)
**Primary users:** Production, Merchandising.
**Submodules:** Capacity, production plan, subcontracting, material readiness, milestones, WIP, delays.
- **FR-PRD-01 [P0]:** Authorized users shall create and maintain capacity records with validation, ownership and audit metadata.
- **FR-PRD-02 [P0]:** System shall support production plan, subcontracting, material readiness with status tracking and filtered search.
- **FR-PRD-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-PRD-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.11 Inventory & Warehouse (INV)
**Primary users:** Stores, Inventory.
**Submodules:** Warehouse/bin, stock receipt/issue/transfer, lot/batch, reservation, stocktake, valuation, reorder.
- **FR-INV-01 [P0]:** Authorized users shall create and maintain warehouse/bin records with validation, ownership and audit metadata.
- **FR-INV-02 [P0]:** System shall support stock receipt/issue/transfer, lot/batch, reservation with status tracking and filtered search.
- **FR-INV-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-INV-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.12 Quality Management (QMS)
**Primary users:** QA.
**Submodules:** Incoming/inline/final QC, AQL, defects, CAPA, inspection release, testing records.
- **FR-QMS-01 [P0]:** Authorized users shall create and maintain incoming/inline/final qc records with validation, ownership and audit metadata.
- **FR-QMS-02 [P0]:** System shall support aql, defects, capa with status tracking and filtered search.
- **FR-QMS-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-QMS-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.13 Export Documentation (DOC)
**Primary users:** Commercial.
**Submodules:** Commercial invoice, packing list, shipping instruction, COO checklist, EXP reference, versioning.
- **FR-DOC-01 [P0]:** Authorized users shall create and maintain commercial invoice records with validation, ownership and audit metadata.
- **FR-DOC-02 [P0]:** System shall support packing list, shipping instruction, coo checklist with status tracking and filtered search.
- **FR-DOC-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-DOC-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.14 LC & Trade Finance (TRF)
**Primary users:** Commercial, Treasury.
**Submodules:** Export LC/contract, amendments, back-to-back LC, discrepancies, document negotiation, proceeds realization.
- **FR-TRF-01 [P0]:** Authorized users shall create and maintain export lc/contract records with validation, ownership and audit metadata.
- **FR-TRF-02 [P0]:** System shall support amendments, back-to-back lc, discrepancies with status tracking and filtered search.
- **FR-TRF-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-TRF-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.15 Shipment & Logistics (LOG)
**Primary users:** Logistics.
**Submodules:** Forwarder booking, container/seal, ETD/ETA, partial shipment, BL/AWB, freight, milestones.
- **FR-LOG-01 [P0]:** Authorized users shall create and maintain forwarder booking records with validation, ownership and audit metadata.
- **FR-LOG-02 [P0]:** System shall support container/seal, etd/eta, partial shipment with status tracking and filtered search.
- **FR-LOG-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-LOG-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.16 Customs & Regulatory Compliance (CMP)
**Primary users:** Commercial, Compliance.
**Submodules:** Export clearance checklist, permits, bonded warehouse if applicable, screening, compliance evidence.
- **FR-CMP-01 [P0]:** Authorized users shall create and maintain export clearance checklist records with validation, ownership and audit metadata.
- **FR-CMP-02 [P0]:** System shall support permits, bonded warehouse if applicable, screening with status tracking and filtered search.
- **FR-CMP-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-CMP-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.17 Finance & Treasury (FIN)
**Primary users:** Accounts, Finance.
**Submodules:** COA, journal, GL, AR/AP, cash/bank, FX, reconciliation, budget, financial close.
- **FR-FIN-01 [P0]:** Authorized users shall create and maintain coa records with validation, ownership and audit metadata.
- **FR-FIN-02 [P0]:** System shall support journal, gl, ar/ap with status tracking and filtered search.
- **FR-FIN-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-FIN-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.18 Costing & Commission (CST)
**Primary users:** Costing, Finance.
**Submodules:** Pre/post costing, landed/export charges, commission, order profitability, variance.
- **FR-CST-01 [P0]:** Authorized users shall create and maintain pre/post costing records with validation, ownership and audit metadata.
- **FR-CST-02 [P0]:** System shall support landed/export charges, commission, order profitability with status tracking and filtered search.
- **FR-CST-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-CST-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.19 HR & Payroll (HRM)
**Primary users:** HR, Payroll.
**Submodules:** Employee, leave, attendance, payroll, advances, loan, overtime, final settlement.
- **FR-HRM-01 [P0]:** Authorized users shall create and maintain employee records with validation, ownership and audit metadata.
- **FR-HRM-02 [P0]:** System shall support leave, attendance, payroll with status tracking and filtered search.
- **FR-HRM-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-HRM-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.20 Assets & Administration (AST)
**Primary users:** Admin, Finance.
**Submodules:** Fixed assets, depreciation, maintenance, admin purchases, travel, vehicle, utilities.
- **FR-AST-01 [P0]:** Authorized users shall create and maintain fixed assets records with validation, ownership and audit metadata.
- **FR-AST-02 [P0]:** System shall support depreciation, maintenance, admin purchases with status tracking and filtered search.
- **FR-AST-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-AST-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.21 Workflow & Communications (WFL)
**Primary users:** All Departments.
**Submodules:** Task assignment, approvals, reminders, SLA, escalations, email/SMS templates.
- **FR-WFL-01 [P0]:** Authorized users shall create and maintain task assignment records with validation, ownership and audit metadata.
- **FR-WFL-02 [P0]:** System shall support approvals, reminders, sla with status tracking and filtered search.
- **FR-WFL-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-WFL-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.22 Document Repository (DMS)
**Primary users:** All Departments.
**Submodules:** Folders, metadata, revision, access, retention, e-sign integration.
- **FR-DMS-01 [P0]:** Authorized users shall create and maintain folders records with validation, ownership and audit metadata.
- **FR-DMS-02 [P0]:** System shall support metadata, revision, access with status tracking and filtered search.
- **FR-DMS-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-DMS-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.23 External Portals (POR)
**Primary users:** Buyer, Supplier.
**Submodules:** Buyer order status, supplier updates, document uploads, issue resolution.
- **FR-POR-01 [P0]:** Authorized users shall create and maintain buyer order status records with validation, ownership and audit metadata.
- **FR-POR-02 [P0]:** System shall support supplier updates, document uploads, issue resolution with status tracking and filtered search.
- **FR-POR-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-POR-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.24 BI & MIS (BIA)
**Primary users:** Management.
**Submodules:** KPIs, sales/export pipeline, aging, margin, delays, role-specific dashboards, exports.
- **FR-BIA-01 [P0]:** Authorized users shall create and maintain kpis records with validation, ownership and audit metadata.
- **FR-BIA-02 [P0]:** System shall support sales/export pipeline, aging, margin with status tracking and filtered search.
- **FR-BIA-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-BIA-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

### 3.25 Integrations & Operations (OPS)
**Primary users:** IT Operations.
**Submodules:** API gateway, integration logs, backups, monitoring, restore testing, security events.
- **FR-OPS-01 [P0]:** Authorized users shall create and maintain api gateway records with validation, ownership and audit metadata.
- **FR-OPS-02 [P0]:** System shall support integration logs, backups, monitoring with status tracking and filtered search.
- **FR-OPS-03 [P0]:** Sensitive changes shall enforce applicable approvals, immutable history and role-scoped visibility.
- **FR-OPS-04 [P1]:** System shall provide exports, configurable alerts and reports for this module.

## 4. End-to-End Workflows
### 4.1 Buying House (Agency)
Inquiry → Buyer quotation → Buyer order → Factory RFQ & nomination → Factory PO → Sample approvals → Production/QA follow-up → Shipment coordination → **Commission/service-fee invoice** → Collection → Order profitability.
- Record whether the exporter of record is the factory or another legal entity.
- Do not automatically recognize merchandise sales as the buying house's revenue.
- Buying-house commission may be flat, percentage-based or milestone-based, subject to contract.

### 4.2 Direct Export
Inquiry → Costing → Export sales contract/PO → Material procurement or production → QA release → Commercial invoice & packing list → Customs/shipping → BL/AWB → Bank presentation/collection → Export proceeds reconciliation → Profitability.
- Sales and cost of goods belong to the correct exporting legal entity.
- Allow partial shipment, split invoices, credit notes and multiple receipts per order.

### 4.3 Common status model
Draft → Submitted → Under Review → Approved / Rejected → In Progress → Completed / Closed; cancellation and revision require reason and permission. No approval should erase previous versions.

## 5. Key Data Entities & Relationships
| Entity | Important fields / relationships |
|---|---|
| Company / Branch / Department | company_id, branch_id, cost_center_id |
| User / Role / Permission | user_id, role_id, permission_key, approval_limit |
| Buyer / Supplier / Factory | entity_id, type, legal name, contacts, compliance status |
| Product / Style / SKU | style_id, SKU, size, color, BOM version, UOM |
| Inquiry / Quotation | buyer_id, quote_no, currency, validity, revision |
| BuyerOrder / OrderLine | order_no, buyer_id, style_id, qty, unit_price, ship_date |
| FactoryPO / PurchaseOrder | supplier_id, order_id, line quantities, approvals |
| Sample / Inspection | order_line_id, version, result, evidence |
| Warehouse / StockMovement | SKU, warehouse, lot, qty, valuation, source_document |
| Shipment / ShipmentLine | booking, container, ETD, ETA, linked order lines |
| ExportDocument | shipment_id, type, version, reference, file |
| LC / BankCollection | contract, bank, currency, due date, realized amount |
| Invoice / Receipt / Journal | legal_entity, currency, tax, status, posting references |
| Commission | agreement_id, basis, rate, payable/receivable |
| AuditEvent / Approval | actor, action, timestamp, before/after, decision |

**Key invariants:** Every financial entry belongs to a legal entity and accounting period; shipment line quantities must not exceed permitted outstanding quantities; invoice amounts must reconcile to lines and approved adjustments; stock movements are append-only with reversal entries rather than deletion; foreign currency amounts retain transaction currency and reporting currency.

## 6. Approval Matrix — Example (configurable)
| Transaction | Maker | Checker | Final approver |
|---|---|---|---|
| Buyer quotation | Merchandiser | Sales Manager | Commercial Head for threshold/exception |
| Factory PO | Sourcing Officer | Procurement Manager | Authorized Director above threshold |
| QC release | QA Inspector | QA Head | QA Head / delegated authority |
| Export document | Commercial Officer | Commercial Manager | Authorized signatory |
| Vendor payment | Accounts Officer | Finance Manager | CFO / bank signatory |
| Stock adjustment | Storekeeper | Inventory Controller | Finance/Operations Head |
| Payroll | HR Payroll Officer | HR Head | CFO/Management |

Actual monetary thresholds and signatories require company approval.

## 7. Non-Functional Requirements
- **NFR-01 Security:** TLS in transit, encryption for sensitive data at rest, MFA for privileged roles, least privilege, session controls, secrets management.
- **NFR-02 Auditability:** Append-only security and approval audit events with actor, time, action, origin and record reference; retention policy configurable.
- **NFR-03 Performance:** Initial target p95 < 3 seconds for common pages under agreed test load; background jobs for reports/imports.
- **NFR-04 Availability:** Proposed 99.5% monthly uptime target excluding approved maintenance; finalize SLA before procurement.
- **NFR-05 Recovery:** Proposed RPO ≤ 24h, RTO ≤ 8h for baseline; refine for finance and shipment criticality.
- **NFR-06 Data integrity:** ACID transactions for financial posting and stock movements; idempotent imports/webhooks; controlled reversals.
- **NFR-07 Localization:** English-first with Bangla UI support; dates, currencies, number formats and time zones configurable.
- **NFR-08 Scale:** Pagination, indexes, async jobs, archival and monitoring; capacity testing based on confirmed user/order volumes.
- **NFR-09 Compliance:** Bangladesh customs, banking, VAT/tax, export licensing and destination-country rules validated with legal/commercial experts before deployment.
- **NFR-10 Accessibility:** Responsive web UI, keyboard navigation and accessible labels.

## 8. Integrations
- Email and SMS gateways; optional WhatsApp through approved business API.
- Bank statement import and reconciliation; live bank API only where supported.
- Shipping/carrier tracking APIs and document storage.
- HR attendance devices, accounting/tax interfaces, SSO and BI export.
- All integrations require adapter interface, retry policy, idempotency key, timeout, error log and manual fallback.

## 9. Reports & KPIs
Buyer order pipeline; confirmed vs shipped quantity; on-time shipment; delayed production milestones; QC pass/fail; factory performance; inventory aging; PO commitments; receivables/payables aging; LC maturity; export proceeds pending; order/style profitability; buying-house commission due; cash flow; payroll cost; audit exceptions. Every report must respect company and role scope.

## 10. Suggested Technical Architecture (proposal, not fixed requirement)
- Modular monolith with well-defined domain boundaries for initial deployment.
- Laravel API/backend; Vue or React frontend; MySQL/PostgreSQL; Redis queues/cache where infrastructure supports it.
- REST APIs, background workers, object storage for documents, separate audit/event store policy, CI/CD and automated tests.
- Environment separation: dev, staging, production; database migrations, encrypted backups and observability.
- Avoid premature microservices; evaluate scaling after load tests.

## 11. Phased Delivery & Acceptance
| Phase | Scope | Exit criteria |
|---|---|---|
| 1 Foundation | IAM, organization, CRM, product, inquiry, quotations, buyer orders, sourcing | One buyer order approved end-to-end; SoD test passes |
| 2 Operations | Sampling, procurement, production, inventory, QA, export docs, logistics | Partial shipment linked to order and QA release |
| 3 Finance/Back Office | LC, bank, GL/AP/AR, costing, commission, HR, payroll, assets | Reconciled receipt, order P&L, payroll approval |
| 4 Optimization | Portals, BI, integrations, automation, advanced compliance | Role-scoped dashboard and integration recovery tested |

### Example acceptance scenarios
1. Merchandiser submits a quotation; self-approval is rejected; Sales Head approves; revision history remains.
2. Buying-house order generates factory PO and commission invoice without treating factory merchandise value as agent revenue.
3. Direct-export order ships in two parts; shipment and invoice balances update correctly.
4. QA rejection blocks shipment release until authorized resolution.
5. Vendor payment requires separate maker and approver; bank reconciliation closes with no unexplained variance.
6. Unauthorized supplier portal user cannot access another supplier's order.
7. Failed external API request is retried safely without duplicate shipment or financial records.

## 12. Open Decisions / Stakeholder Questions
- Legal entities, branches, countries and warehouse count?
- Does the company own factories, subcontract production, or only coordinate?
- Buying-house commission model, billing currency and accounting policy?
- Number of concurrent users, daily orders, expected data volume and hosting preference?
- Exact approval hierarchy and amount thresholds?
- Which banks, freight forwarders, customs portals and attendance systems require integration?
- Required statutory reports and record-retention durations?
- English/Bangla language priority and go-live deadline?

## 13. Definition of Done
A module is accepted when approved UI/API specifications, validation, role matrix, audit logs, unit/integration tests, UAT cases, documentation, backups and operational monitoring are delivered. No production deployment without finance/commercial UAT sign-off for regulated workflows.

---
**Document note:** This is a detailed first-pass SRS baseline. Regulatory interpretations, field-level schemas, screen mockups, bank integrations and approval thresholds must be confirmed before implementation.
