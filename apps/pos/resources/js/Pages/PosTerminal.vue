<template>
  <div class="h-full flex flex-col min-h-0 space-y-2.5 select-none">
    
    <!-- 1. LIVE BALANCES ACCORDION & OFFLINE QUEUE BADGE -->
    <div class="pos-card p-2 border border-[var(--accent-border)] rounded-2xl flex flex-col space-y-2 shrink-0">
      <div class="flex items-center justify-between px-1 text-xs">
        <div class="flex items-center space-x-2 cursor-pointer" @click="isBalancesCollapsed = !isBalancesCollapsed">
          <span class="text-xs">💼</span>
          <span class="font-bold text-[var(--text-primary)]">Ringkasan Saldo Live Kasir</span>
          <span class="text-[10px] text-[var(--text-muted)] font-mono">({{ isBalancesCollapsed ? 'Klik Buka' : 'Klik Sembunyikan' }})</span>
        </div>
        <div class="flex items-center space-x-2">
          <!-- Hold Orders Badge -->
          <button v-if="heldOrders.length > 0" @click="openHeldOrdersModal" class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-400 text-[10px] font-bold flex items-center space-x-1">
            <span>⏳ {{ heldOrders.length }} Nota Ditahan</span>
          </button>
          <!-- Offline Queue Badge -->
          <button v-if="offlineQueueCount > 0" @click="syncOfflineOrders" class="px-2.5 py-1 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-400 text-[10px] font-bold flex items-center space-x-1 animate-pulse">
            <span>⚡ {{ offlineQueueCount }} Offline Queue</span>
          </button>
          <!-- Accordion Toggle Button -->
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isBalancesCollapsed = !isBalancesCollapsed">
            {{ isBalancesCollapsed ? '▼' : '▲' }}
          </button>
        </div>
      </div>

      <!-- Accordion Content -->
      <div v-show="!isBalancesCollapsed" class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1 border-t border-[var(--accent-border)]/50">
        <div v-for="(acc, i) in liveBalances" :key="i" class="p-2 rounded-xl bg-[var(--bg-tertiary)]/50 flex flex-col justify-between">
          <div class="text-[9px] text-[var(--text-muted)] truncate">{{ acc.account_name }}</div>
          <div class="text-xs md:text-sm font-extrabold font-mono text-[var(--text-primary)] mt-0.5">Rp {{ formatCurrency(acc.balance) }}</div>
        </div>
      </div>
    </div>

    <!-- 2. SPLIT VIEW KASIR (Desktop: Split 7/5, Mobile: Cart-First View dengan Tombol + Tambah Produk) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 flex-1 min-h-0">
      
      <!-- SISI KIRI: GRID KATALOG VISUAL PRODUK & LAYANAN CEPAT (Hanya Tampil di Desktop lg:) -->
      <div class="hidden lg:flex lg:col-span-7 pos-card p-3 flex-col justify-between rounded-2xl min-h-0 h-full border border-[var(--accent-border)] shadow-xl bg-[var(--bg-secondary)]">
        
        <!-- Search & Tab Kategori Navigasi Horizontal Desktop -->
        <div class="space-y-2 shrink-0 pb-2 border-b border-[var(--accent-border)]">
          <div class="flex items-center space-x-2">
            <div class="relative flex-1">
              <input
                v-model="searchQuery"
                type="text"
                placeholder="Scan barcode / cari nama..."
                class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl pl-8 pr-3 py-1.5 text-xs text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
                @keyup.enter="handleBarcodeOrFastSubmit"
              />
              <span class="absolute left-2.5 top-2 text-xs text-[var(--text-muted)]">🔍</span>
            </div>
            <button @click="isServiceModalOpen = true" class="px-3 py-1.5 rounded-xl bg-[var(--bg-tertiary)] hover:bg-[var(--bg-tertiary)]/80 text-[var(--text-primary)] text-xs font-bold flex items-center space-x-1 shrink-0 border border-[var(--accent-border)]">
              <span>🔧 Terima Servis</span>
            </button>
          </div>

          <!-- Kategori Tabs Horizontal Halus -->
          <div class="flex items-center space-x-1.5 overflow-x-auto text-xs custom-scrollbar pb-0.5">
            <button
              v-for="cat in tabCategories"
              :key="cat"
              class="px-2.5 py-1 rounded-lg text-[11px] font-medium whitespace-nowrap transition-all border"
              :class="selectedCategory === cat ? 'bg-[var(--text-primary)] text-[var(--bg-primary)] border-[var(--text-primary)] font-bold shadow-sm' : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-tertiary)]'"
              @click="selectedCategory = cat"
            >
              {{ cat }}
            </button>
          </div>
        </div>

        <!-- Grid Kartu Visual Produk / Layanan Cepat Desktop -->
        <div class="flex-1 overflow-y-auto my-2 min-h-0 pr-1 custom-scrollbar">
          <div v-if="filteredProducts.length === 0" class="h-full flex flex-col items-center justify-center text-xs text-[var(--text-muted)] space-y-1.5 py-12">
            <div class="text-3xl opacity-30">🔍</div>
            <p>Tidak ada produk atau layanan ditemukan.</p>
          </div>

          <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 auto-rows-max content-start">
            <div
              v-for="prod in filteredProducts"
              :key="prod.id || prod.sku"
              class="h-[125px] p-2.5 rounded-xl bg-[var(--bg-primary)] hover:bg-[var(--bg-tertiary)] border border-[var(--accent-border)] hover:border-[var(--accent-primary)] cursor-pointer flex flex-col justify-between transition-all duration-150 group active:scale-[0.98] shadow-sm"
              @click="selectProductItem(prod)"
            >
              <div>
                <div class="flex items-center justify-between text-[10px] font-mono mb-1.5">
                  <span class="text-[var(--text-muted)] font-semibold truncate max-w-[80px]">{{ prod.sku }}</span>
                  <span v-if="prod.is_imei_tracked" class="px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-500 font-bold border border-amber-500/30 text-[9px]">IMEI</span>
                  <span v-else-if="prod.product_type === 'ACCESSORY'" class="text-[var(--text-muted)] text-[10px] font-medium">{{ prod.stock }} pcs</span>
                  <span v-else class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-500 font-medium border border-sky-500/30 text-[9px]">Digital</span>
                </div>

                <div class="flex items-start space-x-2">
                  <div class="w-10 h-10 rounded-lg overflow-hidden bg-[var(--bg-tertiary)] border border-[var(--accent-border)] shrink-0 flex items-center justify-center">
                    <img v-if="prod.image_url" :src="prod.image_url" :alt="prod.name" class="w-full h-full object-cover" />
                    <span v-else class="text-base opacity-40">📱</span>
                  </div>
                  <div class="font-bold text-[11px] text-[var(--text-primary)] line-clamp-2 leading-snug tracking-wide">{{ prod.name }}</div>
                </div>
              </div>

              <div class="pt-1.5 border-t border-[var(--accent-border)]/70 flex items-baseline justify-between font-mono">
                <span class="text-xs font-black text-emerald-500 tracking-tight">Rp {{ formatCurrency(prod.price || prod.base_price) }}</span>
                <span v-if="prod.admin_fee > 0" class="text-[9px] text-emerald-600 dark:text-emerald-300 font-bold bg-emerald-500/10 border border-emerald-500/20 px-1.5 py-0.5 rounded">+Adm {{ formatCurrency(prod.admin_fee) }}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="text-[10px] text-[var(--text-muted)] font-mono shrink-0 flex justify-between pt-1 border-t border-[var(--accent-border)]">
          <span>Menampilkan {{ filteredProducts.length }} Produk/Layanan</span>
          <span>Tekan F3 untuk fokus cari</span>
        </div>
      </div>

      <!-- SISI KANAN / MOBILE MAIN VIEW: TABEL STRUK KERANJANG BELANJA -->
      <div class="lg:col-span-5 pos-card p-3 sm:p-3.5 flex flex-col justify-between rounded-2xl min-h-0 h-full border border-[var(--accent-border)] shadow-xl bg-[var(--bg-secondary)] pb-2">
        
        <!-- Header Struk & Input Member + TOMBOL TAMBAH PRODUK (MOBILE) -->
        <div class="space-y-2 shrink-0 pb-2.5 border-b border-[var(--accent-border)]">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
              <h3 class="font-black text-xs md:text-sm text-[var(--text-primary)] flex items-center gap-1.5">
                <span>🛒 Keranjang Belanja</span>
              </h3>
              <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 border border-emerald-500/30 text-[10px] font-mono font-bold">{{ cart.length }} Item</span>
            </div>

            <!-- ACTION BUTTONS: Desktop & Mobile -->
            <div class="flex items-center space-x-1.5">
              <!-- Tombol Tambah Produk (Tampil Menonjol di Layar Mobile) -->
              <button
                @click="isProductPickerModalOpen = true"
                class="lg:hidden px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-zinc-950 font-black text-xs shadow-md shadow-emerald-500/20 flex items-center gap-1 active:scale-95 transition-all"
              >
                <span>➕</span>
                <span>Tambah Produk</span>
              </button>

              <button v-if="cart.length > 0" @click="holdCurrentOrder" class="text-[10px] px-2 py-1 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-300 border border-amber-500/30 hover:bg-amber-500/25 font-bold">Hold</button>
              <button v-if="cart.length > 0" @click="cart = []" class="text-[10px] px-2 py-1 rounded-lg text-rose-500 hover:bg-rose-500/10 font-bold">Kosongkan</button>
            </div>
          </div>

          <!-- Input No HP / Pelanggan Member Cepat -->
          <div class="flex items-center space-x-1.5">
            <input v-model="customerPhone" type="tel" placeholder="No. HP Member / Pelanggan (08...)" class="flex-1 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-xs font-mono text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-emerald-500" />
            <input v-model="customerName" type="text" placeholder="Nama..." class="w-24 sm:w-28 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-xs text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-emerald-500" />
          </div>
        </div>

        <!-- Tabel Item Struk Komprehensif -->
        <div class="flex-1 overflow-y-auto my-2 min-h-0 pr-1 custom-scrollbar">
          <div v-if="cart.length === 0" class="h-full flex flex-col items-center justify-center text-xs text-[var(--text-muted)] space-y-3 py-10 px-4 text-center">
            <div class="w-16 h-16 rounded-2xl bg-[var(--bg-tertiary)] border border-[var(--accent-border)] flex items-center justify-center text-3xl shadow-sm">
              🛒
            </div>
            <div>
              <h4 class="text-sm font-bold text-[var(--text-primary)] mb-1">Keranjang Masih Kosong</h4>
              <p class="font-medium text-[11px] text-[var(--text-muted)] max-w-xs">Tekan tombol <strong>"Tambah Produk"</strong> di pojok kanan atas untuk memilih barang atau scan barcode.</p>
            </div>
            <button
              @click="isProductPickerModalOpen = true"
              class="lg:hidden px-4 py-2 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-600 dark:text-emerald-300 font-bold text-xs flex items-center gap-1.5 active:scale-95 transition-all shadow-sm"
            >
              <span>🔍 Buka Katalog Produk</span>
            </button>
          </div>

          <div v-else class="space-y-1.5 font-mono text-xs">
            <div v-for="(it, idx) in cart" :key="idx" class="p-2.5 rounded-xl bg-[var(--bg-primary)] hover:bg-[var(--bg-tertiary)] border border-[var(--accent-border)] flex flex-col space-y-1.5 transition-colors">
              <div class="flex justify-between items-start">
                <div class="flex-1 pr-1">
                  <div class="font-sans font-bold text-[var(--text-primary)] text-xs truncate">{{ it.name }}</div>
                  <div v-if="it.custom_data && Object.keys(it.custom_data).length > 0" class="flex flex-wrap gap-1 mt-1">
                    <span v-for="(val, key) in it.custom_data" :key="key" class="text-[9px] px-1.5 py-0.2 rounded bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[var(--text-muted)]">
                      <span class="text-[var(--text-muted)] capitalize">{{ formatFieldLabel(key) }}:</span>
                      <strong class="text-emerald-500 ml-0.5">{{ isSensitiveKey(key) ? maskSensitive(val) : val }}</strong>
                    </span>
                  </div>
                </div>
                <button class="text-rose-500 hover:text-rose-400 text-xs ml-1 p-1" @click="cart.splice(idx, 1)">✕</button>
              </div>

              <div class="flex justify-between items-center text-xs pt-1.5 border-t border-[var(--accent-border)]/50">
                <div class="flex items-center space-x-1.5">
                  <button class="w-6 h-6 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] flex items-center justify-center font-bold text-[var(--text-primary)] text-xs border border-[var(--accent-border)]" @click="decreaseQty(idx)">-</button>
                  <span class="w-6 text-center font-bold text-[var(--text-primary)] text-sm">{{ it.qty }}</span>
                  <button class="w-6 h-6 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] flex items-center justify-center font-bold text-[var(--text-primary)] text-xs border border-[var(--accent-border)]" @click="increaseQty(idx)">+</button>
                  <span class="text-[var(--text-muted)] ml-1 text-[11px]">x Rp {{ formatCurrency(it.price) }}</span>
                </div>
                <div class="text-right font-bold text-[var(--text-primary)]">
                  <span v-if="it.admin_fee > 0" class="text-emerald-600 dark:text-emerald-300 mr-1 text-[10px]">+Adm {{ formatCurrency(it.admin_fee) }}</span>
                  <span class="text-emerald-500 font-black text-sm">Rp {{ formatCurrency(it.line_total) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel Ringkasan Mengambang & Tombol Checkout Besar (Shrink-0 agar tidak pernah terpotong) -->
        <div class="space-y-2 shrink-0 pt-2 border-t border-[var(--accent-border)] mt-auto safe-bottom pb-2">
          <div class="p-2.5 rounded-xl bg-[var(--bg-primary)] border border-[var(--accent-border)] space-y-1 font-mono text-xs">
            <div class="flex justify-between text-[var(--text-muted)]"><span>Pokok Transaksi:</span><strong class="text-[var(--text-primary)]">Rp {{ formatCurrency(subtotal) }}</strong></div>
            <div class="flex justify-between text-emerald-600 dark:text-emerald-300"><span>Biaya Admin (Laba Jasa):</span><strong>+Rp {{ formatCurrency(totalAdminFee) }}</strong></div>
            <div class="flex justify-between items-baseline pt-1.5 border-t border-[var(--accent-border)]">
              <span class="text-[10px] font-black uppercase tracking-wider text-[var(--text-muted)]">TOTAL TAGIHAN:</span>
              <span class="text-lg md:text-xl font-black text-emerald-500 font-mono">Rp {{ formatCurrency(grandTotal) }}</span>
            </div>
          </div>

          <button
            class="w-full bg-emerald-500 hover:bg-emerald-400 text-zinc-950 py-3.5 font-black rounded-xl text-sm tracking-wide transition-all active:scale-[0.98] shadow-lg shadow-emerald-500/20 flex items-center justify-center space-x-2 shrink-0"
            :disabled="cart.length === 0 || isProcessing"
            @click="openPaymentModal"
          >
            <span v-if="isProcessing">Menyimpan...</span>
            <span v-else>💳 Bayar & Checkout (F9)</span>
          </button>
        </div>

      </div>
    </div>

    <!-- 3. MODAL KATALOG PRODUK / PRODUCT PICKER DRAWER (MOBILE & POPUP SEARCH) -->
    <div v-if="isProductPickerModalOpen" class="fixed inset-0 z-50 flex flex-col justify-end lg:justify-center lg:items-center bg-black/75 backdrop-blur-sm p-0 lg:p-4 animate-fade-in">
      <div class="bg-[var(--bg-secondary)] border border-[var(--accent-border)] rounded-t-3xl lg:rounded-3xl w-full lg:max-w-2xl h-[90vh] lg:h-[80vh] flex flex-col p-4 shadow-2xl space-y-3">
        
        <!-- Header Modal & Search Bar -->
        <div class="shrink-0 space-y-2 pb-2 border-b border-[var(--accent-border)]">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-2">
              <h3 class="font-black text-sm md:text-base text-[var(--text-primary)]">Katalog & Tambah Produk</h3>
              <span class="text-[10px] text-[var(--text-muted)] font-mono">({{ filteredProducts.length }} Item)</span>
            </div>
            <button @click="isProductPickerModalOpen = false" class="px-3 py-1 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs font-bold border border-[var(--accent-border)]">
              ✕ Tutup
            </button>
          </div>

          <!-- Search Input -->
          <div class="relative">
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Ketik nama produk, pulsa, IMEI, atau scan..."
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl pl-9 pr-3 py-2 text-xs text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-emerald-500 font-mono"
              @keyup.enter="handleBarcodeOrFastSubmit"
              autofocus
            />
            <span class="absolute left-3 top-2.5 text-xs text-[var(--text-muted)]">🔍</span>
          </div>

          <!-- Kategori Tabs Horizontal -->
          <div class="flex items-center space-x-1.5 overflow-x-auto text-xs custom-scrollbar pb-0.5">
            <button
              v-for="cat in tabCategories"
              :key="cat"
              class="px-2.5 py-1 rounded-lg text-[11px] font-medium whitespace-nowrap transition-all border"
              :class="selectedCategory === cat ? 'bg-[var(--text-primary)] text-[var(--bg-primary)] border-[var(--text-primary)] font-bold shadow-sm' : 'border-transparent text-[var(--text-muted)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-tertiary)]'"
              @click="selectedCategory = cat"
            >
              {{ cat }}
            </button>
          </div>
        </div>

        <!-- Grid Produk di dalam Modal -->
        <div class="flex-1 overflow-y-auto pr-1 custom-scrollbar min-h-0">
          <div v-if="filteredProducts.length === 0" class="h-full flex flex-col items-center justify-center text-xs text-[var(--text-muted)] space-y-1.5 py-12">
            <div class="text-3xl opacity-30">🔍</div>
            <p>Tidak ada produk yang cocok dengan pencarian.</p>
          </div>

          <div v-else class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 auto-rows-max">
            <div
              v-for="prod in filteredProducts"
              :key="prod.id || prod.sku"
              class="p-2.5 rounded-xl bg-[var(--bg-primary)] hover:bg-[var(--bg-tertiary)] border border-[var(--accent-border)] hover:border-emerald-500/50 cursor-pointer flex flex-col justify-between transition-all active:scale-[0.98] shadow-sm"
              @click="selectProductItem(prod); isProductPickerModalOpen = false"
            >
              <div>
                <div class="flex items-center justify-between text-[10px] font-mono mb-1.5">
                  <span class="text-[var(--text-muted)] font-semibold truncate max-w-[80px]">{{ prod.sku }}</span>
                  <span v-if="prod.is_imei_tracked" class="px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-500 font-bold border border-amber-500/30 text-[9px]">IMEI</span>
                  <span v-else-if="prod.product_type === 'ACCESSORY'" class="text-[var(--text-muted)] text-[10px] font-medium">{{ prod.stock }} pcs</span>
                  <span v-else class="px-1.5 py-0.5 rounded bg-sky-500/20 text-sky-500 font-medium border border-sky-500/30 text-[9px]">Digital</span>
                </div>

                <div class="flex items-start space-x-2">
                  <div class="w-10 h-10 rounded-lg overflow-hidden bg-[var(--bg-tertiary)] border border-[var(--accent-border)] shrink-0 flex items-center justify-center">
                    <img v-if="prod.image_url" :src="prod.image_url" :alt="prod.name" class="w-full h-full object-cover" />
                    <span v-else class="text-base opacity-40">📱</span>
                  </div>
                  <div class="font-bold text-[11px] text-[var(--text-primary)] line-clamp-2 leading-snug">{{ prod.name }}</div>
                </div>
              </div>

              <div class="pt-1.5 border-t border-[var(--accent-border)] flex items-baseline justify-between font-mono mt-2">
                <span class="text-xs font-black text-emerald-500">Rp {{ formatCurrency(prod.price || prod.base_price) }}</span>
                <span v-if="prod.admin_fee > 0" class="text-[9px] text-emerald-600 dark:text-emerald-300 font-bold bg-emerald-500/10 border border-emerald-500/20 px-1.5 py-0.5 rounded">+Adm {{ formatCurrency(prod.admin_fee) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer Modal -->
        <div class="shrink-0 pt-2 border-t border-[var(--accent-border)] flex justify-between items-center text-xs text-[var(--text-muted)]">
          <span>Klik item untuk langsung menambahkan</span>
          <button @click="isProductPickerModalOpen = false" class="px-4 py-2 rounded-xl bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] font-bold text-xs border border-[var(--accent-border)]">
            Selesai
          </button>
        </div>

      </div>
    </div>

    <!-- MODAL POPUPS & SUB-COMPONENTS -->
    <PosPaymentModal :is-open="isPaymentModalOpen" :grand-total="grandTotal" :total-qty="cart.reduce((s, i) => s + i.qty, 0)" :total-admin-fee="totalAdminFee" :is-processing="isProcessing" @close="isPaymentModalOpen = false" @confirm="handleConfirmPayment" />
    <PosDynamicDrawer :is-open="activePromptModal.isOpen" :prompt-data="activePromptModal" @close="activePromptModal.isOpen = false" @submit="handleDynamicPromptSubmit" />
    <PosServiceModal :is-open="isServiceModalOpen" @close="isServiceModalOpen = false" @submit="handleServiceSubmit" />
    <PosReceiptModal :is-open="receiptModal.isOpen" :receipt-data="receiptModal.data" @close="receiptModal.isOpen = false" />

    <!-- HELD ORDERS MODAL -->
    <div v-if="isHeldModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
      <div class="pos-card p-5 w-full max-w-md space-y-3 rounded-2xl border border-[var(--accent-border)] shadow-2xl">
        <div class="flex justify-between items-center border-b border-[var(--accent-border)] pb-2">
          <h3 class="font-bold text-sm text-[var(--text-primary)]">Daftar Nota Transaksi Ditahan (Hold)</h3>
          <button class="text-xs text-[var(--text-muted)]" @click="isHeldModalOpen = false">✕</button>
        </div>
        <div class="space-y-2 max-h-60 overflow-y-auto custom-scrollbar">
          <div v-for="(h, idx) in heldOrders" :key="idx" class="p-2.5 rounded-xl bg-[var(--bg-tertiary)] flex justify-between items-center text-xs font-mono">
            <div>
              <div class="font-bold text-[var(--text-primary)]">{{ h.customer_name || 'Pelanggan ' + (idx + 1) }}</div>
              <div class="text-[10px] text-[var(--text-muted)]">{{ h.items.length }} Item - Rp {{ formatCurrency(h.grand_total) }}</div>
            </div>
            <div class="flex space-x-1">
              <button @click="recallHeldOrder(idx)" class="px-2 py-1 rounded bg-[var(--accent-primary)] text-white text-[10px] font-bold">Panggil</button>
              <button @click="heldOrders.splice(idx, 1)" class="px-2 py-1 rounded text-rose-400 text-[10px]">Hapus</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <DialogModal :is-open="dialog.isOpen" :type="dialog.type" :title="dialog.title" :subtitle="dialog.subtitle" :message="dialog.message" :details="dialog.details" @close="dialog.isOpen = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import PosPaymentModal from '@/Components/PosPaymentModal.vue';
import PosDynamicDrawer from '@/Components/PosDynamicDrawer.vue';
import PosServiceModal from '@/Components/PosServiceModal.vue';
import PosReceiptModal from '@/Components/PosReceiptModal.vue';
import DialogModal from '@/Components/DialogModal.vue';
import { saveOfflineOrder, getOfflineOrders, deleteOfflineOrder } from '@/Services/OfflinePosQueue.js';
import { apiFetch } from '@/Services/PosClientAdapter.js';

const isBalancesCollapsed = ref(true);
const searchQuery = ref('');
const selectedCategory = ref('Semua');
const customerPhone = ref('');
const customerName = ref('');
const isPaymentModalOpen = ref(false);
const isServiceModalOpen = ref(false);
const isHeldModalOpen = ref(false);
const isProcessing = ref(false);
const isProductPickerModalOpen = ref(false);
const offlineQueueCount = ref(0);
const cart = ref([]);
const heldOrders = ref([]);
const productsList = ref([]);
const liveBalances = ref([]);
const tabCategories = ['Semua', 'Pulsa & Paket Data', 'Smartphone & Gadget', 'Aksesoris & TWS', 'Jasa Servis & Sparepart', 'Topup E-Money'];
const activePromptModal = ref({ isOpen: false, title: '', product: null, fields: [] });
const receiptModal = ref({ isOpen: false, data: null });
const dialog = ref({ isOpen: false, type: 'SUCCESS', title: '', subtitle: '', message: '', details: null });

const subtotal = computed(() => cart.value.reduce((s, i) => s + (i.price * i.qty), 0));
const totalAdminFee = computed(() => cart.value.reduce((s, i) => s + (i.admin_fee || 0), 0));
const grandTotal = computed(() => subtotal.value + totalAdminFee.value);

const filteredProducts = computed(() => {
  return productsList.value.filter(p => {
    let matchCat = (selectedCategory.value === 'Semua');
    if (!matchCat) {
      const sel = selectedCategory.value.toLowerCase();
      const pCat = (p.category || p.category_name || '').toLowerCase();
      if (sel.includes('pulsa') && (pCat.includes('pulsa') || pCat.includes('token') || pCat.includes('data'))) matchCat = true;
      else if (sel.includes('smartphone') && (pCat.includes('smartphone') || pCat.includes('gadget') || pCat.includes('hp'))) matchCat = true;
      else if (sel.includes('aksesoris') && (pCat.includes('aksesoris') || pCat.includes('charger') || pCat.includes('tws'))) matchCat = true;
      else if (sel.includes('servis') && (pCat.includes('servis') || pCat.includes('sparepart') || pCat.includes('lcd'))) matchCat = true;
      else if (sel.includes('emoney') || sel.includes('e-money') && (pCat.includes('emoney') || pCat.includes('e-money') || pCat.includes('topup') || pCat.includes('dana'))) matchCat = true;
      else if (pCat.includes(sel) || sel.includes(pCat)) matchCat = true;
    }

    const q = searchQuery.value.toLowerCase().trim();
    let matchSearch = !q || 
                      (p.name && p.name.toLowerCase().includes(q)) || 
                      (p.sku && p.sku.toLowerCase().includes(q)) || 
                      (p.barcode && String(p.barcode).includes(q));
    return matchCat && matchSearch;
  });
});

const formatCurrency = (n) => new Intl.NumberFormat('id-ID').format(n || 0);

async function loadProductsFromDB() {
  try {
    const authUser = JSON.parse(localStorage.getItem('auth_user') || '{}');
    const res = await apiFetch(`/api/pos/products?outlet=${authUser.outlet_id || 'OUT-JKT-PST'}`);
    const json = await res.json();
    if (json.success) {
      productsList.value = json.data || json.products || [];
      liveBalances.value = json.balances || [];
    }
  } catch (e) {
    console.warn('Backend unavailable, offline cache mode active');
  }
}

async function checkOfflineQueue() { const queue = await getOfflineOrders(); offlineQueueCount.value = queue.length; }

onMounted(() => { loadProductsFromDB(); checkOfflineQueue(); window.addEventListener('online', syncOfflineOrders); window.addEventListener('keydown', handleGlobalKeydown); });

function handleGlobalKeydown(e) {
  if (e.key === 'F9') { e.preventDefault(); openPaymentModal(); }
  if (e.key === 'F7') { e.preventDefault(); holdCurrentOrder(); }
}

function decreaseQty(idx) {
  if (cart.value[idx].qty > 1) {
    cart.value[idx].qty--;
    cart.value[idx].line_total = (cart.value[idx].price + (cart.value[idx].admin_fee || 0)) * cart.value[idx].qty;
  }
}

function increaseQty(idx) {
  cart.value[idx].qty++;
  cart.value[idx].line_total = (cart.value[idx].price + (cart.value[idx].admin_fee || 0)) * cart.value[idx].qty;
}

function isSensitiveKey(key) {
  const k = String(key).toLowerCase();
  return k.includes('phone') || k.includes('hp') || k.includes('destination') || k.includes('rek') || k.includes('imei') || k.includes('password');
}

function maskSensitive(val) {
  if (!val || val === '-') return '-';
  const str = String(val).trim();
  if (str.length <= 6) return str;
  return `${str.slice(0, 4)}xxxxx${str.slice(-2)}`;
}

function formatFieldLabel(key) {
  const map = {
    customer_phone: 'No. HP', customer_name: 'Nama', bank_name: 'Bank', destination: 'No. Rek / HP',
    imei: 'IMEI', device_model: 'Tipe HP', problem_description: 'Keluhan', estimated_cost: 'Est. Biaya', down_payment: 'DP'
  };
  return map[key] || key.replace(/_/g, ' ');
}

function selectProductItem(prod) {
  const pCat = (prod.category || prod.category_name || '').toLowerCase();
  const pType = prod.product_type || '';
  
  const isPpob = pType === 'DIGITAL_PPOB' || pType === 'PPOB' || pType === 'DIGITAL_VOUCHER' || pCat.includes('pulsa') || pCat.includes('token') || pCat.includes('data');
  const isTopup = pCat.includes('emoney') || pCat.includes('e-money') || pCat.includes('topup') || pCat.includes('dana') || pCat.includes('gopay') || pCat.includes('ovo') || pCat.includes('shopee');
  const isFinancial = pType === 'FINANCIAL_SERVICE' || pCat.includes('transfer') || pCat.includes('tarik') || pCat.includes('jasa');
  const isGadget = pType === 'GADGET_UNIT' || prod.is_imei_tracked || pCat.includes('smartphone') || pCat.includes('gadget') || pCat.includes('iphone') || pCat.includes('samsung');

  if (isPpob || isTopup || isFinancial || isGadget) {
    const schema = [];
    if (prod.dynamic_schema && Array.isArray(prod.dynamic_schema) && prod.dynamic_schema.length > 0) {
      schema.push(...prod.dynamic_schema);
    } else {
      if (isPpob) {
        schema.push({ key: 'customer_phone', label: pCat.includes('token') ? 'Nomor Meteran / ID Pelanggan PLN' : (pCat.includes('game') ? 'User ID Game / Server ID' : 'Nomor HP Pelanggan (08...)'), type: 'text', required: true, placeholder: pCat.includes('token') ? 'Contoh: 14238765432' : 'Contoh: 081234567890' });
      } else if (isTopup) {
        schema.push({ key: 'customer_phone', label: 'Nomor HP Akun E-Wallet (DANA/OVO/GoPay/Shopee)', type: 'text', required: true, placeholder: 'Contoh: 081398765432' });
        schema.push({ key: 'customer_name', label: 'Nama Pemilik Akun (Opsional)', type: 'text', required: false, placeholder: 'Nama Penerima' });
      } else if (isFinancial) {
        schema.push({ key: 'account_number', label: 'Nomor Rekening / Rekening Tujuan', type: 'text', required: true, placeholder: 'Contoh: 123-00-123456-7' });
        schema.push({ key: 'customer_name', label: 'Nama Penarik / Pemilik Rekening', type: 'text', required: true, placeholder: 'Nama Sesuai KTP / Buku Tabungan' });
        schema.push({ key: 'bank_name', label: 'Metode / Bank Penarikan', type: 'select', required: true, options: ['BCA', 'MANDIRI', 'BRI', 'BNI', 'BSI', 'DANA', 'OVO', 'GOPAY', 'LINKAJA'] });
      } else if (isGadget) {
        schema.push({ key: 'imei', label: 'Nomor IMEI 1 Unit HP (Garansi Resmi)', type: 'text', required: true, placeholder: 'Contoh: 356789123456789' });
        schema.push({ key: 'customer_name', label: 'Nama Pembeli / Pemilik Unit', type: 'text', required: true, placeholder: 'Nama Lengkap Pembeli' });
        schema.push({ key: 'customer_phone', label: 'No. HP Pembeli (Untuk E-Garansi)', type: 'text', required: true, placeholder: 'Contoh: 081234567890' });
      }
    }

    let title = 'Input Data Pelanggan';
    if (isPpob) title = pCat.includes('token') ? 'Input ID Pelanggan PLN' : 'Input Nomor HP Pulsa / Paket Data';
    else if (isTopup) title = 'Input Nomor E-Wallet Tujuan';
    else if (isFinancial) title = 'Layanan Transfer / Tarik Tunai Bank';
    else if (isGadget) title = 'Aktivasi Registrasi IMEI Gadget';

    activePromptModal.value = { isOpen: true, title, product: prod, fields: schema };
  } else {
    addToCart(prod, 1, {});
  }
}

function handleDynamicPromptSubmit({ product, meta_data }) {
  addToCart(product, 1, meta_data);
  activePromptModal.value.isOpen = false;
}

function handleServiceSubmit(srv) {
  isServiceModalOpen.value = false;
  cart.value.push({ product_id: 'SERVICE_HP', sku: srv.service_id, name: `Servis HP: ${srv.device_model}`, product_type: 'SERVICE_HP', price: srv.estimated_cost, admin_fee: 0, profit: srv.estimated_cost, qty: 1, line_total: srv.estimated_cost, custom_data: srv, destination: srv.customer_phone, unit: 'UNIT' });
}

function addToCart(prod, qty, customData = {}) {
  const cost = Number(prod.cost ?? prod.cost_price ?? 0);
  const base = Number(prod.price ?? prod.base_price ?? prod.selling_price ?? 0);
  const admin = Number(prod.admin_fee ?? 0);
  const unitProfit = admin > 0 ? admin : (base - cost);
  cart.value.push({ product_id: prod.id, sku: prod.sku || prod.barcode, name: prod.name, product_type: prod.product_type, price: base, admin_fee: admin, profit: unitProfit * qty, qty, line_total: (base + admin) * qty, custom_data: customData, is_imei_tracked: prod.is_imei_tracked, unit: prod.unit || 'PCS' });
}

function handleBarcodeOrFastSubmit() {
  if (!searchQuery.value) return;
  const q = searchQuery.value.trim();
  const found = productsList.value.find(p => p.sku === q || p.barcode === q || p.name.toLowerCase() === q.toLowerCase());
  if (found) { selectProductItem(found); searchQuery.value = ''; }
}

function holdCurrentOrder() {
  if (cart.value.length === 0) return;
  heldOrders.value.push({ customer_name: customerName.value, customer_phone: customerPhone.value, items: [...cart.value], grand_total: grandTotal.value });
  cart.value = []; customerPhone.value = ''; customerName.value = '';
}

function openHeldOrdersModal() { isHeldModalOpen.value = true; }
function recallHeldOrder(idx) {
  const h = heldOrders.value.splice(idx, 1)[0];
  cart.value = h.items; customerName.value = h.customer_name; customerPhone.value = h.customer_phone;
  isHeldModalOpen.value = false;
}

function openPaymentModal() { if (cart.value.length > 0) isPaymentModalOpen.value = true; }

async function handleConfirmPayment(paymentData) {
  isProcessing.value = true;
  const authUser = JSON.parse(localStorage.getItem('auth_user') || '{}');
  const payload = {
    outlet_code: authUser.outlet_name || 'Konter Utama Roxy Jakarta',
    cashier_ulid: authUser.name || 'Kasir',
    customer_phone: customerPhone.value || '-',
    customer_name: customerName.value || 'Pelanggan Umum',
    payment_method: paymentData.payment_method || 'CASH',
    total_paid: paymentData.total_paid,
    order_type: 'TAKEAWAY',
    items: cart.value.map(i => ({ product_id: i.product_id, sku: i.sku, name: i.name, qty: i.qty, price: i.price, admin_fee: i.admin_fee || 0, custom_data: i.custom_data || {} }))
  };

  try {
    const res = await apiFetch('/api/pos/checkout', {
      method: 'POST',
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      receiptModal.value = {
        isOpen: true,
        data: {
          invoice_number: json.invoice_number,
          outlet: authUser.outlet_name || 'Konter Utama Roxy Jakarta',
          cashier: authUser.name || 'Kasir',
          customer_name: customerName.value || 'Pelanggan Umum',
          customer_phone: customerPhone.value || '-',
          payment_method: paymentData.payment_method || 'CASH',
          items: [...cart.value],
          subtotal: subtotal.value,
          total_admin: totalAdminFee.value,
          grand_total: json.grand_total,
          total_paid: paymentData.total_paid,
          change_due: json.change_due
        }
      };
      cart.value = [];
      customerPhone.value = '';
      customerName.value = '';
      isPaymentModalOpen.value = false;
      await loadProductsFromDB();
    } else {
      alert(json.message || 'Transaksi gagal');
    }
  } catch (e) {
    await saveOfflineOrder(payload);
    await checkOfflineQueue();
    cart.value = [];
    isPaymentModalOpen.value = false;
    dialog.value = { isOpen: true, type: 'INFO', title: 'Mode Offline Aktif', subtitle: 'IndexedDB Sync Queue', message: 'Koneksi offline. Transaksi berhasil disimpan di browser lokal.', details: { 'Total': 'Rp ' + formatCurrency(grandTotal.value) } };
  } finally {
    isProcessing.value = false;
  }
}

async function syncOfflineOrders() {
  const queue = await getOfflineOrders();
  if (queue.length === 0) return;
  for (const item of queue) {
    try {
      const res = await fetch('http://127.0.0.1:8000/api/pos/checkout', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(item.payload) });
      const json = await res.json();
      if (json.success) await deleteOfflineOrder(item.client_temp_id);
    } catch (err) { console.warn('Sync failed:', item.client_temp_id); }
  }
  await checkOfflineQueue(); await loadProductsFromDB();
}
</script>
