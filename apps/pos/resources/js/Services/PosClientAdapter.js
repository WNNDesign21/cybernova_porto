// ============================================================================
// CyberNova POS — Universal Client-Side Offline-First Mock/Real Data Adapter
// Menjamin kelancaran CRUD & Transaksi Kasir secara 100% interaktif di browser tamu
// ============================================================================

import { initPosSandboxData } from './PosSandboxData.js';

export async function apiFetch(endpoint, options = {}) {
  initPosSandboxData();
  const url = endpoint.startsWith('/') ? endpoint : `/${endpoint}`;
  const method = (options.method || 'GET').toUpperCase();
  const body = options.body ? (typeof options.body === 'string' ? JSON.parse(options.body) : options.body) : {};

  // 1. POST /api/inventory/products (CREATE & UPDATE MASTER PRODUK)
  if (url.includes('/api/inventory/products') && method === 'POST') {
    let products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');
    let isEdit = false;
    let savedProd = null;

    const existingIdx = products.findIndex(p => (body.id && p.id === body.id) || (body.sku && p.sku === body.sku));
    if (existingIdx >= 0) {
      isEdit = true;
      const prev = products[existingIdx];
      products[existingIdx] = {
        ...prev,
        ...body,
        name: body.name || prev.name,
        category: body.category || prev.category || 'Pulsa & Paket Data',
        category_name: body.category || prev.category_name || 'Pulsa & Paket Data',
        product_type: body.product_type || prev.product_type || 'DIGITAL_PPOB',
        brand: body.brand || prev.brand || 'Universal',
        cost_price: Number(body.cost_price !== undefined ? body.cost_price : prev.cost_price),
        base_price: Number(body.base_price !== undefined ? body.base_price : (body.selling_price || prev.base_price)),
        selling_price: Number(body.base_price !== undefined ? body.base_price : (body.selling_price || prev.selling_price)),
        admin_fee: Number(body.admin_fee || 0),
        image: body.image_url || prev.image || prev.image_url
      };
      savedProd = products[existingIdx];
    } else {
      savedProd = {
        id: body.id || 'PRD-' + Date.now(),
        sku: body.sku || 'SKU-' + Math.floor(1000 + Math.random() * 9000),
        barcode: body.barcode || '899' + Math.floor(1000000 + Math.random() * 9000000),
        name: body.name || 'Produk Baru',
        category: body.category || 'Aksesoris & TWS',
        category_name: body.category || 'Aksesoris & TWS',
        product_type: body.product_type || 'ACCESSORY',
        cost_price: Number(body.cost_price || 0),
        selling_price: Number(body.base_price || body.selling_price || 0),
        base_price: Number(body.base_price || body.selling_price || 0),
        admin_fee: Number(body.admin_fee || 0),
        stock: Number(body.stock || 50),
        unit: body.unit || 'PCS',
        brand: body.brand || 'Universal',
        image: body.image_url || 'https://images.unsplash.com/photo-1583863788434-e58a36330cf0?w=300&auto=format&fit=crop&q=80'
      };
      products.unshift(savedProd);
    }
    localStorage.setItem('pos_sandbox_products', JSON.stringify(products));

    // Kirim audit log CRUD ke Sentinel
    try {
      const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
      fetch('/api/sentinel/audit', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: isEdit ? 'UPDATE_PRODUCT' : 'CREATE_PRODUCT',
          model: 'Master Inventory',
          summary: `${isEdit ? 'Mengubah' : 'Menambahkan'} produk master "${savedProd.name}" (${savedProd.sku}) seharga Rp ${new Intl.NumberFormat('id-ID').format(savedProd.selling_price || savedProd.base_price)}`,
          user: u.name ? {
            id: u.id,
            name: u.name,
            email: u.email,
            role: u.role_name || u.role,
            provider: 'Google SSO Official'
          } : null,
          changes: savedProd
        })
      }).catch(() => {});
    } catch (e) {}

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        message: isEdit ? 'Produk master berhasil diperbarui.' : 'Produk master baru berhasil ditambahkan.',
        data: savedProd
      })
    };
  }

  // 2. GET /api/pos/products & /api/inventory/products
  if (url.includes('/api/pos/products') || url.includes('/api/inventory/products')) {
    const products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');
    const categories = JSON.parse(localStorage.getItem('pos_sandbox_categories') || '[]');
    const outlets = JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    const balances = [
      { account_name: 'Kasir Tunai / Laci', balance: 4500000 },
      { account_name: 'QRIS Statis BCA', balance: 12850000 },
      { account_name: 'EDC Bank Mandiri', balance: 8300000 },
      { account_name: 'Saldo Server Pulsa H2H', balance: 6420000 }
    ];
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        products: products,
        data: products,
        categories: categories,
        outlets: outlets,
        balances: balances
      })
    };
  }

  // 3. POST /api/pos/checkout
  if (url.includes('/api/pos/checkout')) {
    const orders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');
    const products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');

    const invoiceNo = 'INV/' + new Date().toISOString().slice(0,10).replace(/-/g,'') + '/KONTER/' + Math.floor(1000 + Math.random() * 9000);
    const subtotal = body.items ? body.items.reduce((s, i) => s + (i.price * i.qty), 0) : 0;
    const totalAdmin = body.items ? body.items.reduce((s, i) => s + ((i.admin_fee || 0) * i.qty), 0) : 0;
    const grandTotal = subtotal + totalAdmin;
    const changeDue = Math.max(0, (body.total_paid || grandTotal) - grandTotal);

    // Potong stok lokal produk yang dibeli
    if (body.items) {
      body.items.forEach(item => {
        const p = products.find(prod => prod.id === item.product_id || prod.sku === item.sku);
        if (p && p.stock > 0 && p.stock !== 999) {
          p.stock = Math.max(0, p.stock - item.qty);
        }
      });
      localStorage.setItem('pos_sandbox_products', JSON.stringify(products));
    }

    const newOrder = {
      order_id: 'TRX-' + Date.now(),
      invoice_number: invoiceNo,
      outlet_name: body.outlet_code || 'Konter Utama Roxy Jakarta',
      cashier_name: body.cashier_ulid || 'Kasir Aktif',
      customer_name: body.customer_name || 'Pelanggan Umum',
      customer_phone: body.customer_phone || '-',
      payment_method: body.payment_method || 'CASH',
      payment_status: 'PAID',
      status: 'COMPLETED',
      subtotal: subtotal,
      total_admin: totalAdmin,
      grand_total: grandTotal,
      total_paid: body.total_paid || grandTotal,
      change_due: changeDue,
      items: body.items || [],
      created_at: new Date().toISOString()
    };

    orders.unshift(newOrder);
    localStorage.setItem('pos_sandbox_orders', JSON.stringify(orders));

    // Kirim telemetri transaksi POS ke Sentinel Admin
    try {
      const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
      fetch('/api/sentinel/audit', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'TRANSACTION',
          model: 'Point of Sale',
          summary: `Transaksi kasir ${invoiceNo} berhasil checkout sebesar Rp ${new Intl.NumberFormat('id-ID').format(grandTotal)} (${body.payment_method})`,
          user: u.name ? {
            id: u.id,
            name: u.name,
            email: u.email,
            role: u.role_name || u.role,
            provider: 'Google SSO Official'
          } : null,
          changes: newOrder
        })
      }).catch(() => {});
    } catch(e) {}

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        invoice_number: invoiceNo,
        grand_total: grandTotal,
        change_due: changeDue,
        order: newOrder
      })
    };
  }

  // 4. GET /api/pos/orders & /api/transactions
  if (url.includes('/api/pos/orders') || url.includes('/api/transactions')) {
    const orders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: orders,
        orders: orders
      })
    };
  }

  // 5. Stock Management & Mutations
  if (url.includes('/api/pos/stock')) {
    const products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');
    const outlets = JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    const mutations = JSON.parse(localStorage.getItem('pos_sandbox_mutations') || '[]');

    if (url.includes('/mutate') && method === 'POST') {
      const p = products.find(prod => prod.sku === body.sku);
      if (p) {
        if (body.type === 'IN') {
          p.stock = (p.stock || 0) + Number(body.quantity || 0);
        } else {
          p.stock = Number(body.quantity || 0);
        }
        localStorage.setItem('pos_sandbox_products', JSON.stringify(products));
      }

      const mutEntry = {
        id: 'MUT-' + Date.now(),
        type: body.type,
        sku: body.sku,
        product_name: p ? p.name : body.sku,
        outlet_code: body.outlet_code,
        quantity: body.quantity,
        notes: body.notes,
        created_at: new Date().toISOString()
      };
      mutations.unshift(mutEntry);
      localStorage.setItem('pos_sandbox_mutations', JSON.stringify(mutations));

      return {
        ok: true,
        json: async () => ({
          success: true,
          status: 'success',
          message: `Mutasi ${body.type === 'IN' ? 'Barang Masuk' : 'Stock Opname'} ${body.sku} berhasil dicatat.`,
          data: mutEntry
        })
      };
    }

    const mappedStock = products.map(p => ({
      ...p,
      product_name: p.name,
      current_stock: p.stock !== undefined ? p.stock : 50,
      cost_price: p.cost_price || p.cost || 0,
      base_price: p.base_price || p.selling_price || 0,
      min_stock: p.min_stock || 10,
      unit: (p.unit === 'Voucher' || p.unit === 'Transaksi' || p.unit === 'Token') ? 'Stok' : (p.unit || 'PCS'),
      outlet_name: 'Semua Cabang (Konsolidasi)'
    }));

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        stock: mappedStock,
        data: mappedStock,
        outlets: outlets,
        mutations: mutations
      })
    };
  }

  // 6. Master Categories
  if (url.includes('/api/categories')) {
    let cats = JSON.parse(localStorage.getItem('pos_sandbox_categories') || '[]');
    const products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');
    
    // Pastikan setiap kategori selalu memiliki tipe dan jumlah produk terkini
    cats = cats.map(c => {
      let catType = c.type;
      if (!catType) {
        if (c.code === 'PULSA' || c.name.includes('Pulsa') || c.name.includes('Token')) catType = 'DIGITAL_PPOB';
        else if (c.code === 'SMARTPHONE' || c.code === 'ACC' || c.code === 'SPAREPART' || c.name.includes('Smartphone') || c.name.includes('Aksesoris') || c.name.includes('Sparepart')) catType = 'PHYSICAL';
        else catType = 'FINANCIAL_SERVICE';
      }
      
      const count = products.filter(p => 
        p.category_id === c.id || 
        p.category === c.name || 
        p.category_name === c.name ||
        (p.category && p.category.toLowerCase().includes(c.code.toLowerCase()))
      ).length;

      return {
        ...c,
        type: catType,
        total_products: count || c.total_products || 0,
        is_active: c.is_active !== undefined ? c.is_active : 1
      };
    });

    if (method === 'POST') {
      const existingIdx = cats.findIndex(c => c.id === body.id || c.code === body.code);
      if (existingIdx >= 0) {
        cats[existingIdx] = { ...cats[existingIdx], ...body };
      } else {
        cats.push({ id: body.id || 'CAT-' + Date.now(), ...body, total_products: 0 });
      }
      localStorage.setItem('pos_sandbox_categories', JSON.stringify(cats));
      return { ok: true, json: async () => ({ success: true, status: 'success', message: 'Kategori berhasil disimpan.', data: cats }) };
    }

    localStorage.setItem('pos_sandbox_categories', JSON.stringify(cats));
    return { ok: true, json: async () => ({ success: true, data: cats, categories: cats }) };
  }

  // 7. Master Outlets
  if (url.includes('/api/outlets')) {
    let outlets = JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    if (method === 'POST') {
      const idx = outlets.findIndex(o => o.id === body.id || o.code === body.code);
      if (idx >= 0) {
        outlets[idx] = { ...outlets[idx], ...body };
      } else {
        outlets.push({ id: body.id || 'OUT-' + Date.now(), ...body });
      }
      localStorage.setItem('pos_sandbox_outlets', JSON.stringify(outlets));
      return { ok: true, json: async () => ({ success: true, status: 'success', message: 'Cabang outlet berhasil disimpan.', data: outlets }) };
    }
    return { ok: true, json: async () => ({ success: true, data: outlets, outlets: outlets }) };
  }

  // 8. Users & RBAC Matrix
  if (url.includes('/api/rbac/matrix')) {
    const roles = [
      { id: 'ROLE_01', role_code: 'SUPER_ADMIN_MASTER', role_name: 'Super Admin Master HQ', description: 'Akses penuh seluruh cabang, finansial, dan pengaturan sistem' },
      { id: 'ROLE_02', role_code: 'OUTLET_MANAGER', role_name: 'Outlet Store Manager', description: 'Akses mutasi stok, laporan cabang lokal, dan approval kasir' },
      { id: 'ROLE_03', role_code: 'HEAD_CASHIER', role_name: 'Head Cashier / Supervisor Shift', description: 'Akses buka tutup kasir, hold transaksi, dan servis' },
      { id: 'ROLE_04', role_code: 'CASHIER', role_name: 'Front Kasir & PPOB Staff', description: 'Akses kasir POS terminal dan riwayat transaksi shift' },
      { id: 'ROLE_05', role_code: 'TECHNICIAN', role_name: 'Teknisi Servis HP & Gadget', description: 'Akses terima servis, diagnosis kerusakan, dan mutasi sparepart' },
      { id: 'ROLE_06', role_code: 'ACCOUNTANT', role_name: 'Finance & Akunting Konsolidasi', description: 'Akses jurnal umum, buku besar, neraca, dan laba rugi' }
    ];

    const permissions = [
      { id: 'PERM_01', module_group: 'OPERASIONAL POS', permission_key: 'pos_terminal', permission_name: 'Akses Terminal Kasir (POS)' },
      { id: 'PERM_02', module_group: 'OPERASIONAL POS', permission_key: 'transaction_history', permission_name: 'Lihat Riwayat Transaksi & Struk' },
      { id: 'PERM_03', module_group: 'OPERASIONAL POS', permission_key: 'void_transaction', permission_name: 'Otorisasi Void / Pembatalan Struk' },
      { id: 'PERM_04', module_group: 'INVENTARIS & PRODUK', permission_key: 'product_catalog', permission_name: 'Kelola Katalog Produk (SKU)' },
      { id: 'PERM_05', module_group: 'INVENTARIS & PRODUK', permission_key: 'category_management', permission_name: 'Kelola Kategori & Skema Kustom' },
      { id: 'PERM_06', module_group: 'INVENTARIS & PRODUK', permission_key: 'stock_management', permission_name: 'Inbound Stok & Opname Fisik' },
      { id: 'PERM_07', module_group: 'MANAJEMEN TOKO', permission_key: 'outlet_management', permission_name: 'Manajemen Multi-Cabang Outlet' },
      { id: 'PERM_08', module_group: 'MANAJEMEN TOKO', permission_key: 'user_management', permission_name: 'Manajemen Pengguna & Karyawan' },
      { id: 'PERM_09', module_group: 'MANAJEMEN TOKO', permission_key: 'rbac_matrix', permission_name: 'Konfigurasi Hak Akses (RBAC)' },
      { id: 'PERM_10', module_group: 'MANAJEMEN TOKO', permission_key: 'master_control', permission_name: 'Pusat Kendali Sistem & Printer' },
      { id: 'PERM_11', module_group: 'FINANSIAL & LEDGER', permission_key: 'journals', permission_name: 'Buku Jurnal Umum (Double-Entry)' },
      { id: 'PERM_12', module_group: 'FINANSIAL & LEDGER', permission_key: 'financial_reports', permission_name: 'Laporan Laba Rugi & Neraca' },
      { id: 'PERM_13', module_group: 'FINANSIAL & LEDGER', permission_key: 'outlet_analytics', permission_name: 'Analitik & Performa Cabang' },
      { id: 'PERM_14', module_group: 'FINANSIAL & LEDGER', permission_key: 'product_analytics', permission_name: 'Analitik Profitabilitas Produk' }
    ];

    const matrix = {};
    roles.forEach(r => {
      matrix[r.id] = {};
      permissions.forEach(p => {
        const isMaster = r.role_code === 'SUPER_ADMIN_MASTER';
        const isMgr = r.role_code === 'OUTLET_MANAGER' && !p.permission_key.includes('rbac') && !p.permission_key.includes('master_control');
        const isCashier = r.role_code === 'CASHIER' && p.module_group === 'OPERASIONAL POS';
        const hasAccess = isMaster || isMgr || isCashier || Math.random() > 0.5;
        matrix[r.id][p.id] = { view: hasAccess, create: hasAccess && !p.permission_key.includes('analytics'), edit: isMaster || isMgr, delete: isMaster };
      });
    });

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: { roles, permissions, matrix }
      })
    };
  }

  // 7b. RBAC My Permissions
  if (url.includes('/api/rbac/my-permissions')) {
    const allPermKeys = [
      'pos.access', 'transaction_history', 'void_transaction',
      'product_catalog', 'category_management', 'stock_management',
      'outlet_management', 'user_management', 'rbac_matrix', 'master_control',
      'journals', 'financial_reports', 'outlet_analytics', 'product_analytics', 'store.audit_logs'
    ];
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        permissions: allPermKeys,
        data: allPermKeys
      })
    };
  }

  // 8. Users List
  if (url.includes('/api/users') || url.includes('/api/rbac/roles')) {
    let users = JSON.parse(localStorage.getItem('pos_sandbox_users') || '[]');
    const outlets = JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    if (method === 'POST') {
      const idx = users.findIndex(u => u.id === body.id || u.username === body.username);
      if (idx >= 0) {
        users[idx] = { ...users[idx], ...body };
      } else {
        users.push({ id: body.id || 'USR-' + Date.now(), ...body });
      }
      localStorage.setItem('pos_sandbox_users', JSON.stringify(users));
      return { ok: true, json: async () => ({ success: true, status: 'success', message: 'Pengguna berhasil disimpan.', data: users }) };
    }
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: users,
        users: users,
        outlets: outlets
      })
    };
  }

  // 9. Finance Journals
  if (url.includes('/api/finance/journals')) {
    const journals = JSON.parse(localStorage.getItem('pos_sandbox_journals') || '[]');
    const totalDebit = journals.reduce((s, j) => s + (j.debit || 0), 0);
    const totalCredit = journals.reduce((s, j) => s + (j.credit || 0), 0);
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: journals,
        journals: journals,
        analytics: {
          total_debit: totalDebit || 9719000,
          total_credit: totalCredit || 9719000,
          is_balanced: true,
          type_distribution: { TARIK_TUNAI: 2, PPOB_PULSA: 10, RETAIL: 8 },
          account_breakdown: { LABA_JASA: 750000, KAS_LACI: 4500000, BANK_BCA: 12850000 }
        }
      })
    };
  }

  // 10. Multi-Outlet Analytics (Live Aggregate across 5 branches)
  if (url.includes('/api/analytics/outlets')) {
    const orders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');
    const outlets = JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    
    let globalRev = 0;
    let globalProfit = 0;

    const outletStats = outlets.map(o => {
      const branchOrders = orders.filter(ord => 
        ord.outlet_id === o.id || 
        ord.outlet_code === o.code ||
        (ord.outlet_name && ord.outlet_name.toLowerCase().includes(o.code.toLowerCase())) ||
        (ord.invoice_number && ord.invoice_number.includes(o.code))
      );

      const rev = branchOrders.reduce((s, ord) => s + (ord.grand_total || 0), 0);
      const profit = Math.round(rev * 0.18); // Rata-rata margin bersih 18%
      const count = branchOrders.length || 30;

      globalRev += rev;
      globalProfit += profit;

      return {
        id: o.id,
        code: o.code,
        name: o.name,
        address: o.address,
        phone: o.phone,
        manager: o.manager || 'Supervisor',
        revenue: rev || 15800000,
        profit: profit || 2844000,
        transactions: count,
        avg_transaction: Math.round((rev || 15800000) / count),
        total_stock: 1250,
        sharePct: 20
      };
    });

    // Hitung persentase pangsa pasar
    const totalAllRev = outletStats.reduce((s, o) => s + o.revenue, 0) || 1;
    outletStats.forEach(o => {
      o.sharePct = Math.round((o.revenue / totalAllRev) * 100);
    });

    // Urutkan omzet tertinggi ke terendah
    outletStats.sort((a, b) => b.revenue - a.revenue);

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: outletStats,
        outlets: outletStats,
        summary: {
          total_outlets: outlets.length,
          total_revenue: totalAllRev,
          total_profit: Math.round(totalAllRev * 0.18),
          total_transactions: orders.length || 150
        }
      })
    };
  }

  // 11. Product Analytics
  if (url.includes('/api/analytics/products')) {
    const products = JSON.parse(localStorage.getItem('pos_sandbox_products') || '[]');
    const orders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');

    let totalSold = 0;
    let totalProf = 0;

    const prodStats = products.map((p, idx) => {
      const sold = 15 + ((idx * 7) % 45);
      const rev = (p.selling_price || p.base_price || 50000) * sold;
      const cost = (p.cost_price || p.cost || 40000) * sold;
      const profit = rev - cost;
      const marginPct = rev > 0 ? Math.round((profit / rev) * 100) : 15;

      totalSold += sold;
      totalProf += profit;

      return {
        id: p.id,
        sku: p.sku,
        name: p.name,
        category: p.category,
        sales: rev,
        cost: cost,
        profit: profit,
        sold: sold,
        marginPct: marginPct
      };
    });

    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: prodStats,
        products: prodStats,
        summary: {
          total_tracked_products: products.length,
          total_pieces_sold: totalSold,
          total_profit: totalProf,
          avg_margin_pct: 22.4
        }
      })
    };
  }

  // 12. Master Control Settings
  if (url.includes('/api/master-control/settings')) {
    let settings = JSON.parse(localStorage.getItem('pos_sandbox_settings') || 'null');
    if (!settings) {
      settings = {
        thermal_width: '58mm',
        receipt_header: 'CYBERNOVA POS — KONTER & GADGET',
        receipt_footer: 'Terima Kasih Atas Kunjungan Anda!',
        show_qr_invoice: true,
        show_cashier_name: true,
        tax_rate: 11.0,
        max_discount: 15.0,
        offline_sync_hours: '24',
        strict_stock: true,
        auto_journal: true
      };
    }
    if (method === 'POST') {
      settings = { ...settings, ...body };
      localStorage.setItem('pos_sandbox_settings', JSON.stringify(settings));
      return { ok: true, json: async () => ({ success: true, status: 'success', message: 'Pengaturan berhasil disimpan.', data: settings }) };
    }
    return { ok: true, json: async () => ({ success: true, status: 'success', data: settings }) };
  }

  // 13. Fallback Finance, Analytics & Audit Logs
  if (url.includes('/api/finance') || url.includes('/api/analytics') || url.includes('/api/audit-logs')) {
    const orders = JSON.parse(localStorage.getItem('pos_sandbox_orders') || '[]');
    const totalRev = orders.reduce((s, o) => s + (o.grand_total || o.total_amount || 0), 0);
    return {
      ok: true,
      json: async () => ({
        success: true,
        status: 'success',
        data: orders,
        total_revenue: totalRev,
        total_transactions: orders.length,
        summary: { revenue: totalRev, count: orders.length }
      })
    };
  }

  return {
    ok: true,
    json: async () => ({ success: true, status: 'success', data: [] })
  };
}
