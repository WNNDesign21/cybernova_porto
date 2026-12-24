// ============================================================================
// CyberNova POS Engine — Client-Side Mock & Master Data Store
// Menampung master data super kaya (Katalog Konter, Paket Data, Stok, Multi-Outlet, Finansial)
// Mengisolasi mutasi CRUD/transaksi hanya di browser tamu tanpa merusak master data awal.
// ============================================================================

export const MASTER_OUTLETS = [
  { id: 'OUT-JKT-PST', name: 'Konter Roxy Mas Jakarta Pusat (HQ)', code: 'JKT-PST', city: 'Jakarta Pusat', address: 'ITC Roxy Mas Lt. 2 Blok B No. 45-48', phone: '0812-3456-7890', is_active: 1, manager: 'Wendi Nugraha N' },
  { id: 'OUT-BDG-DGO', name: 'Konter Simpang Dago Bandung', code: 'BDG-DGO', city: 'Bandung', address: 'Jl. Ir. H. Juanda No. 112, Dago', phone: '0813-9876-5432', is_active: 1, manager: 'Rian Hidayat' },
  { id: 'OUT-SBY-BRT', name: 'Konter Mayjen Sungkono Surabaya', code: 'SBY-BRT', city: 'Surabaya', address: 'Jl. Mayjen Sungkono No. 88, Dukuh Pakis', phone: '0811-2233-4455', is_active: 1, manager: 'Ahmad Fauzi' },
  { id: 'OUT-SMG-SMT', name: 'Konter Simpang Lima Semarang', code: 'SMG-SMT', city: 'Semarang', address: 'Plaza Simpang Lima Lt. 1 No. 12', phone: '0815-6677-8899', is_active: 1, manager: 'Hendro Prasetyo' },
  { id: 'OUT-YOG-MLO', name: 'Konter Malioboro Yogyakarta', code: 'YOG-MLO', city: 'Yogyakarta', address: 'Jl. Malioboro No. 34, Danurejan', phone: '0818-4433-2211', is_active: 1, manager: 'Dewi Lestari' }
];

export const MASTER_CATEGORIES = [
  { id: 'CAT-PULSA', name: 'Pulsa & Paket Data All Operator', code: 'PULSA', type: 'DIGITAL_PPOB', icon: 'zap', is_digital: true, is_active: 1, total_products: 10 },
  { id: 'CAT-SMARTPHONE', name: 'Smartphone & Gadget Baru / Second', code: 'SMARTPHONE', type: 'PHYSICAL', icon: 'smartphone', is_digital: false, is_active: 1, total_products: 8 },
  { id: 'CAT-ACC', name: 'Aksesoris, Charger & TWS', code: 'ACC', type: 'PHYSICAL', icon: 'headphones', is_digital: false, is_active: 1, total_products: 8 },
  { id: 'CAT-SPAREPART', name: 'Sparepart LCD & Baterai Original', code: 'SPAREPART', type: 'PHYSICAL', icon: 'cpu', is_digital: false, is_active: 1, total_products: 6 },
  { id: 'CAT-SERVICE', name: 'Jasa Servis & Software Flash', code: 'SERVICE', type: 'FINANCIAL_SERVICE', icon: 'tool', is_digital: true, is_active: 1, total_products: 6 },
  { id: 'CAT-EMONEY', name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', code: 'EMONEY', type: 'FINANCIAL_SERVICE', icon: 'credit-card', is_digital: true, is_active: 1, total_products: 6 }
];

export const MASTER_PRODUCTS = [
  // PULSA & PAKET DATA (10 Item)
  { id: 'PRD-001', sku: 'SKU-PLS-001', barcode: '8991001001', name: 'Telkomsel Data Max 35GB (30 Hari)', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 78000, selling_price: 85000, base_price: 85000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'Telkomsel', image: 'https://images.unsplash.com/photo-1563770660941-20978e870e26?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-002', sku: 'SKU-PLS-002', barcode: '8991001002', name: 'Indosat Freedom Internet 50GB + Nelpon', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 92000, selling_price: 100000, base_price: 100000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'Indosat Ooredoo', image: 'https://images.unsplash.com/photo-1616469829941-c7200edec809?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-003', sku: 'SKU-PLS-003', barcode: '8991001003', name: 'XL Xtra Combo Flex 40GB Unlimited Youtube', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 84000, selling_price: 90000, base_price: 90000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'XL Axiata', image: 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-004', sku: 'SKU-PLS-004', barcode: '8991001004', name: 'Pulsa Reguler All Operator Rp 100.000', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 98500, selling_price: 102000, base_price: 102000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'All Operator', image: 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-005', sku: 'SKU-PLS-005', barcode: '8991001005', name: 'Pulsa Reguler All Operator Rp 50.000', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 49500, selling_price: 52000, base_price: 52000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'All Operator', image: 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-006', sku: 'SKU-PLS-006', barcode: '8991001006', name: 'Smartfren Kuota Nonstop 60GB 30 Hari', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 90000, selling_price: 98000, base_price: 98000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'Smartfren', image: 'https://images.unsplash.com/photo-1563770660941-20978e870e26?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-007', sku: 'SKU-PLS-007', barcode: '8991001007', name: 'Tri (3) Happy Kuota 52GB 30 Hari', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 72000, selling_price: 78000, base_price: 78000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'Tri', image: 'https://images.unsplash.com/photo-1616469829941-c7200edec809?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-008', sku: 'SKU-PLS-008', barcode: '8991001008', name: 'Token Listrik PLN Prabayar Rp 100.000', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 100500, selling_price: 103000, base_price: 103000, admin_fee: 0, stock: 999, unit: 'Token', brand: 'PLN Persero', image: 'https://images.unsplash.com/photo-1473341304170-971dccb5ac1e?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-009', sku: 'SKU-PLS-009', barcode: '8991001009', name: 'Token Listrik PLN Prabayar Rp 200.000', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 200500, selling_price: 203000, base_price: 203000, admin_fee: 0, stock: 999, unit: 'Token', brand: 'PLN Persero', image: 'https://images.unsplash.com/photo-1473341304170-971dccb5ac1e?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-010', sku: 'SKU-PLS-010', barcode: '8991001010', name: 'Voucher Game Mobile Legends 706 Diamonds', category: 'Pulsa & Paket Data All Operator', category_name: 'Pulsa & Paket Data All Operator', category_id: 'CAT-PULSA', product_type: 'DIGITAL_PPOB', cost_price: 175000, selling_price: 190000, base_price: 190000, admin_fee: 0, stock: 999, unit: 'Voucher', brand: 'Moonton', image: 'https://images.unsplash.com/photo-1542751371-adc38448a05e?w=300&auto=format&fit=crop&q=80' },

  // SMARTPHONE & GADGET (8 Item)
  { id: 'PRD-011', sku: 'SKU-SMT-001', barcode: '8992001001', name: 'Samsung Galaxy A55 5G (8/256GB) Awesome Navy', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 5200000, selling_price: 5999000, base_price: 5999000, admin_fee: 0, stock: 14, unit: 'Unit', brand: 'Samsung', image: 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-012', sku: 'SKU-SMT-002', barcode: '8992001002', name: 'iPhone 15 128GB Black Resmi iBox Garansi 1 Thn', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 13200000, selling_price: 14499000, base_price: 14499000, admin_fee: 0, stock: 8, unit: 'Unit', brand: 'Apple', image: 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-013', sku: 'SKU-SMT-003', barcode: '8992001003', name: 'Xiaomi Redmi Note 13 Pro (8/256GB) Midnight Black', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 3200000, selling_price: 3799000, base_price: 3799000, admin_fee: 0, stock: 22, unit: 'Unit', brand: 'Xiaomi', image: 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-014', sku: 'SKU-SMT-004', barcode: '8992001004', name: 'Infinix GT 20 Pro 5G Cyber Mecha (12/256GB)', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 3600000, selling_price: 4199000, base_price: 4199000, admin_fee: 0, stock: 18, unit: 'Unit', brand: 'Infinix', image: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-015', sku: 'SKU-SMT-005', barcode: '8992001005', name: 'Oppo Reno 11 5G (8/256GB) Wave Green', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 4900000, selling_price: 5499000, base_price: 5499000, admin_fee: 0, stock: 11, unit: 'Unit', brand: 'Oppo', image: 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-016', sku: 'SKU-SMT-006', barcode: '8992001006', name: 'Vivo V30e 5G (8/256GB) Velvet Red', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 4200000, selling_price: 4799000, base_price: 4799000, admin_fee: 0, stock: 15, unit: 'Unit', brand: 'Vivo', image: 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-017', sku: 'SKU-SMT-007', barcode: '8992001007', name: 'Realme 12+ 5G (8/256GB) Pioneer Green', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 3750000, selling_price: 4299000, base_price: 4299000, admin_fee: 0, stock: 16, unit: 'Unit', brand: 'Realme', image: 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-018', sku: 'SKU-SMT-008', barcode: '8992001008', name: 'iPhone 13 128GB Midnight Second Mulus 99%', category: 'Smartphone & Gadget Baru / Second', category_name: 'Smartphone & Gadget Baru / Second', category_id: 'CAT-SMARTPHONE', product_type: 'GADGET_UNIT', cost_price: 7800000, selling_price: 8650000, base_price: 8650000, admin_fee: 0, stock: 5, unit: 'Unit', brand: 'Apple', image: 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=300&auto=format&fit=crop&q=80' },

  // AKSESORIS & CHARGER & TWS (8 Item)
  { id: 'PRD-019', sku: 'SKU-ACC-001', barcode: '8993001001', name: 'Anker PowerPort 65W GaN Fast Charger 3-Port', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 260000, selling_price: 350000, base_price: 350000, admin_fee: 0, stock: 45, unit: 'Pcs', brand: 'Anker', image: 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-020', sku: 'SKU-ACC-002', barcode: '8993001002', name: 'Baseus TWS Bowie M2+ Active Noise Cancelling', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 285000, selling_price: 399000, base_price: 399000, admin_fee: 0, stock: 32, unit: 'Pcs', brand: 'Baseus', image: 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-021', sku: 'SKU-ACC-003', barcode: '8993001003', name: 'Kabel Data Type-C to Type-C 100W Braided 1.2m', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 35000, selling_price: 65000, base_price: 65000, admin_fee: 0, stock: 110, unit: 'Pcs', brand: 'Ugreen', image: 'https://images.unsplash.com/photo-1541689592655-f5f52825a3b8?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-022', sku: 'SKU-ACC-004', barcode: '8993001004', name: 'Tempered Glass Privacy 9D Anti-Spy All Type', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 15000, selling_price: 45000, base_price: 45000, admin_fee: 0, stock: 250, unit: 'Pcs', brand: 'Kingkong Glass', image: 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-023', sku: 'SKU-ACC-005', barcode: '8993001005', name: 'Powerbank Vention 20.000mAh 22.5W QC 3.0 PD', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 185000, selling_price: 249000, base_price: 249000, admin_fee: 0, stock: 40, unit: 'Pcs', brand: 'Vention', image: 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-024', sku: 'SKU-ACC-006', barcode: '8993001006', name: 'Headset Gaming Rexus Vonix F30 RGB 7.1', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 160000, selling_price: 215000, base_price: 215000, admin_fee: 0, stock: 25, unit: 'Pcs', brand: 'Rexus', image: 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-025', sku: 'SKU-ACC-007', barcode: '8993001007', name: 'Holder HP Motor Waterproof Full Metal CNC', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 55000, selling_price: 95000, base_price: 95000, admin_fee: 0, stock: 65, unit: 'Pcs', brand: 'Motowolf', image: 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-026', sku: 'SKU-ACC-008', barcode: '8993001008', name: 'Casing Magnetic Magsafe Silicone iPhone & Samsung', category: 'Aksesoris, Charger & TWS', category_name: 'Aksesoris, Charger & TWS', category_id: 'CAT-ACC', product_type: 'ACCESSORY', cost_price: 30000, selling_price: 75000, base_price: 75000, admin_fee: 0, stock: 120, unit: 'Pcs', brand: 'CasePro', image: 'https://images.unsplash.com/photo-1601784551446-20c9e07cdbdb?w=300&auto=format&fit=crop&q=80' },

  // SPAREPART & JASA SERVIS (6 Item)
  { id: 'PRD-027', sku: 'SKU-SRV-001', barcode: '8994001001', name: 'Ganti LCD OLED iPhone 11/12/13 Original IC Copy', category: 'Sparepart LCD & Baterai Original', category_name: 'Sparepart LCD & Baterai Original', category_id: 'CAT-SPAREPART', product_type: 'PHYSICAL', cost_price: 450000, selling_price: 750000, base_price: 750000, admin_fee: 0, stock: 50, unit: 'Unit', brand: 'Service Lab', image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-028', sku: 'SKU-SRV-002', barcode: '8994001002', name: 'Ganti Baterai Original Xiaomi/Samsung High Capacity', category: 'Sparepart LCD & Baterai Original', category_name: 'Sparepart LCD & Baterai Original', category_id: 'CAT-SPAREPART', product_type: 'PHYSICAL', cost_price: 120000, selling_price: 250000, base_price: 250000, admin_fee: 0, stock: 40, unit: 'Unit', brand: 'Service Lab', image: 'https://images.unsplash.com/photo-1609743522653-52354461eb27?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-029', sku: 'SKU-SRV-003', barcode: '8994001003', name: 'Jasa Flash / Bypass Akun / Unlock Bootloader HP', category: 'Jasa Servis & Software Flash', category_name: 'Jasa Servis & Software Flash', category_id: 'CAT-SERVICE', product_type: 'FINANCIAL_SERVICE', cost_price: 30000, selling_price: 150000, base_price: 150000, admin_fee: 0, stock: 999, unit: 'Jasa', brand: 'Software Tool', image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-030', sku: 'SKU-SRV-004', barcode: '8994001004', name: 'Ganti Flexible Charging Port Type-C / Lightning', category: 'Sparepart LCD & Baterai Original', category_name: 'Sparepart LCD & Baterai Original', category_id: 'CAT-SPAREPART', product_type: 'PHYSICAL', cost_price: 45000, selling_price: 125000, base_price: 125000, admin_fee: 0, stock: 30, unit: 'Unit', brand: 'Sparepart Pro', image: 'https://images.unsplash.com/photo-1609743522653-52354461eb27?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-031', sku: 'SKU-SRV-005', barcode: '8994001005', name: 'Ganti Kaca Kamera Belakang HP Original Safir', category: 'Sparepart LCD & Baterai Original', category_name: 'Sparepart LCD & Baterai Original', category_id: 'CAT-SPAREPART', product_type: 'PHYSICAL', cost_price: 25000, selling_price: 85000, base_price: 85000, admin_fee: 0, stock: 55, unit: 'Unit', brand: 'Sparepart Pro', image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-032', sku: 'SKU-SRV-006', barcode: '8994001006', name: 'Servis Mesin HP Mati Total (IC Power / Reball CPU)', category: 'Jasa Servis & Software Flash', category_name: 'Jasa Servis & Software Flash', category_id: 'CAT-SERVICE', product_type: 'FINANCIAL_SERVICE', cost_price: 200000, selling_price: 450000, base_price: 450000, admin_fee: 0, stock: 20, unit: 'Jasa', brand: 'Service Lab', image: 'https://images.unsplash.com/photo-1581092160607-ee22621dd758?w=300&auto=format&fit=crop&q=80' },

  // TOPUP E-MONEY & LAYANAN PERBANKAN (6 Item)
  { id: 'PRD-033', sku: 'SKU-EMN-001', barcode: '8995001001', name: 'Top Up Saldo DANA Rp 200.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 200500, selling_price: 203000, base_price: 203000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'DANA ID', image: 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-034', sku: 'SKU-EMN-002', barcode: '8995001002', name: 'Top Up Saldo GoPay Driver / Customer Rp 100.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 100500, selling_price: 102500, base_price: 102500, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'GoPay', image: 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-035', sku: 'SKU-EMN-003', barcode: '8995001003', name: 'Top Up Saldo OVO Cash Rp 100.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 100500, selling_price: 102500, base_price: 102500, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'OVO', image: 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-036', sku: 'SKU-EMN-004', barcode: '8995001004', name: 'Top Up Saldo ShopeePay Rp 200.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 200500, selling_price: 203000, base_price: 203000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'Shopee', image: 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-037', sku: 'SKU-EMN-005', barcode: '8995001005', name: 'Jasa Transfer Bank Online Real-Time Rp 1.000.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 1000000, selling_price: 1008000, base_price: 1008000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'BI-Fast Network', image: 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?w=300&auto=format&fit=crop&q=80' },
  { id: 'PRD-038', sku: 'SKU-EMN-006', barcode: '8995001006', name: 'Jasa Tarik Tunai Bank / Kartu ATM Rp 500.000', category: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_name: 'Topup E-Money (Dana, Gopay, Ovo, Shopee)', category_id: 'CAT-EMONEY', product_type: 'FINANCIAL_SERVICE', cost_price: 500000, selling_price: 505000, base_price: 505000, admin_fee: 0, stock: 999, unit: 'Transaksi', brand: 'EDC Bank Mandiri/BCA', image: 'https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=300&auto=format&fit=crop&q=80' }
];

export const MASTER_USERS = [
  { id: 'USR-01', username: 'owner_master', full_name: 'WNN Nurrahmansyah', name: 'WNN Nurrahmansyah', email: 'WNNurrahmansyah21@gmail.com', role: 'SUPER_ADMIN_MASTER', role_name: '👑 Super Admin / Owner', outlet_id: 'OUT-JKT-PST', outlet_name: 'Konter Roxy Mas Jakarta Pusat (HQ)', is_active: 1 },
  { id: 'USR-02', username: 'manager_dago', full_name: 'Rian Hidayat', name: 'Rian Hidayat', email: 'rian.manager@cybernova.dev', role: 'OUTLET_MANAGER', role_name: '👔 Kepala Cabang (Manager)', outlet_id: 'OUT-BDG-DGO', outlet_name: 'Konter Simpang Dago Bandung', is_active: 1 },
  { id: 'USR-03', username: 'head_cashier', full_name: 'Siti Rahmawati', name: 'Siti Rahmawati', email: 'siti.headcashier@cybernova.dev', role: 'HEAD_CASHIER', role_name: '⭐ Kasir Senior / Koordinator', outlet_id: 'OUT-JKT-PST', outlet_name: 'Konter Roxy Mas Jakarta Pusat (HQ)', is_active: 1 },
  { id: 'USR-04', username: 'kasir_shift1', full_name: 'Budi Santoso', name: 'Budi Santoso', email: 'budi.kasir@cybernova.dev', role: 'CASHIER', role_name: '🛒 Kasir Pelaksana Shift', outlet_id: 'OUT-JKT-PST', outlet_name: 'Konter Roxy Mas Jakarta Pusat (HQ)', is_active: 1 },
  { id: 'USR-05', username: 'teknisi_hp', full_name: 'Ahmad Fauzi', name: 'Ahmad Fauzi', email: 'ahmad.teknisi@cybernova.dev', role: 'TECHNICIAN', role_name: '🔧 Teknisi Servis HP', outlet_id: 'OUT-SBY-BRT', outlet_name: 'Konter Mayjen Sungkono Surabaya', is_active: 1 },
  { id: 'USR-06', username: 'auditor_keuangan', full_name: 'Dewi Lestari', name: 'Dewi Lestari', email: 'dewi.auditor@cybernova.dev', role: 'ACCOUNTANT', role_name: '📊 Auditor & Akuntan Keuangan', outlet_id: 'OUT-JKT-PST', outlet_name: 'Konter Roxy Mas Jakarta Pusat (HQ)', is_active: 1 }
];

export const MASTER_JOURNALS = [
  { id: 'JRN-001', journal_number: 'JRN/20260828/001', reference_type: 'POS_CHECKOUT', account_name: 'Kas Laci Konter Roxy (IDR)', debit: 175000, credit: 0, memo: 'Penerimaan Penjualan Paket Data #INV/001', created_at: new Date(Date.now() - 3600000 * 2).toISOString() },
  { id: 'JRN-002', journal_number: 'JRN/20260828/002', reference_type: 'POS_CHECKOUT', account_name: 'Pendapatan Penjualan Retail', debit: 0, credit: 175000, memo: 'HPP & Laba Penjualan Paket Data', created_at: new Date(Date.now() - 3600000 * 2).toISOString() },
  { id: 'JRN-003', journal_number: 'JRN/20260828/003', reference_type: 'POS_CHECKOUT', account_name: 'Kas Laci Konter Roxy (IDR)', debit: 6044000, credit: 0, memo: 'Penjualan Samsung A55 5G + TG #INV/002', created_at: new Date(Date.now() - 3600000).toISOString() },
  { id: 'JRN-004', journal_number: 'JRN/20260828/004', reference_type: 'POS_CHECKOUT', account_name: 'Persediaan Barang Dagang', debit: 0, credit: 5215000, memo: 'Pengurangan Stok Fisik HP & Aksesoris', created_at: new Date(Date.now() - 3600000).toISOString() },
  { id: 'JRN-005', journal_number: 'JRN/20260828/005', reference_type: 'SUPPLIER_INVOICE', account_name: 'Persediaan Sparepart LCD & Baterai', debit: 3500000, credit: 0, memo: 'Kulakan Sparepart Original Supplier JKT', created_at: new Date(Date.now() - 3600000 * 5).toISOString() },
  { id: 'JRN-006', journal_number: 'JRN/20260828/006', reference_type: 'SUPPLIER_INVOICE', account_name: 'Rekening Bank BCA Operasional', debit: 0, credit: 3500000, memo: 'Pembayaran Transfer Supplier Sparepart', created_at: new Date(Date.now() - 3600000 * 5).toISOString() }
];

export const ROLE_DEFINITIONS = [
  {
    role_code: 'SUPER_ADMIN_MASTER',
    role_name: '👑 Super Admin / Owner',
    badge_color: 'bg-rose-600 text-white',
    icon: '👑',
    description: 'Akses tanpa batas ke seluruh modul POS kasir, manajemen multi-cabang, inventaris, audit laba rugi, dan konfigurasi RBAC.',
    allowed_routes: ['/pos', '/transactions', '/inventory', '/categories', '/stock', '/outlets', '/users', '/rbac', '/profile', '/analytics/outlets', '/analytics/products', '/finance/journals', '/finance/reports', '/audit-logs', '/master-control']
  },
  {
    role_code: 'OUTLET_MANAGER',
    role_name: '👔 Kepala Cabang (Manager)',
    badge_color: 'bg-blue-600 text-white',
    icon: '👔',
    description: 'Mengelola operasional kasir cabang, persetujuan diskon, mutasi stok antar cabang, dan laporan omzet harian outlet.',
    allowed_routes: ['/pos', '/transactions', '/inventory', '/categories', '/stock', '/outlets', '/analytics/outlets', '/analytics/products', '/finance/reports', '/profile']
  },
  {
    role_code: 'HEAD_CASHIER',
    role_name: '⭐ Kasir Senior / Koordinator Shift',
    badge_color: 'bg-cyan-600 text-slate-950 font-bold',
    icon: '⭐',
    description: 'Akses transaksi kasir cepat, reprint invoice pelanggan, pembatalan struk (VOID), dan stok etalase.',
    allowed_routes: ['/pos', '/transactions', '/inventory', '/stock', '/profile']
  },
  {
    role_code: 'CASHIER',
    role_name: '🛒 Kasir Pelaksana Shift',
    badge_color: 'bg-emerald-600 text-white',
    icon: '🛒',
    description: 'Fokus melayani transaksi penjualan kasir, scan barcode, cetak struk, dan riwayat pesanan hari ini.',
    allowed_routes: ['/pos', '/transactions', '/profile']
  },
  {
    role_code: 'TECHNICIAN',
    role_name: '🔧 Teknisi Servis HP',
    badge_color: 'bg-amber-600 text-white',
    icon: '🔧',
    description: 'Mencatat penerimaan unit servis, status pengerjaan suku cadang LCD/Baterai, biaya jasa, dan riwayat garansi.',
    allowed_routes: ['/pos', '/inventory', '/stock', '/profile']
  },
  {
    role_code: 'ACCOUNTANT',
    role_name: '📊 Auditor & Akuntan Keuangan',
    badge_color: 'bg-purple-600 text-white',
    icon: '📊',
    description: 'Melihat buku jurnal kas masuk/keluar, neraca laba rugi, log audit mutasi tanpa hak merubah/menghapus data.',
    allowed_routes: ['/transactions', '/inventory', '/finance/journals', '/finance/reports', '/audit-logs', '/profile']
  }
];

export const MASTER_ORDERS = [
  {
    "order_id": "TRX-20260801-001",
    "invoice_number": "INV/20260801/JKT-PST/5298",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Budi Santoso",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08159417488",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260816-002",
    "invoice_number": "INV/20260816/JKT-PST/7201",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Budi Santoso",
    "customer_name": "Joko Widodo",
    "customer_phone": "08136190469",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 15000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-16T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260828-003",
    "invoice_number": "INV/20260828/JKT-PST/3793",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08110838110",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-28T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-004",
    "invoice_number": "INV/20260803/JKT-PST/7406",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Budi Santoso",
    "customer_name": "Joko Widodo",
    "customer_phone": "08124364661",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-005",
    "invoice_number": "INV/20260814/JKT-PST/1558",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08157678803",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 50000,
    "change_due": 5000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-006",
    "invoice_number": "INV/20260801/JKT-PST/6317",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08162530689",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T01:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-007",
    "invoice_number": "INV/20260805/JKT-PST/3067",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08149026818",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 48000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260810-008",
    "invoice_number": "INV/20260810/JKT-PST/4740",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Dian Sastro",
    "customer_phone": "08129140269",
    "grand_total": 104000,
    "subtotal": 104000,
    "total_admin": 0,
    "total_paid": 104000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-10T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 2,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 104000
      }
    ]
  },
  {
    "order_id": "TRX-20260823-009",
    "invoice_number": "INV/20260823/JKT-PST/5976",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Bambang Tri",
    "customer_phone": "08187832863",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260821-010",
    "invoice_number": "INV/20260821/JKT-PST/4484",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Budi Santoso",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08184101209",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 50000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-21T20:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-011",
    "invoice_number": "INV/20260814/JKT-PST/9339",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08193456074",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260804-012",
    "invoice_number": "INV/20260804/JKT-PST/7194",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08168464813",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-013",
    "invoice_number": "INV/20260814/JKT-PST/6912",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08155001653",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T20:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-014",
    "invoice_number": "INV/20260803/JKT-PST/4948",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Dian Sastro",
    "customer_phone": "08149907211",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 203000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-015",
    "invoice_number": "INV/20260809/JKT-PST/5066",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08112759835",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-016",
    "invoice_number": "INV/20260803/JKT-PST/3335",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08139932952",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 399000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T10:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-017",
    "invoice_number": "INV/20260822/JKT-PST/2360",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08155331435",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-018",
    "invoice_number": "INV/20260803/JKT-PST/3072",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08173028295",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-019",
    "invoice_number": "INV/20260801/JKT-PST/6540",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08189847416",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 399000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T16:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-020",
    "invoice_number": "INV/20260813/JKT-PST/2988",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Citra Kirana",
    "customer_phone": "08174955789",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14500000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T10:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-021",
    "invoice_number": "INV/20260805/JKT-PST/4949",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Citra Kirana",
    "customer_phone": "08166897966",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 399000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260802-022",
    "invoice_number": "INV/20260802/JKT-PST/8085",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Dian Sastro",
    "customer_phone": "08155649725",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-02T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260810-023",
    "invoice_number": "INV/20260810/JKT-PST/3782",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Joko Widodo",
    "customer_phone": "08180054534",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-10T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 2,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-024",
    "invoice_number": "INV/20260826/JKT-PST/2549",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Budi Santoso",
    "customer_name": "Citra Kirana",
    "customer_phone": "08154006729",
    "grand_total": 103000,
    "subtotal": 103000,
    "total_admin": 0,
    "total_paid": 103000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T01:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-008",
        "sku": "SKU-PLS-008",
        "name": "Token Listrik PLN Prabayar Rp 100.000",
        "qty": 1,
        "price": 103000,
        "admin_fee": 0,
        "line_total": 103000
      }
    ]
  },
  {
    "order_id": "TRX-20260817-025",
    "invoice_number": "INV/20260817/JKT-PST/6688",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Citra Kirana",
    "customer_phone": "08166580855",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-17T04:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-026",
    "invoice_number": "INV/20260825/JKT-PST/5286",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Citra Kirana",
    "customer_phone": "08192283637",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260807-027",
    "invoice_number": "INV/20260807/JKT-PST/2879",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Bambang Tri",
    "customer_phone": "08167440287",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-07T03:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260824-028",
    "invoice_number": "INV/20260824/JKT-PST/9141",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Joko Widodo",
    "customer_phone": "08128148233",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-24T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-029",
    "invoice_number": "INV/20260814/JKT-PST/6836",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08138558513",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260805-030",
    "invoice_number": "INV/20260805/JKT-PST/5997",
    "outlet_id": "OUT-JKT-PST",
    "outlet_code": "JKT-PST",
    "outlet_name": "Konter Roxy Mas Jakarta Pusat (HQ)",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Bambang Tri",
    "customer_phone": "08192447150",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T21:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-031",
    "invoice_number": "INV/20260813/BDG-DGO/3259",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08146270881",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260810-032",
    "invoice_number": "INV/20260810/BDG-DGO/9307",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08185460343",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-10T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260729-033",
    "invoice_number": "INV/20260729/BDG-DGO/7285",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08188728495",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-29T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-034",
    "invoice_number": "INV/20260804/BDG-DGO/9576",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Bambang Tri",
    "customer_phone": "08180049902",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 399000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T02:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-035",
    "invoice_number": "INV/20260814/BDG-DGO/1290",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Citra Kirana",
    "customer_phone": "08170684666",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 50000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-036",
    "invoice_number": "INV/20260803/BDG-DGO/2757",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08177219594",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 102000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260823-037",
    "invoice_number": "INV/20260823/BDG-DGO/6509",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Indah Permata",
    "customer_phone": "08188951388",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 203000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-038",
    "invoice_number": "INV/20260825/BDG-DGO/1654",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08147769575",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260731-039",
    "invoice_number": "INV/20260731/BDG-DGO/3122",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08156577119",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14500000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-31T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260817-040",
    "invoice_number": "INV/20260817/BDG-DGO/9731",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Dian Sastro",
    "customer_phone": "08173485683",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-17T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-041",
    "invoice_number": "INV/20260805/BDG-DGO/1948",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Indah Permata",
    "customer_phone": "08113463116",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T01:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-042",
    "invoice_number": "INV/20260803/BDG-DGO/7730",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08148210949",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260817-043",
    "invoice_number": "INV/20260817/BDG-DGO/9941",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08113402228",
    "grand_total": 180000,
    "subtotal": 180000,
    "total_admin": 0,
    "total_paid": 180000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-17T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 2,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 180000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-044",
    "invoice_number": "INV/20260826/BDG-DGO/7972",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08181780828",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 10000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 2,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260808-045",
    "invoice_number": "INV/20260808/BDG-DGO/3075",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Indah Permata",
    "customer_phone": "08119753127",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 85000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-08T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-046",
    "invoice_number": "INV/20260812/BDG-DGO/9191",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08120604994",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-047",
    "invoice_number": "INV/20260822/BDG-DGO/5081",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08192950607",
    "grand_total": 65000,
    "subtotal": 65000,
    "total_admin": 0,
    "total_paid": 65000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-021",
        "sku": "SKU-ACC-003",
        "name": "Kabel Data Type-C to Type-C 100W Braided",
        "qty": 1,
        "price": 65000,
        "admin_fee": 0,
        "line_total": 65000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-048",
    "invoice_number": "INV/20260804/BDG-DGO/7068",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08143673424",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 6000000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T10:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-049",
    "invoice_number": "INV/20260805/BDG-DGO/2309",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08151339876",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260828-050",
    "invoice_number": "INV/20260828/BDG-DGO/9951",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08191125898",
    "grand_total": 170000,
    "subtotal": 170000,
    "total_admin": 0,
    "total_paid": 170000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-28T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 2,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 170000
      }
    ]
  },
  {
    "order_id": "TRX-20260730-051",
    "invoice_number": "INV/20260730/BDG-DGO/2645",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08123095163",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-30T02:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260823-052",
    "invoice_number": "INV/20260823/BDG-DGO/3662",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08139335293",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 48000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T21:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260824-053",
    "invoice_number": "INV/20260824/BDG-DGO/5283",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Bambang Tri",
    "customer_phone": "08168499147",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 102000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-24T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260815-054",
    "invoice_number": "INV/20260815/BDG-DGO/8505",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08161824936",
    "grand_total": 65000,
    "subtotal": 65000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 35000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-15T06:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-021",
        "sku": "SKU-ACC-003",
        "name": "Kabel Data Type-C to Type-C 100W Braided",
        "qty": 1,
        "price": 65000,
        "admin_fee": 0,
        "line_total": 65000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-055",
    "invoice_number": "INV/20260806/BDG-DGO/8054",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Citra Kirana",
    "customer_phone": "08120443194",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 400000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-056",
    "invoice_number": "INV/20260825/BDG-DGO/2020",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08124937137",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-057",
    "invoice_number": "INV/20260814/BDG-DGO/2838",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08199534756",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 102000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T20:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-058",
    "invoice_number": "INV/20260822/BDG-DGO/4128",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08163443950",
    "grand_total": 103000,
    "subtotal": 103000,
    "total_admin": 0,
    "total_paid": 103000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T18:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-008",
        "sku": "SKU-PLS-008",
        "name": "Token Listrik PLN Prabayar Rp 100.000",
        "qty": 1,
        "price": 103000,
        "admin_fee": 0,
        "line_total": 103000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-059",
    "invoice_number": "INV/20260809/BDG-DGO/5403",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Bambang Tri",
    "customer_phone": "08190433611",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260824-060",
    "invoice_number": "INV/20260824/BDG-DGO/8398",
    "outlet_id": "OUT-BDG-DGO",
    "outlet_code": "BDG-DGO",
    "outlet_name": "Konter Simpang Dago Bandung",
    "cashier_name": "Budi Santoso",
    "customer_name": "Joko Widodo",
    "customer_phone": "08185653356",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 399000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-24T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-061",
    "invoice_number": "INV/20260806/SBY-BRT/8886",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Joko Widodo",
    "customer_phone": "08118350614",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T01:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260828-062",
    "invoice_number": "INV/20260828/SBY-BRT/5247",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Dian Sastro",
    "customer_phone": "08138953030",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 15000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-28T16:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260802-063",
    "invoice_number": "INV/20260802/SBY-BRT/6158",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Indah Permata",
    "customer_phone": "08148542523",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-02T22:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260821-064",
    "invoice_number": "INV/20260821/SBY-BRT/2902",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Bambang Tri",
    "customer_phone": "08170419509",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-21T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260822-065",
    "invoice_number": "INV/20260822/SBY-BRT/6778",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08161532943",
    "grand_total": 65000,
    "subtotal": 65000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 35000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-021",
        "sku": "SKU-ACC-003",
        "name": "Kabel Data Type-C to Type-C 100W Braided",
        "qty": 1,
        "price": 65000,
        "admin_fee": 0,
        "line_total": 65000
      }
    ]
  },
  {
    "order_id": "TRX-20260821-066",
    "invoice_number": "INV/20260821/SBY-BRT/9312",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Citra Kirana",
    "customer_phone": "08176151865",
    "grand_total": 52000,
    "subtotal": 52000,
    "total_admin": 0,
    "total_paid": 52000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-21T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 1,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 52000
      }
    ]
  },
  {
    "order_id": "TRX-20260729-067",
    "invoice_number": "INV/20260729/SBY-BRT/5610",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Indah Permata",
    "customer_phone": "08112831724",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-29T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-068",
    "invoice_number": "INV/20260806/SBY-BRT/8507",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Indah Permata",
    "customer_phone": "08158170546",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260820-069",
    "invoice_number": "INV/20260820/SBY-BRT/3666",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08136594226",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-20T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-070",
    "invoice_number": "INV/20260825/SBY-BRT/6713",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08142961735",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T18:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-071",
    "invoice_number": "INV/20260801/SBY-BRT/9101",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08141585143",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260805-072",
    "invoice_number": "INV/20260805/SBY-BRT/7970",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Joko Widodo",
    "customer_phone": "08179044080",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 400000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-073",
    "invoice_number": "INV/20260801/SBY-BRT/5059",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Indah Permata",
    "customer_phone": "08161635120",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-074",
    "invoice_number": "INV/20260809/SBY-BRT/4599",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Bambang Tri",
    "customer_phone": "08163790588",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 6000000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-075",
    "invoice_number": "INV/20260825/SBY-BRT/3154",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Joko Widodo",
    "customer_phone": "08163346403",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 50000,
    "change_due": 5000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T01:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-076",
    "invoice_number": "INV/20260812/SBY-BRT/7407",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08139137271",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-077",
    "invoice_number": "INV/20260809/SBY-BRT/7053",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Joko Widodo",
    "customer_phone": "08189059211",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260816-078",
    "invoice_number": "INV/20260816/SBY-BRT/5234",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08121991487",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-16T03:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-079",
    "invoice_number": "INV/20260801/SBY-BRT/5576",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08186751267",
    "grand_total": 52000,
    "subtotal": 52000,
    "total_admin": 0,
    "total_paid": 52000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 1,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 52000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-080",
    "invoice_number": "INV/20260803/SBY-BRT/8599",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08119643116",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 85000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-081",
    "invoice_number": "INV/20260813/SBY-BRT/4919",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Indah Permata",
    "customer_phone": "08158286364",
    "grand_total": 52000,
    "subtotal": 52000,
    "total_admin": 0,
    "total_paid": 52000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 1,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 52000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-082",
    "invoice_number": "INV/20260809/SBY-BRT/7731",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08155342733",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260819-083",
    "invoice_number": "INV/20260819/SBY-BRT/5766",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08151232188",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-19T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260827-084",
    "invoice_number": "INV/20260827/SBY-BRT/7563",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08141234118",
    "grand_total": 180000,
    "subtotal": 180000,
    "total_admin": 0,
    "total_paid": 180000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-27T20:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 2,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 180000
      }
    ]
  },
  {
    "order_id": "TRX-20260818-085",
    "invoice_number": "INV/20260818/SBY-BRT/1084",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08169613138",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-18T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-086",
    "invoice_number": "INV/20260801/SBY-BRT/9185",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Dian Sastro",
    "customer_phone": "08118432624",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 15000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260811-087",
    "invoice_number": "INV/20260811/SBY-BRT/4734",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08177769923",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-11T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-088",
    "invoice_number": "INV/20260825/SBY-BRT/4990",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Citra Kirana",
    "customer_phone": "08137650641",
    "grand_total": 170000,
    "subtotal": 170000,
    "total_admin": 0,
    "total_paid": 200000,
    "change_due": 30000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 2,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 170000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-089",
    "invoice_number": "INV/20260806/SBY-BRT/1036",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08173996818",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260801-090",
    "invoice_number": "INV/20260801/SBY-BRT/6485",
    "outlet_id": "OUT-SBY-BRT",
    "outlet_code": "SBY-BRT",
    "outlet_name": "Konter Mayjen Sungkono Surabaya",
    "cashier_name": "Budi Santoso",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08124573378",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 400000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-091",
    "invoice_number": "INV/20260812/SMG-SMT/7408",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Indah Permata",
    "customer_phone": "08112930788",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260731-092",
    "invoice_number": "INV/20260731/SMG-SMT/8849",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Budi Santoso",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08111847213",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-31T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260828-093",
    "invoice_number": "INV/20260828/SMG-SMT/9295",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08170011219",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14500000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-28T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260821-094",
    "invoice_number": "INV/20260821/SMG-SMT/4949",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08127203604",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-21T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-095",
    "invoice_number": "INV/20260826/SMG-SMT/1078",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08117700928",
    "grand_total": 170000,
    "subtotal": 170000,
    "total_admin": 0,
    "total_paid": 200000,
    "change_due": 30000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T18:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 2,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 170000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-096",
    "invoice_number": "INV/20260822/SMG-SMT/1152",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Bambang Tri",
    "customer_phone": "08165301871",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 6000000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-097",
    "invoice_number": "INV/20260804/SMG-SMT/8351",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Budi Santoso",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08181304965",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 1,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-098",
    "invoice_number": "INV/20260803/SMG-SMT/2662",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Dian Sastro",
    "customer_phone": "08124796936",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260731-099",
    "invoice_number": "INV/20260731/SMG-SMT/7278",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08169525033",
    "grand_total": 180000,
    "subtotal": 180000,
    "total_admin": 0,
    "total_paid": 180000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-31T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 2,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 180000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-100",
    "invoice_number": "INV/20260814/SMG-SMT/1882",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Citra Kirana",
    "customer_phone": "08173290946",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260808-101",
    "invoice_number": "INV/20260808/SMG-SMT/9346",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08139077424",
    "grand_total": 180000,
    "subtotal": 180000,
    "total_admin": 0,
    "total_paid": 180000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-08T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 2,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 180000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-102",
    "invoice_number": "INV/20260826/SMG-SMT/6909",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Indah Permata",
    "customer_phone": "08183408970",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 6000000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T06:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260819-103",
    "invoice_number": "INV/20260819/SMG-SMT/5575",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Citra Kirana",
    "customer_phone": "08180482429",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-19T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260823-104",
    "invoice_number": "INV/20260823/SMG-SMT/7464",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Budi Santoso",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08140263284",
    "grand_total": 130000,
    "subtotal": 130000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 20000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-021",
        "sku": "SKU-ACC-003",
        "name": "Kabel Data Type-C to Type-C 100W Braided",
        "qty": 2,
        "price": 65000,
        "admin_fee": 0,
        "line_total": 130000
      }
    ]
  },
  {
    "order_id": "TRX-20260823-105",
    "invoice_number": "INV/20260823/SMG-SMT/2393",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08171890659",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 203000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-106",
    "invoice_number": "INV/20260826/SMG-SMT/8139",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08177627182",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-107",
    "invoice_number": "INV/20260804/SMG-SMT/5716",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08135608762",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-108",
    "invoice_number": "INV/20260806/SMG-SMT/3029",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Indah Permata",
    "customer_phone": "08124295999",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260823-109",
    "invoice_number": "INV/20260823/SMG-SMT/8700",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08175049871",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-23T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-110",
    "invoice_number": "INV/20260804/SMG-SMT/5705",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Bambang Tri",
    "customer_phone": "08135320519",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260815-111",
    "invoice_number": "INV/20260815/SMG-SMT/2183",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08195008720",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 203000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-15T00:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260816-112",
    "invoice_number": "INV/20260816/SMG-SMT/7121",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Budi Santoso",
    "customer_name": "Citra Kirana",
    "customer_phone": "08172948736",
    "grand_total": 130000,
    "subtotal": 130000,
    "total_admin": 0,
    "total_paid": 130000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-16T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-021",
        "sku": "SKU-ACC-003",
        "name": "Kabel Data Type-C to Type-C 100W Braided",
        "qty": 2,
        "price": 65000,
        "admin_fee": 0,
        "line_total": 130000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-113",
    "invoice_number": "INV/20260822/SMG-SMT/5188",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Bambang Tri",
    "customer_phone": "08189118329",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260804-114",
    "invoice_number": "INV/20260804/SMG-SMT/5403",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Bambang Tri",
    "customer_phone": "08165164650",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-04T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260825-115",
    "invoice_number": "INV/20260825/SMG-SMT/1848",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08136083436",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 203000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-25T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260809-116",
    "invoice_number": "INV/20260809/SMG-SMT/7195",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08113053186",
    "grand_total": 170000,
    "subtotal": 170000,
    "total_admin": 0,
    "total_paid": 170000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-09T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 2,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 170000
      }
    ]
  },
  {
    "order_id": "TRX-20260806-117",
    "invoice_number": "INV/20260806/SMG-SMT/9561",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Indah Permata",
    "customer_phone": "08195129075",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-06T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-118",
    "invoice_number": "INV/20260812/SMG-SMT/2053",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08185276549",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T19:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-119",
    "invoice_number": "INV/20260812/SMG-SMT/6625",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08186796746",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 6000000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260820-120",
    "invoice_number": "INV/20260820/SMG-SMT/9089",
    "outlet_id": "OUT-SMG-SMT",
    "outlet_code": "SMG-SMT",
    "outlet_name": "Konter Simpang Lima Semarang",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Dian Sastro",
    "customer_phone": "08117216779",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-20T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-121",
    "invoice_number": "INV/20260805/YOG-MLO/7084",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08111709753",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 15000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260730-122",
    "invoice_number": "INV/20260730/YOG-MLO/4617",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08184143841",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-30T12:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260730-123",
    "invoice_number": "INV/20260730/YOG-MLO/2327",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08168094819",
    "grand_total": 85000,
    "subtotal": 85000,
    "total_admin": 0,
    "total_paid": 85000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-30T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 1,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 85000
      }
    ]
  },
  {
    "order_id": "TRX-20260816-124",
    "invoice_number": "INV/20260816/YOG-MLO/3668",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Citra Kirana",
    "customer_phone": "08118011036",
    "grand_total": 52000,
    "subtotal": 52000,
    "total_admin": 0,
    "total_paid": 52000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-16T16:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 1,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 52000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-125",
    "invoice_number": "INV/20260826/YOG-MLO/1154",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Dian Sastro",
    "customer_phone": "08127779791",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 1,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-126",
    "invoice_number": "INV/20260822/YOG-MLO/8462",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08123745930",
    "grand_total": 5999000,
    "subtotal": 5999000,
    "total_admin": 0,
    "total_paid": 5999000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T03:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-011",
        "sku": "SKU-SMT-001",
        "name": "Samsung Galaxy A55 5G (8/256GB)",
        "qty": 1,
        "price": 5999000,
        "admin_fee": 0,
        "line_total": 5999000
      }
    ]
  },
  {
    "order_id": "TRX-20260818-127",
    "invoice_number": "INV/20260818/YOG-MLO/1619",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Budi Santoso",
    "customer_name": "Citra Kirana",
    "customer_phone": "08193704791",
    "grand_total": 399000,
    "subtotal": 399000,
    "total_admin": 0,
    "total_paid": 400000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-18T11:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-020",
        "sku": "SKU-ACC-002",
        "name": "Baseus TWS Bowie M2+ Active Noise Cancelling",
        "qty": 1,
        "price": 399000,
        "admin_fee": 0,
        "line_total": 399000
      }
    ]
  },
  {
    "order_id": "TRX-20260810-128",
    "invoice_number": "INV/20260810/YOG-MLO/7874",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Joko Widodo",
    "customer_phone": "08180150616",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-10T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260822-129",
    "invoice_number": "INV/20260822/YOG-MLO/9612",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Citra Kirana",
    "customer_phone": "08132232157",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-22T07:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-130",
    "invoice_number": "INV/20260813/YOG-MLO/9403",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Joko Widodo",
    "customer_phone": "08122999775",
    "grand_total": 103000,
    "subtotal": 103000,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-008",
        "sku": "SKU-PLS-008",
        "name": "Token Listrik PLN Prabayar Rp 100.000",
        "qty": 1,
        "price": 103000,
        "admin_fee": 0,
        "line_total": 103000
      }
    ]
  },
  {
    "order_id": "TRX-20260820-131",
    "invoice_number": "INV/20260820/YOG-MLO/5134",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Budi Santoso",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08157832892",
    "grand_total": 3799000,
    "subtotal": 3799000,
    "total_admin": 0,
    "total_paid": 3799000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-20T09:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-013",
        "sku": "SKU-SMT-003",
        "name": "Xiaomi Redmi Note 13 Pro (8/256GB)",
        "qty": 1,
        "price": 3799000,
        "admin_fee": 0,
        "line_total": 3799000
      }
    ]
  },
  {
    "order_id": "TRX-20260731-132",
    "invoice_number": "INV/20260731/YOG-MLO/6876",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08129291482",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-31T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 1,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260811-133",
    "invoice_number": "INV/20260811/YOG-MLO/7807",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08162389481",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-11T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 2,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-134",
    "invoice_number": "INV/20260813/YOG-MLO/1650",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Pelanggan Umum",
    "customer_phone": "08188221940",
    "grand_total": 100000,
    "subtotal": 100000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-002",
        "sku": "SKU-PLS-002",
        "name": "Indosat Freedom Internet 50GB + Nelpon",
        "qty": 1,
        "price": 100000,
        "admin_fee": 0,
        "line_total": 100000
      }
    ]
  },
  {
    "order_id": "TRX-20260812-135",
    "invoice_number": "INV/20260812/YOG-MLO/6393",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Indah Permata",
    "customer_phone": "08176757242",
    "grand_total": 170000,
    "subtotal": 170000,
    "total_admin": 0,
    "total_paid": 170000,
    "change_due": 0,
    "payment_method": "QRIS",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-12T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-001",
        "sku": "SKU-PLS-001",
        "name": "Telkomsel Data Max 35GB (30 Hari)",
        "qty": 2,
        "price": 85000,
        "admin_fee": 0,
        "line_total": 170000
      }
    ]
  },
  {
    "order_id": "TRX-20260801-136",
    "invoice_number": "INV/20260801/YOG-MLO/7437",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Citra Kirana",
    "customer_phone": "08175004686",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14499000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-01T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260827-137",
    "invoice_number": "INV/20260827/YOG-MLO/9452",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08174551812",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 102500,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-27T03:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  },
  {
    "order_id": "TRX-20260808-138",
    "invoice_number": "INV/20260808/YOG-MLO/1747",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Joko Widodo",
    "customer_phone": "08196646745",
    "grand_total": 52000,
    "subtotal": 52000,
    "total_admin": 0,
    "total_paid": 100000,
    "change_due": 48000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-08T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-005",
        "sku": "SKU-PLS-005",
        "name": "Pulsa Reguler All Operator Rp 50.000",
        "qty": 1,
        "price": 52000,
        "admin_fee": 0,
        "line_total": 52000
      }
    ]
  },
  {
    "order_id": "TRX-20260808-139",
    "invoice_number": "INV/20260808/YOG-MLO/5719",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08118190946",
    "grand_total": 350000,
    "subtotal": 350000,
    "total_admin": 0,
    "total_paid": 350000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-08T17:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-019",
        "sku": "SKU-ACC-001",
        "name": "Anker PowerPort 65W GaN Fast Charger",
        "qty": 1,
        "price": 350000,
        "admin_fee": 0,
        "line_total": 350000
      }
    ]
  },
  {
    "order_id": "TRX-20260805-140",
    "invoice_number": "INV/20260805/YOG-MLO/4148",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Budi Santoso",
    "customer_name": "Citra Kirana",
    "customer_phone": "08186571696",
    "grand_total": 45000,
    "subtotal": 45000,
    "total_admin": 0,
    "total_paid": 45000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-05T02:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 1,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 45000
      }
    ]
  },
  {
    "order_id": "TRX-20260731-141",
    "invoice_number": "INV/20260731/YOG-MLO/4421",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08139683150",
    "grand_total": 14499000,
    "subtotal": 14499000,
    "total_admin": 0,
    "total_paid": 14500000,
    "change_due": 1000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-07-31T15:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-012",
        "sku": "SKU-SMT-002",
        "name": "iPhone 15 128GB Black Resmi iBox",
        "qty": 1,
        "price": 14499000,
        "admin_fee": 0,
        "line_total": 14499000
      }
    ]
  },
  {
    "order_id": "TRX-20260828-142",
    "invoice_number": "INV/20260828/YOG-MLO/8419",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Joko Widodo",
    "customer_phone": "08125501047",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-28T13:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-143",
    "invoice_number": "INV/20260813/YOG-MLO/7951",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08120690270",
    "grand_total": 203000,
    "subtotal": 203000,
    "total_admin": 0,
    "total_paid": 250000,
    "change_due": 47000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T08:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-033",
        "sku": "SKU-EMN-001",
        "name": "Top Up Saldo DANA Rp 200.000",
        "qty": 1,
        "price": 203000,
        "admin_fee": 0,
        "line_total": 203000
      }
    ]
  },
  {
    "order_id": "TRX-20260813-144",
    "invoice_number": "INV/20260813/YOG-MLO/2018",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Budi Santoso",
    "customer_name": "Bambang Tri",
    "customer_phone": "08185509465",
    "grand_total": 750000,
    "subtotal": 750000,
    "total_admin": 0,
    "total_paid": 750000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-13T14:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-027",
        "sku": "SKU-SRV-001",
        "name": "Ganti LCD OLED iPhone 11/12/13 Original",
        "qty": 1,
        "price": 750000,
        "admin_fee": 0,
        "line_total": 750000
      }
    ]
  },
  {
    "order_id": "TRX-20260826-145",
    "invoice_number": "INV/20260826/YOG-MLO/3781",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Budi Santoso",
    "customer_name": "Eko Prasetyo",
    "customer_phone": "08140093160",
    "grand_total": 102000,
    "subtotal": 102000,
    "total_admin": 0,
    "total_paid": 102000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-26T04:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-004",
        "sku": "SKU-PLS-004",
        "name": "Pulsa Reguler All Operator Rp 100.000",
        "qty": 1,
        "price": 102000,
        "admin_fee": 0,
        "line_total": 102000
      }
    ]
  },
  {
    "order_id": "TRX-20260810-146",
    "invoice_number": "INV/20260810/YOG-MLO/7759",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Ahmad Fauzi",
    "customer_name": "Gita Gutawa",
    "customer_phone": "08169374174",
    "grand_total": 90000,
    "subtotal": 90000,
    "total_admin": 0,
    "total_paid": 90000,
    "change_due": 0,
    "payment_method": "EDC_BCA",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-10T23:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-022",
        "sku": "SKU-ACC-004",
        "name": "Tempered Glass Privacy 9D Anti-Spy",
        "qty": 2,
        "price": 45000,
        "admin_fee": 0,
        "line_total": 90000
      }
    ]
  },
  {
    "order_id": "TRX-20260814-147",
    "invoice_number": "INV/20260814/YOG-MLO/1324",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Hendro Prasetyo",
    "customer_name": "Indah Permata",
    "customer_phone": "08149119454",
    "grand_total": 180000,
    "subtotal": 180000,
    "total_admin": 0,
    "total_paid": 180000,
    "change_due": 0,
    "payment_method": "EDC_MANDIRI",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-14T18:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-003",
        "sku": "SKU-PLS-003",
        "name": "XL Xtra Combo Flex 40GB Unlimited",
        "qty": 2,
        "price": 90000,
        "admin_fee": 0,
        "line_total": 180000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-148",
    "invoice_number": "INV/20260803/YOG-MLO/5050",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Siti Rahmawati",
    "customer_name": "Fajar Nugraha",
    "customer_phone": "08113258706",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1016000,
    "change_due": 0,
    "payment_method": "TRANSFER",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T04:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260818-149",
    "invoice_number": "INV/20260818/YOG-MLO/4725",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Rian Hidayat",
    "customer_name": "Andi Wijaya",
    "customer_phone": "08122572649",
    "grand_total": 1016000,
    "subtotal": 1008000,
    "total_admin": 8000,
    "total_paid": 1050000,
    "change_due": 34000,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-18T05:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-037",
        "sku": "SKU-EMN-005",
        "name": "Jasa Transfer Bank Online Real-Time Rp 1.000.000",
        "qty": 1,
        "price": 1008000,
        "admin_fee": 8000,
        "line_total": 1016000
      }
    ]
  },
  {
    "order_id": "TRX-20260803-150",
    "invoice_number": "INV/20260803/YOG-MLO/4824",
    "outlet_id": "OUT-YOG-MLO",
    "outlet_code": "YOG-MLO",
    "outlet_name": "Konter Malioboro Yogyakarta",
    "cashier_name": "Dewi Lestari",
    "customer_name": "Hendra Gunawan",
    "customer_phone": "08165893540",
    "grand_total": 102500,
    "subtotal": 102500,
    "total_admin": 0,
    "total_paid": 150000,
    "change_due": 47500,
    "payment_method": "CASH",
    "payment_status": "PAID",
    "status": "COMPLETED",
    "created_at": "2026-08-03T21:39:37+07:00",
    "items": [
      {
        "product_id": "PRD-034",
        "sku": "SKU-EMN-002",
        "name": "Top Up Saldo GoPay Driver / Customer Rp 100k",
        "qty": 1,
        "price": 102500,
        "admin_fee": 0,
        "line_total": 102500
      }
    ]
  }
];

// Inisialisasi Sandbox Database di LocalStorage / Memory
export function initPosSandboxData() {
  if (!localStorage.getItem('pos_sandbox_products')) {
    localStorage.setItem('pos_sandbox_products', JSON.stringify(MASTER_PRODUCTS));
  }
  if (!localStorage.getItem('pos_sandbox_categories')) {
    localStorage.setItem('pos_sandbox_categories', JSON.stringify(MASTER_CATEGORIES));
  }
  if (!localStorage.getItem('pos_sandbox_outlets')) {
    localStorage.setItem('pos_sandbox_outlets', JSON.stringify(MASTER_OUTLETS));
  }
  if (!localStorage.getItem('pos_sandbox_users')) {
    localStorage.setItem('pos_sandbox_users', JSON.stringify(MASTER_USERS));
  }
  if (!localStorage.getItem('pos_sandbox_journals')) {
    localStorage.setItem('pos_sandbox_journals', JSON.stringify(MASTER_JOURNALS));
  }
  const existingOrders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');
  if (existingOrders.length < 100) {
    localStorage.setItem('pos_sandbox_orders', JSON.stringify(MASTER_ORDERS));
  }
}

// Reset data ke default awal saat Logout
export function resetPosSandboxData() {
  localStorage.clear();
  sessionStorage.clear();
  initPosSandboxData();
}
