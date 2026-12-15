<?php

namespace Database\Seeders\Demo;

/**
 * The demo story in one place: the products, styles and the twenty orders, so every stage seeds the same world.
 * Dates run 15 Oct - 15 Dec 2026; "today" is 15 Dec 2026.
 *
 * Order status ladder used here (the Order Board's own words):
 *   Closed        3  O01-O03  shipped in Nov, export money received, commission received
 *   Shipped       3  O04-O06  shipped late Nov - 8 Dec, documents with the bank, money not all in
 *   In production 6  O07-O12  at the factory; fabric in, cutting / sewing, inspections running
 *   Confirmed     4  O13-O16  confirmed, factory nominated, materials being booked
 *   Draft         3  O17-O19  entered this week, terms not yet confirmed
 *   Cancelled     1  O20      confirmed 14 Nov, buyer cancelled 30 Nov
 */
class Story
{
    /** key => [name, code, item type, category, unit, HS code, price]. Garments first, then materials. */
    public const PRODUCTS = [
        'TSH' => ['Crew Neck T-Shirt', 'GAR-TSH', 'finished', 'T-Shirts', 'PCS', '6109.10.00', 2.9],
        'POL' => ['Pique Polo Shirt', 'GAR-POL', 'finished', 'Polo Shirts', 'PCS', '6105.10.00', 4.1],
        'HDY' => ['Pullover Hoodie', 'GAR-HDY', 'finished', 'Hoodies & Sweatshirts', 'PCS', '6110.90.00', 8.2],
        'SWT' => ['Cotton Crew Sweater', 'GAR-SWT', 'finished', 'Sweaters & Knitwear', 'PCS', '6110.20.00', 9.8],
        'CDG' => ['Acrylic Cardigan', 'GAR-CDG', 'finished', 'Sweaters & Knitwear', 'PCS', '6110.30.00', 11.0],
        'WSH' => ['Woven Casual Shirt', 'GAR-WSH', 'finished', 'Woven Shirts & Blouses', 'PCS', '6205.20.00', 5.6],
        'BLS' => ['Woven Blouse', 'GAR-BLS', 'finished', 'Woven Shirts & Blouses', 'PCS', '6206.30.00', 4.4],
        'CHN' => ['Cotton Chino Trouser', 'GAR-CHN', 'finished', 'Trousers & Denim', 'PCS', '6203.42.00', 7.0],
        'JNS' => ['Five-Pocket Denim Jean', 'GAR-JNS', 'finished', 'Trousers & Denim', 'PCS', '6203.42.00', 9.2],
        'WJN' => ['Women Skinny Jean', 'GAR-WJN', 'finished', 'Trousers & Denim', 'PCS', '6204.62.00', 7.9],
        'JKT' => ['Padded Jacket', 'GAR-JKT', 'finished', 'Jackets', 'PCS', '6201.93.00', 16.5],
        'DRS' => ['Jersey Dress', 'GAR-DRS', 'finished', 'Dresses', 'PCS', '6104.42.00', 5.5],
        'LGG' => ['Stretch Leggings', 'GAR-LGG', 'finished', 'T-Shirts', 'PCS', '6104.42.00', 3.1],
        'SHT' => ['Cotton Shorts', 'GAR-SHT', 'finished', 'Trousers & Denim', 'PCS', '6203.42.00', 3.3],
        'KTS' => ['Kids Graphic T-Shirt', 'GAR-KTS', 'finished', 'Kidswear', 'PCS', '6111.20.00', 2.2],
        'F-SJ' => ['Single Jersey 160 GSM, 100% cotton', 'FAB-SJ160', 'fabric', 'Fabric', 'KGS', null, 5.4],
        'F-PQ' => ['Pique 220 GSM, 100% cotton', 'FAB-PQ220', 'fabric', 'Fabric', 'KGS', null, 5.9],
        'F-FL' => ['Fleece 320 GSM, brushed back, CVC', 'FAB-FL320', 'fabric', 'Fabric', 'KGS', null, 6.3],
        'F-RB' => ['Rib 1x1, 95/5 cotton elastane', 'FAB-RIB', 'fabric', 'Fabric', 'KGS', null, 6.1],
        'F-PL' => ['Poplin 110 GSM, cotton woven', 'FAB-PLN110', 'fabric', 'Fabric', 'MTR', null, 2.1],
        'F-TW' => ['Cotton twill 240 GSM', 'FAB-TWL240', 'fabric', 'Fabric', 'MTR', null, 3.4],
        'F-DN' => ['Denim 10 oz, indigo', 'FAB-DEN10', 'fabric', 'Fabric', 'MTR', null, 3.9],
        'F-YR' => ['Acrylic / cotton yarn 2/28 Nm', 'YRN-AC228', 'fabric', 'Fabric', 'KGS', null, 7.2],
        'F-PD' => ['Polyester wadding 100 g', 'FAB-WAD100', 'fabric', 'Fabric', 'MTR', null, 1.8],
        'T-ZP' => ['Metal zipper no. 5', 'TRM-ZIP5', 'accessory', 'Trims & Accessories', 'PCS', null, 0.21],
        'T-BT' => ['Polyester button 18L', 'TRM-BTN18', 'accessory', 'Trims & Accessories', 'GRS', null, 2.4],
        'T-TH' => ['Sewing thread 40/2', 'TRM-THR402', 'trim', 'Trims & Accessories', 'CONE', null, 0.9],
        'T-ML' => ['Woven main label', 'TRM-LBLM', 'trim', 'Trims & Accessories', 'PCS', null, 0.03],
        'T-CL' => ['Printed care label', 'TRM-LBLC', 'trim', 'Trims & Accessories', 'PCS', null, 0.012],
        'T-HT' => ['Hangtag with string', 'TRM-HTG', 'trim', 'Trims & Accessories', 'PCS', null, 0.025],
        'T-DC' => ['Drawcord with metal tips', 'TRM-DRW', 'accessory', 'Trims & Accessories', 'PCS', null, 0.07],
        'T-IN' => ['Fusible interlining', 'TRM-INT', 'trim', 'Trims & Accessories', 'MTR', null, 0.55],
        'P-PB' => ['Polybag 25 x 35 cm', 'PKG-PLB', 'packing', 'Packing Materials', 'PCS', null, 0.012],
        'P-CT' => ['Export carton, 5-ply', 'PKG-CTN5', 'packing', 'Packing Materials', 'PCS', null, 0.85],
        'P-HG' => ['Plastic hanger', 'PKG-HNG', 'packing', 'Packing Materials', 'PCS', null, 0.04],
        'P-TS' => ['Tissue paper', 'PKG-TIS', 'packing', 'Packing Materials', 'PCS', null, 0.006],
    ];

    /** Buyer short name => [agreement code, basis, rate, money path, payer]. Direct orders ignore it. */
    public const AGREEMENTS = [
        'NORDLYS' => ['CA-NLF-01', 'percent', 5.0, 'pass_through', null],
        'IBERIA' => ['CA-IBM-01', 'percent', 4.5, 'pass_through', null],
        'BELLAVITA' => ['CA-BVA-01', 'per_piece', 0.18, 'pass_through', null],
        'THAMES' => ['CA-THM-01', 'percent', 5.0, 'commission_only', 'buyer'],
        'RHEIN' => ['CA-RHK-01', 'percent', 4.0, 'pass_through', null],
        'LONESTAR' => ['CA-LSO-01', 'percent', 5.0, 'commission_only', 'factory'],
        'ANADOLU' => ['CA-ANG-01', 'percent', 4.0, 'pass_through', null],
    ];

    /**
     * style_no => [buyer, brand, product key, gender, composition, gsm, size set, season, colours, buyer price (the
     * buyer's currency), factory short name, material set for the BOM].
     */
    public const STYLES = [
        'NF-TS201' => ['NORDLYS', 'Nordlys Basics', 'TSH', 'men', '100% cotton single jersey', 160, 'Men tops S-3XL', 'SS27', ['BLK', 'WHT', 'NVY'], 3.45, 'PADMA', 'jersey'],
        'NF-PL305' => ['NORDLYS', 'Nordlys Basics', 'POL', 'men', '100% cotton pique', 220, 'Men tops S-3XL', 'SS27', ['NVY', 'HGR', 'RED'], 4.80, 'PADMA', 'pique'],
        'NF-KT410' => ['NORDLYS', 'Nordlys Kids', 'KTS', 'kids', '100% cotton single jersey', 160, 'Kids 2-12 years', 'AW26', ['WHT', 'SKY', 'MUS'], 2.65, 'PADMA', 'jersey'],
        'NF-HD520' => ['NORDLYS', 'Nordlys Basics', 'HDY', 'unisex', '80% cotton 20% polyester fleece', 320, 'Adult tops XS-XXL', 'AW26', ['BLK', 'CHA', 'OLV'], 9.60, 'SURMA', 'fleece'],
        'IM-WS110' => ['IBERIA', 'Costa Casual', 'WSH', 'men', '100% cotton poplin', 110, 'Men tops S-3XL', 'SS27', ['SKY', 'WHT', 'KHK'], 5.90, 'BRAHMA', 'woven'],
        'IM-CH220' => ['IBERIA', 'Costa Casual', 'CHN', 'men', '98% cotton 2% elastane twill', 240, 'Waist 28-38', 'AW26', ['KHK', 'NVY', 'OLV'], 8.20, 'MEGHNA', 'twill'],
        'IM-DJ330' => ['IBERIA', 'Costa Denim', 'JNS', 'men', '100% cotton denim 10 oz', 340, 'Waist 28-38', 'AW26', ['IND', 'BLK'], 10.80, 'KARNA', 'denim'],
        'IM-DR440' => ['IBERIA', 'Costa Casual', 'DRS', 'women', '95% viscose 5% elastane jersey', 190, 'Women S-XL', 'SS27', ['BRG', 'BGN', 'PNK'], 6.40, 'PADMA', 'jersey'],
        'BV-SW601' => ['BELLAVITA', 'Bellavita Uomo', 'SWT', 'men', '100% cotton 12gg knit', 300, 'Men tops S-3XL', 'AW26', ['NVY', 'ECR', 'BRG'], 11.50, 'JAMUNA', 'knit'],
        'BV-CD602' => ['BELLAVITA', 'Bellavita Donna', 'CDG', 'women', '60% acrylic 40% cotton 7gg knit', 340, 'Women S-XL', 'AW26', ['CHA', 'PNK', 'ECR'], 12.90, 'JAMUNA', 'knit'],
        'BV-BL701' => ['BELLAVITA', 'Bellavita Donna', 'BLS', 'women', '100% cotton voile', 90, 'Women S-XL', 'SS27', ['WHT', 'PNK', 'SKY'], 5.25, 'BRAHMA', 'woven'],
        'BV-PL710' => ['BELLAVITA', 'Bellavita Uomo', 'POL', 'men', '100% cotton pique', 220, 'Men tops S-3XL', 'AW26', ['BGN', 'NVY'], 4.70, 'PADMA', 'pique'],
        'TH-TS810' => ['THAMES', 'Thames Active', 'TSH', 'men', '92% polyester 8% elastane', 150, 'Men tops S-3XL', 'SS27', ['BLK', 'RBL', 'RED'], 3.10, 'PADMA', 'jersey'],
        'TH-LG820' => ['THAMES', 'Thames Active', 'LGG', 'women', '88% polyester 12% elastane', 220, 'Women S-XL', 'AW26', ['BLK', 'CHA'], 3.65, 'PADMA', 'jersey'],
        'TH-SH830' => ['THAMES', 'Thames Everyday', 'SHT', 'men', '100% cotton twill', 200, 'Waist 28-38', 'SS27', ['NVY', 'KHK'], 3.95, 'MEGHNA', 'twill'],
        'TH-HD840' => ['THAMES', 'Thames Everyday', 'HDY', 'unisex', '80% cotton 20% polyester fleece', 320, 'Adult tops XS-XXL', 'AW26', ['HGR', 'NVY', 'BRG'], 7.80, 'SURMA', 'fleece'],
        'RK-JK900' => ['RHEIN', 'Rhein Outdoor', 'JKT', 'men', 'Polyester shell, 100 g polyester wadding', 120, 'Men tops S-3XL', 'AW26', ['NVY', 'OLV', 'BLK'], 19.50, 'SURMA', 'padded'],
        'RK-WS910' => ['RHEIN', 'Rhein Workwear', 'WSH', 'men', '65% polyester 35% cotton twill', 190, 'Men tops S-3XL', 'AW27', ['RBL', 'CHA'], 6.70, 'BRAHMA', 'woven'],
        'RK-CH920' => ['RHEIN', 'Rhein Workwear', 'CHN', 'men', '65% polyester 35% cotton twill', 260, 'Waist 28-38', 'AW27', ['CHA', 'KHK'], 9.40, 'MEGHNA', 'twill'],
        'LS-DJ100' => ['LONESTAR', 'Lone Star Denim', 'JNS', 'men', '100% cotton denim 12 oz', 380, 'Waist 28-38', 'SS27', ['IND', 'BLK'], 8.90, 'KARNA', 'denim'],
        'LS-WJ110' => ['LONESTAR', 'Lone Star Denim', 'WJN', 'women', '98% cotton 2% elastane denim', 330, 'Women S-XL', 'SS27', ['IND', 'BLK'], 9.30, 'KARNA', 'denim'],
        'LS-KS120' => ['LONESTAR', 'Prairie Kids', 'KTS', 'kids', '100% cotton single jersey', 150, 'Kids 2-12 years', 'SS27', ['RED', 'RBL', 'WHT'], 2.55, 'PADMA', 'jersey'],
        'AG-TS300' => ['ANADOLU', 'Anadolu Collection', 'TSH', 'men', '100% cotton single jersey', 160, 'Men tops S-3XL', 'AW26', ['WHT', 'BLK', 'NVY'], 3.15, 'PADMA', 'jersey'],
        'AG-PL310' => ['ANADOLU', 'Anadolu Collection', 'POL', 'men', '100% cotton pique', 220, 'Men tops S-3XL', 'AW26', ['NVY', 'WHT'], 4.35, 'PADMA', 'pique'],
    ];

    /**
     * Order key => the order. 'lines' is [[style no, [colour => weight], quantity], ...]; 'from' says how the order started:
     * offer (a price offer was approved and the buyer accepted), po (the buyer's repeat PO came straight in).
     * 'ship' dates are real events (past); 'ex' is the planned ex-factory date.
     */
    public const ORDERS = [
        'O01' => ['buyer' => 'ANADOLU', 'date' => '2026-10-15', 'po' => 'AG-PO-26-1187', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'TRAMB',
            'status' => 'Closed', 'merch' => 'EMP-004', 'conf' => '2026-10-16', 'ex' => '2026-11-12', 'ship' => '2026-11-16', 'from' => 'po', 'tpl' => 'REPEAT', 'season' => 'AW26', 'lines' => [['AG-TS300', ['WHT' => 40, 'BLK' => 35, 'NVY' => 25], 18000]]],
        'O02' => ['buyer' => 'THAMES', 'date' => '2026-10-16', 'po' => 'TH-PO-90412', 'cur' => 'GBP', 'model' => 'agency', 'path' => 'commission_only', 'term' => 'LC-SIGHT', 'dest' => 'GBFXT',
            'status' => 'Closed', 'merch' => 'EMP-005', 'conf' => '2026-10-17', 'ex' => '2026-11-14', 'ship' => '2026-11-18', 'from' => 'po', 'tpl' => 'REPEAT', 'season' => 'AW26', 'lines' => [['TH-LG820', ['BLK' => 60, 'CHA' => 40], 24000]]],
        'O03' => ['buyer' => 'BELLAVITA', 'date' => '2026-10-17', 'po' => 'BV-ORD-2610-33', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'TT-30', 'dest' => 'ITGOA',
            'status' => 'Closed', 'merch' => 'EMP-003', 'conf' => '2026-10-19', 'ex' => '2026-11-18', 'ship' => '2026-11-22', 'from' => 'po', 'tpl' => 'REPEAT', 'season' => 'AW26', 'lines' => [['BV-PL710', ['BGN' => 55, 'NVY' => 45], 12000]]],
        'O04' => ['buyer' => 'NORDLYS', 'date' => '2026-10-18', 'po' => 'NF-4500231', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'SEGOT',
            'status' => 'Shipped', 'merch' => 'EMP-003', 'conf' => '2026-10-20', 'ex' => '2026-11-24', 'ship' => '2026-11-28', 'from' => 'po', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['NF-HD520', ['BLK' => 40, 'CHA' => 35, 'OLV' => 25], 15000]]],
        'O05' => ['buyer' => 'LONESTAR', 'date' => '2026-10-20', 'po' => 'LS-PO-77120', 'cur' => 'USD', 'model' => 'direct', 'path' => 'pass_through', 'term' => 'TT-ADV30', 'dest' => 'USNYC',
            'status' => 'Shipped', 'merch' => 'EMP-004', 'conf' => '2026-10-22', 'ex' => '2026-11-28', 'ship' => '2026-12-03', 'from' => 'po', 'tpl' => 'DIRECT', 'season' => 'SS27', 'lines' => [['LS-DJ100', ['IND' => 70, 'BLK' => 30], 20000]]],
        'O06' => ['buyer' => 'RHEIN', 'date' => '2026-10-21', 'po' => 'RK-B-88213', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-90', 'dest' => 'DEHAM',
            'status' => 'Shipped', 'merch' => 'EMP-005', 'conf' => '2026-10-23', 'ex' => '2026-12-02', 'ship' => '2026-12-08', 'from' => 'po', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['RK-JK900', ['NVY' => 60, 'OLV' => 40], 8000]]],
        'O07' => ['buyer' => 'IBERIA', 'date' => '2026-10-22', 'po' => 'IM-26-0457', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-60', 'dest' => 'ESBCN',
            'status' => 'In production', 'merch' => 'EMP-003', 'conf' => '2026-10-24', 'ex' => '2026-12-22', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['IM-CH220', ['KHK' => 40, 'NVY' => 35, 'OLV' => 25], 18000]]],
        'O08' => ['buyer' => 'IBERIA', 'date' => '2026-10-24', 'po' => 'IM-26-0463', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-60', 'dest' => 'ESVLC',
            'status' => 'In production', 'merch' => 'EMP-003', 'conf' => '2026-10-27', 'ex' => '2026-12-28', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['IM-DJ330', ['IND' => 65, 'BLK' => 35], 14000]]],
        'O09' => ['buyer' => 'BELLAVITA', 'date' => '2026-10-28', 'po' => 'BV-ORD-2610-41', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'TT-30', 'dest' => 'ITGOA',
            'status' => 'In production', 'merch' => 'EMP-004', 'conf' => '2026-10-30', 'ex' => '2027-01-05', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['BV-SW601', ['NVY' => 40, 'ECR' => 35, 'BRG' => 25], 10000]]],
        'O10' => ['buyer' => 'THAMES', 'date' => '2026-11-02', 'po' => 'TH-PO-90577', 'cur' => 'GBP', 'model' => 'agency', 'path' => 'commission_only', 'term' => 'LC-SIGHT', 'dest' => 'GBFXT',
            'status' => 'In production', 'merch' => 'EMP-005', 'conf' => '2026-11-04', 'ex' => '2027-01-08', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['TH-HD840', ['HGR' => 40, 'NVY' => 35, 'BRG' => 25], 16000]]],
        'O11' => ['buyer' => 'NORDLYS', 'date' => '2026-11-05', 'po' => 'NF-4500388', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'SEGOT', 'split' => ['2026-12-20', '2027-01-05'],
            'status' => 'In production', 'merch' => 'EMP-006', 'conf' => '2026-11-07', 'ex' => '2026-12-20', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW26', 'lines' => [['NF-KT410', ['WHT' => 40, 'SKY' => 35, 'MUS' => 25], 30000]]],
        'O12' => ['buyer' => 'ANADOLU', 'date' => '2026-11-09', 'po' => 'AG-PO-26-1342', 'cur' => 'USD', 'model' => 'direct', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'TRAMB',
            'status' => 'In production', 'merch' => 'EMP-004', 'conf' => '2026-11-10', 'ex' => '2027-01-06', 'from' => 'po', 'tpl' => 'DIRECT', 'season' => 'AW26', 'lines' => [['AG-PL310', ['NVY' => 55, 'WHT' => 45], 22000]]],
        'O13' => ['buyer' => 'RHEIN', 'date' => '2026-11-18', 'po' => 'RK-B-88390', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-90', 'dest' => 'DEHAM',
            'status' => 'Confirmed', 'merch' => 'EMP-005', 'conf' => '2026-11-20', 'ex' => '2027-01-20', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'AW27', 'lines' => [['RK-WS910', ['RBL' => 55, 'CHA' => 45], 12000]]],
        'O14' => ['buyer' => 'RHEIN', 'date' => '2026-11-20', 'po' => 'RK-B-88402', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-90', 'dest' => 'DEHAM',
            'status' => 'Confirmed', 'merch' => 'EMP-005', 'conf' => '2026-11-22', 'ex' => '2027-01-25', 'from' => 'po', 'tpl' => 'PO-SAMPLE', 'season' => 'AW27', 'lines' => [['RK-CH920', ['CHA' => 55, 'KHK' => 45], 9000]]],
        'O15' => ['buyer' => 'LONESTAR', 'date' => '2026-11-24', 'po' => 'LS-PO-77340', 'cur' => 'USD', 'model' => 'agency', 'path' => 'commission_only', 'term' => 'TT-ADV30', 'dest' => 'USNYC',
            'status' => 'Confirmed', 'merch' => 'EMP-004', 'conf' => '2026-11-26', 'ex' => '2027-02-02', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'SS27', 'lines' => [['LS-WJ110', ['IND' => 70, 'BLK' => 30], 16000]]],
        'O16' => ['buyer' => 'IBERIA', 'date' => '2026-11-28', 'po' => 'IM-26-0521', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-60', 'dest' => 'ESBCN',
            'status' => 'Confirmed', 'merch' => 'EMP-003', 'conf' => '2026-11-30', 'ex' => '2027-02-05', 'from' => 'offer', 'tpl' => 'PO-SAMPLE', 'season' => 'SS27', 'lines' => [['IM-DR440', ['BRG' => 35, 'BGN' => 35, 'PNK' => 30], 11000]]],
        'O17' => ['buyer' => 'BELLAVITA', 'date' => '2026-12-08', 'po' => 'BV-ORD-2612-07', 'cur' => 'EUR', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'TT-30', 'dest' => 'ITGOA',
            'status' => 'Draft', 'merch' => 'EMP-004', 'ex' => '2027-02-12', 'from' => 'offer', 'season' => 'SS27', 'lines' => [['BV-BL701', ['WHT' => 40, 'PNK' => 35, 'SKY' => 25], 9000]]],
        'O18' => ['buyer' => 'THAMES', 'date' => '2026-12-10', 'po' => 'TH-PO-90690', 'cur' => 'GBP', 'model' => 'direct', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'GBFXT',
            'status' => 'Draft', 'merch' => 'EMP-005', 'ex' => '2027-02-15', 'from' => 'offer', 'season' => 'SS27', 'lines' => [['TH-SH830', ['NVY' => 55, 'KHK' => 45], 20000]]],
        'O19' => ['buyer' => 'NORDLYS', 'date' => '2026-12-12', 'po' => 'NF-4500450', 'cur' => 'USD', 'model' => 'agency', 'path' => 'pass_through', 'term' => 'LC-SIGHT', 'dest' => 'SEGOT',
            'status' => 'Draft', 'merch' => 'EMP-006', 'ex' => '2027-02-20', 'from' => 'po', 'season' => 'SS27', 'lines' => [['NF-TS201', ['BLK' => 40, 'WHT' => 35, 'NVY' => 25], 25000]]],
        'O20' => ['buyer' => 'LONESTAR', 'date' => '2026-11-12', 'po' => 'LS-PO-77251', 'cur' => 'USD', 'model' => 'agency', 'path' => 'commission_only', 'term' => 'TT-ADV30', 'dest' => 'USNYC',
            'status' => 'Cancelled', 'merch' => 'EMP-004', 'conf' => '2026-11-14', 'cancelled' => '2026-11-30', 'ex' => '2027-01-10', 'from' => 'po', 'tpl' => 'PO-SAMPLE', 'season' => 'SS27', 'lines' => [['LS-KS120', ['RED' => 40, 'RBL' => 35, 'WHT' => 25], 14000]]],
    ];

    /** Offers that did not become orders: [buyer, style, qty, currency, outcome, note]. */
    public const OTHER_OFFERS = [
        ['THAMES', 'TH-TS810', 30000, 'GBP', 'Open', null],
        ['RHEIN', 'RK-JK900', 10000, 'USD', 'Lost', 'Buyer found a lower price at another buying house'],
        ['IBERIA', 'IM-WS110', 15000, 'EUR', 'Pending', null],
    ];

    public static function buyerPrice(string $style): float
    {
        return self::STYLES[$style][9];
    }

    /** The factory's price for a style on an order: the buyer's price less the buying house's commission (or margin on a direct order). */
    public static function factoryPrice(string $buyer, string $style, string $model, ?float $qty = null): float
    {
        $bp = self::buyerPrice($style);
        if ($model === 'direct') {
            return round($bp * 0.905, 4);
        }
        [, $basis, $rate] = self::AGREEMENTS[$buyer];

        return round($basis === 'percent' ? $bp * (1 - $rate / 100) : $bp - $rate, 4);
    }
}
