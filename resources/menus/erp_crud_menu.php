<?php

/*
| Sidebar menu for screens made by `php artisan erp:make-crud`.
| The generator adds an item under its module; edit labels, icons and order freely.
| module => ['label' => ..., 'icon' => ..., 'items' => [[route, label, icon], ...]]
*/

return [
    'Setting' => [
        'label' => 'ERP Setup',
        'icon' => 'bi bi-gear',
        'items' => [
            [
                'route' => 'admin.currency.index',
                'label' => 'Currencies',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.exchangerate.index',
                'label' => 'Exchange Rates',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.branch.index',
                'label' => 'Branches',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.costcenter.index',
                'label' => 'Cost Centers',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.uom.index',
                'label' => 'Units of Measure',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.incoterm.index',
                'label' => 'Incoterms',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.paymentterm.index',
                'label' => 'Payment Terms',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.port.index',
                'label' => 'Ports',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.hscode.index',
                'label' => 'HS Codes',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.season.index',
                'label' => 'Seasons',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Sample' => [
        'label' => 'Product & Sample',
        'icon' => 'bi bi-palette',
        'items' => [
            [
                'route' => 'admin.style.index',
                'label' => 'Styles',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.sizeset.index',
                'label' => 'Size Sets',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.bom.index',
                'label' => 'BOMs',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.sample.index',
                'label' => 'Samples',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.labdip.index',
                'label' => 'Lab Dips',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.trimsapproval.index',
                'label' => 'Trims Approvals',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.color.index',
                'label' => 'Colors',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.size.index',
                'label' => 'Sizes',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.sampletype.index',
                'label' => 'Sample Types',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Costing' => [
        'label' => 'Costing & Commission',
        'icon' => 'bi bi-calculator',
        'items' => [
            // In the order the work goes: the buyer asks, the cost is worked out, the price is offered.
            [
                'route' => 'admin.inquiry.index',
                'label' => 'Inquiries',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.costsheet.index',
                'label' => 'Cost Sheets',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.quotation.index',
                'label' => 'Price Offers',
                'icon' => 'bi bi-tags',
            ],
            [
                'route' => 'admin.commissionagreement.index',
                'label' => 'Commission Agreements',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.costhead.index',
                'label' => 'Cost Heads',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Merchandising' => [
        'label' => 'Merchandising',
        'icon' => 'bi bi-bag',
        'items' => [
            [
                'route' => 'admin.ordermerch.index',
                'label' => 'Order Board',
                'icon' => 'bi bi-kanban',
            ],
            [
                'route' => 'admin.ordermerch.create',
                'label' => 'New Order',
                'icon' => 'bi bi-plus-circle',
            ],
            [
                'route' => 'admin.delayreason.index',
                'label' => 'Delay Reasons',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.tatemplate.index',
                'label' => 'T&A Templates',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.tatask.index',
                'label' => 'T&A Tasks',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Quality' => [
        'label' => 'QC & Compliance',
        'icon' => 'bi bi-patch-check',
        'items' => [
            [
                'route' => 'admin.inspection.index',
                'label' => 'Inspections',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.capa.index',
                'label' => 'CAPAs',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.labtest.index',
                'label' => 'Lab Tests',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.aqlplan.index',
                'label' => 'AQL Plans',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.defectcode.index',
                'label' => 'Defect Codes',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Finance' => [
        'label' => 'Finance & Accounting',
        'icon' => 'bi bi-journal-text',
        'items' => [
            [
                'route' => 'admin.finance.desk',
                'label' => 'Finance Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.finance.orderprofit',
                'label' => 'Order Profit',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.taxrate.index',
                'label' => 'Tax Rates',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.assetcategory.index',
                'label' => 'Asset Categories',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.postingrule.index',
                'label' => 'Posting Rules',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.periodlock.index',
                'label' => 'Month Locks',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.fxrevaluation.index',
                'label' => 'FX Revaluations',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.postcosting.index',
                'label' => 'Post Costing',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.bankstatementline.index',
                'label' => 'Bank Statement Lines',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'HR' => [
        'label' => 'HR & Admin',
        'icon' => 'bi bi-people',
        'items' => [
            [
                'route' => 'admin.hrdesk.index',
                'label' => 'HR & Admin Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.designation.index',
                'label' => 'Designations',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.holiday.index',
                'label' => 'Holidays',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.vehicle.index',
                'label' => 'Vehicles',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.jobpost.index',
                'label' => 'Job Posts',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.applicant.index',
                'label' => 'Applicants',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.performancereview.index',
                'label' => 'Performance Reviews',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.travelrequest.index',
                'label' => 'Office Travel',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Crm' => [
        'label' => 'Party & CRM',
        'icon' => 'bi bi-person-lines-fill',
        'items' => [
            [
                'route' => 'admin.party.index',
                'label' => 'Parties',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.partycontact.index',
                'label' => 'Party Contacts',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.partyaddress.index',
                'label' => 'Party Addresses',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.partybankaccount.index',
                'label' => 'Party Bank Accounts',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.certificate.index',
                'label' => 'Certificates',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.buyerbrand.index',
                'label' => 'Buyer Brands',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.opportunity.index',
                'label' => 'Opportunities',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.communication.index',
                'label' => 'Communications',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.buyervisit.index',
                'label' => 'Buyer Visits',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Sourcing' => [
        'label' => 'Sourcing & Production',
        'icon' => 'bi bi-truck',
        'items' => [
            [
                'route' => 'admin.rfq.index',
                'label' => 'RFQs',
                'icon' => 'bi bi-envelope-paper',
            ],
            [
                'route' => 'admin.comparativestatement.index',
                'label' => 'Comparative Statements',
                'icon' => 'bi bi-bar-chart-steps',
            ],
            [
                'route' => 'admin.factorypo.index',
                'label' => 'Factory POs',
                'icon' => 'bi bi-file-earmark-text',
            ],
            [
                'route' => 'admin.productionupdate.index',
                'label' => 'Production Updates',
                'icon' => 'bi bi-activity',
            ],
            [
                'route' => 'admin.nomination.index',
                'label' => 'Nominations',
                'icon' => 'bi bi-pin-angle',
            ],
            [
                'route' => 'admin.materialbooking.index',
                'label' => 'Material Bookings',
                'icon' => 'bi bi-boxes',
            ],
            [
                'route' => 'admin.factoryevaluation.index',
                'label' => 'Factory Evaluations',
                'icon' => 'bi bi-clipboard-check',
            ],
            [
                'route' => 'admin.complianceaudit.index',
                'label' => 'Compliance Audits',
                'icon' => 'bi bi-shield-check',
            ],
            [
                'route' => 'admin.rfqquote.index',
                'label' => 'RFQ Quotes',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.factorypoline.index',
                'label' => 'Factory PO Lines',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Inventory' => [
        'label' => 'Inventory & Warehouse',
        'icon' => 'bi bi-box-seam',
        'items' => [
            [
                'route' => 'admin.grn.index',
                'label' => 'GRNs (Goods Received)',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.inventory.stock',
                'label' => 'Stock on Hand',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.inventory.movements',
                'label' => 'Stock Movements',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.stocktransfer.index',
                'label' => 'Stock Transfers',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.stocktake.index',
                'label' => 'Stock Counts',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.reservation.index',
                'label' => 'Reservations',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.invoicematch.index',
                'label' => 'Bill Matching (PO-GRN-Bill)',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.warehouse.index',
                'label' => 'Warehouses',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.bin.index',
                'label' => 'Bins',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.lot.index',
                'label' => 'Lots',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Commercial' => [
        'label' => 'Export Documents & Customs',
        'icon' => 'bi bi-file-earmark-text',
        'items' => [
            [
                'route' => 'admin.commercial.desk',
                'label' => 'Export Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.proformainvoice.index',
                'label' => 'Proforma Invoices',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.salescontract.index',
                'label' => 'Sales Contracts',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.shipment.index',
                'label' => 'Shipments',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.commercialinvoice.index',
                'label' => 'Commercial Invoices',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.packinglist.index',
                'label' => 'Packing Lists',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.expform.index',
                'label' => 'EXP Forms',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.exportdeclaration.index',
                'label' => 'Bills of Export',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.coorecord.index',
                'label' => 'Certificates of Origin',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.shippinginstruction.index',
                'label' => 'Shipping Instructions',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.permit.index',
                'label' => 'Permits',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Logistics' => [
        'label' => 'Logistics & Tracking',
        'icon' => 'bi bi-airplane',
        'items' => [
            [
                'route' => 'admin.logistics.tracking',
                'label' => 'Shipment Tracking',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.booking.index',
                'label' => 'Bookings',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.container.index',
                'label' => 'Containers',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.shipmentevent.index',
                'label' => 'Tracking Events',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.freightbill.index',
                'label' => 'Freight Bills',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Lc' => [
        'label' => 'LC & Banking',
        'icon' => 'bi bi-bank',
        'items' => [
            [
                'route' => 'admin.lc.desk',
                'label' => 'LC Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.lc.index',
                'label' => 'Export LCs',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.lcorder.index',
                'label' => 'Orders on LC',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.lcamendment.index',
                'label' => 'LC Amendments',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.btblc.index',
                'label' => 'BTB LCs',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.btbacceptance.index',
                'label' => 'BTB Acceptances',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.lcdocumentsubmission.index',
                'label' => 'Documents to Bank',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.discrepancy.index',
                'label' => 'Discrepancies',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.bankfacility.index',
                'label' => 'Bank Limits',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.exportloan.index',
                'label' => 'Packing Credit & EDF',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Realization' => [
        'label' => 'Commission & Export Money',
        'icon' => 'bi bi-cash-coin',
        'items' => [
            [
                'route' => 'admin.income.desk',
                'label' => 'Commission Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.commissionreceiptallocation.index',
                'label' => 'Invoices Paid',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.realizationdistribution.index',
                'label' => 'Money Shared Out',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.factorypayable.index',
                'label' => 'Factory Payables',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.commissioninvoice.index',
                'label' => 'Commission Invoices',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.commissionreceipt.index',
                'label' => 'Commission Received',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.billsubmission.index',
                'label' => 'Bills for Collection',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.realization.index',
                'label' => 'Export Money Received',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Claim' => [
        'label' => 'Claims & Notes',
        'icon' => 'bi bi-arrow-return-left',
        'items' => [
            [
                'route' => 'admin.claimline.index',
                'label' => 'Claim Lines',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.factoryrecovery.index',
                'label' => 'Recoveries from Factory',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.creditdebitnote.index',
                'label' => 'Credit & Debit Notes',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.buyerclaim.index',
                'label' => 'Buyer Claims',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Budget' => [
        'label' => 'Budget & Treasury',
        'icon' => 'bi bi-pie-chart',
        'items' => [
            [
                'route' => 'admin.treasury.desk',
                'label' => 'Treasury Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.budgetdesk.report',
                'label' => 'Budget vs Actual',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.budget.index',
                'label' => 'Budgets',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.cashforecast.index',
                'label' => 'Cash Forecasts',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Asset' => [
        'label' => 'Admin & Assets',
        'icon' => 'bi bi-pc-display',
        'items' => [
            [
                'route' => 'admin.hrdesk.custody',
                'label' => 'Who Holds Which Asset',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.assetcustody.index',
                'label' => 'Asset Handovers',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.assetmaintenance.index',
                'label' => 'Asset Repairs and Services',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'Dashboard' => [
        'label' => 'Dashboard & Reports',
        'icon' => 'bi bi-speedometer2',
        'items' => [
            [
                'route' => 'admin.board.index',
                'label' => 'Management Dashboard',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.kpitarget.index',
                'label' => 'KPI Targets',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.reportschedule.index',
                'label' => 'Report Emails',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.savedview.index',
                'label' => 'Saved Views',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
    'System' => [
        'label' => 'Security & System',
        'icon' => 'bi bi-shield-lock',
        'items' => [
            [
                'route' => 'admin.security.desk',
                'label' => 'Security Desk',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.dataimport.index',
                'label' => 'Data Imports',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.integrationlog.index',
                'label' => 'Integration Log',
                'icon' => 'bi bi-circle',
            ],
            [
                'route' => 'admin.backup.index',
                'label' => 'Backups',
                'icon' => 'bi bi-circle',
            ],
        ],
    ],
];
