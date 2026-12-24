import { UserProfile, ShopItem, InventoryItem } from '../types';

export class ShopUI {
  private user: UserProfile;
  private apiBase: string;
  private onProfileUpdated?: (user: UserProfile) => void;
  private currentTab: 'shop' | 'inventory' = 'shop';
  private shopCatalog: ShopItem[] = [];
  private userInventory: InventoryItem[] = [];

  constructor(user: UserProfile, onProfileUpdated?: (user: UserProfile) => void) {
    this.user = user;
    this.apiBase = window.location.port === '3005' ? `http://${window.location.hostname}:3006` : '';
    this.onProfileUpdated = onProfileUpdated;
    this.init();
  }

  private init(): void {
    const btnOpenShop = document.getElementById('btn-open-shop');
    const modalShop = document.getElementById('modal-shop');
    const closeModalShop = document.getElementById('close-modal-shop');
    const tabShop = document.getElementById('tab-shop-catalog');
    const tabInventory = document.getElementById('tab-shop-inventory');

    btnOpenShop?.addEventListener('click', () => {
      this.open();
    });

    closeModalShop?.addEventListener('click', () => {
      if (modalShop) modalShop.style.display = 'none';
    });

    tabShop?.addEventListener('click', () => {
      this.switchTab('shop');
    });

    tabInventory?.addEventListener('click', () => {
      this.switchTab('inventory');
    });
  }

  public open(): void {
    const modalShop = document.getElementById('modal-shop');
    if (!modalShop) return;
    modalShop.style.display = 'flex';
    this.updateCoinsDisplay();
    this.fetchData();
  }

  private switchTab(tab: 'shop' | 'inventory'): void {
    this.currentTab = tab;
    const tabShop = document.getElementById('tab-shop-catalog');
    const tabInventory = document.getElementById('tab-shop-inventory');
    const paneShop = document.getElementById('pane-shop-catalog');
    const paneInventory = document.getElementById('pane-shop-inventory');

    if (tab === 'shop') {
      tabShop?.classList.add('active');
      tabInventory?.classList.remove('active');
      if (paneShop) paneShop.style.display = 'block';
      if (paneInventory) paneInventory.style.display = 'none';
      this.renderShop();
    } else {
      tabShop?.classList.remove('active');
      tabInventory?.classList.add('active');
      if (paneShop) paneShop.style.display = 'none';
      if (paneInventory) paneInventory.style.display = 'block';
      this.renderInventory();
    }
  }

  private updateCoinsDisplay(): void {
    const shopCoinsEl = document.getElementById('shop-coins-val');
    if (shopCoinsEl) shopCoinsEl.textContent = String(this.user.coins || 0);

    const profileCoinsEl = document.getElementById('profile-coins');
    if (profileCoinsEl) profileCoinsEl.textContent = String(this.user.coins || 0);
  }

  private async fetchData(): Promise<void> {
    await Promise.all([this.fetchProfile(), this.fetchShop(), this.fetchInventory()]);
    this.updateCoinsDisplay();
    if (this.currentTab === 'shop') {
      this.renderShop();
    } else {
      this.renderInventory();
    }
  }

  private async fetchProfile(): Promise<void> {
    try {
      const res = await fetch(`${this.apiBase}/api/profile?userId=${this.user.id}`);
      const data = await res.json();
      if (data.success && data.user) {
        this.user.coins = data.user.coins;
        this.user.activeHat = data.user.activeHat;
        this.user.activeTitle = data.user.activeTitle;
        this.user.activePet = data.user.activePet;
        this.user.activeAvatar = data.user.activeAvatar || 'default';
        localStorage.setItem('kamon_user', JSON.stringify(this.user));
      }
    } catch (err) {
      console.error('Failed to load profile in shop:', err);
    }
  }

  private async fetchShop(): Promise<void> {
    try {
      const res = await fetch(`${this.apiBase}/api/shop/items`);
      const data = await res.json();
      if (data.success && Array.isArray(data.items)) {
        this.shopCatalog = data.items;
      }
    } catch (err) {
      console.error('Failed to load shop:', err);
    }
  }

  private async fetchInventory(): Promise<void> {
    try {
      const res = await fetch(`${this.apiBase}/api/inventory?userId=${this.user.id}`);
      const data = await res.json();
      if (data.success && Array.isArray(data.inventory)) {
        this.userInventory = data.inventory;
      }
    } catch (err) {
      console.error('Failed to load inventory:', err);
    }
  }

  private isOwned(itemId: string): boolean {
    if (itemId === 'straw_hat') return true; // Starter item default owned
    return this.userInventory.some((inv) => inv.itemId === itemId);
  }

  private renderShop(): void {
    const container = document.getElementById('shop-grid-items');
    if (!container) return;

    container.innerHTML = '';
    this.shopCatalog.forEach((item) => {
      const owned = this.isOwned(item.id);
      const isAffordable = (this.user.coins || 0) >= item.price;

      let catBadge = 'Aksesori';
      if (item.category === 'badge') catBadge = '🏷️ Gelar & Badge';
      else if (item.category === 'fashion') catBadge = '👕 Fashion 3D';
      else if (item.category === 'pet') catBadge = '🐾 Peliharaan 3D';
      else if (item.category === 'avatar') catBadge = '👤 Karakter 3D';

      const isUnavailable = item.unavailable;

      const card = document.createElement('div');
      card.className = 'shop-item-card';
      card.innerHTML = `
        <div style="font-size: 0.68rem; color: #ff8c42; font-weight: 800; margin-bottom: 4px; text-transform: uppercase;">${catBadge}</div>
        <div class="shop-item-emoji">${item.emoji}</div>
        <div class="shop-item-info">
          <div class="shop-item-title">${item.name}</div>
          <div class="shop-item-desc">${item.description}</div>
          <div class="shop-item-price-row">
            <span class="shop-price-tag">${isUnavailable ? 'EKSKLUSIF' : (item.price === 0 ? 'GRATIS' : `🪙 ${item.price}`)}</span>
            ${
              owned
                ? `<span class="badge-owned">Sudah Dimiliki</span>`
                : isUnavailable
                ? `<span style="font-size: 0.7rem; font-weight: 700; color: #e74c3c; background: rgba(231,76,60,0.15); padding: 3px 8px; border-radius: 999px;">Unavailable</span>`
                : `<button class="btn-buy ${!isAffordable ? 'disabled' : ''}" data-id="${item.id}">Beli</button>`
            }
          </div>
        </div>
      `;

      if (!owned && !isUnavailable) {
        const buyBtn = card.querySelector('.btn-buy:not(.disabled)');
        buyBtn?.addEventListener('click', (e) => {
          e.stopPropagation();
          this.buyItem(item);
        });
      }

      container.appendChild(card);
    });
  }

  private renderInventory(): void {
    const container = document.getElementById('inventory-grid-items');
    if (!container) return;

    container.innerHTML = '';

    // Always include starter avatar & starter hat
    const allItems: Array<{ id: string; name: string; emoji: string; category: string; description: string }> = [
      { id: 'default', name: 'Default Kamon', emoji: '🌰', category: 'avatar', description: 'Avatar acorn starter warga pulau' },
      { id: 'straw_hat', name: 'Topi Jerami', emoji: '👒', category: 'hat', description: 'Topi starter warga pulau' }
    ];

    this.userInventory.forEach((inv) => {
      if (inv.itemId !== 'straw_hat' && inv.itemId !== 'default') {
        allItems.push({
          id: inv.itemId,
          name: inv.name,
          emoji: inv.emoji,
          category: inv.itemType,
          description: inv.description
        });
      }
    });

    allItems.forEach((item) => {
      const isFashion = item.category === 'fashion' || item.category === 'hat';
      const isBadge = item.category === 'badge' || item.category === 'title';
      const isPet = item.category === 'pet';
      const isAvatar = item.category === 'avatar';

      const isEquipped =
        (isFashion && this.user.activeHat === item.id) ||
        (isBadge && this.user.activeTitle === item.id) ||
        (isPet && this.user.activePet === item.id) ||
        (isAvatar && (this.user.activeAvatar || 'default') === item.id);

      let categoryBadgeLabel = 'Aksesori';
      if (isBadge) categoryBadgeLabel = '🏷️ Gelar & Badge';
      else if (isFashion) categoryBadgeLabel = '👕 Fashion 3D';
      else if (isPet) categoryBadgeLabel = '🐾 Peliharaan 3D';
      else if (isAvatar) categoryBadgeLabel = '👤 Karakter 3D';

      const card = document.createElement('div');
      card.className = `inventory-item-card ${isEquipped ? 'equipped' : ''}`;
      card.innerHTML = `
        <div style="font-size: 0.68rem; color: #ff8c42; font-weight: 800; margin-bottom: 4px; text-transform: uppercase;">${categoryBadgeLabel}</div>
        <div class="shop-item-emoji">${item.emoji}</div>
        <div class="shop-item-info">
          <div class="shop-item-title">${item.name} ${isEquipped ? '✓' : ''}</div>
          <div class="shop-item-desc">${item.description}</div>
          <div style="margin-top: 8px;">
            <button class="btn-equip ${isEquipped ? 'active' : ''}" data-id="${item.id}" data-cat="${item.category}">
              ${isEquipped ? 'Sedang Digunakan' : (isPet ? 'Ajak Jalan' : (isAvatar ? 'Gunakan Karakter' : 'Pakai'))}
            </button>
          </div>
        </div>
      `;

      const equipBtn = card.querySelector('.btn-equip');
      equipBtn?.addEventListener('click', () => {
        this.equipItem(item.id, item.category);
      });

      container.appendChild(card);
    });
  }

  private async buyItem(item: ShopItem): Promise<void> {
    try {
      const res = await fetch(`${this.apiBase}/api/shop/buy`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ userId: this.user.id, itemId: item.id }),
      });
      const data = await res.json();
      if (data.success) {
        this.user.coins = data.coins;
        this.updateCoinsDisplay();
        this.showToast(data.message || `Berhasil membeli ${item.name}! 🎉`);
        localStorage.setItem('kamon_user', JSON.stringify(this.user));
        await this.fetchInventory();
        this.renderShop();
      } else {
        this.showToast(data.message || 'Gagal membeli item');
      }
    } catch (err) {
      this.showToast('Gagal terhubung ke server');
    }
  }

  private async equipItem(itemId: string, category: string): Promise<void> {
    let newHat = this.user.activeHat;
    let newTitle = this.user.activeTitle || 'none';
    let newPet = this.user.activePet || 'none';
    let newAvatar = this.user.activeAvatar || 'default';

    if (category === 'fashion' || category === 'hat') {
      newHat = this.user.activeHat === itemId ? 'none' : itemId;
    } else if (category === 'badge' || category === 'title') {
      newTitle = this.user.activeTitle === itemId ? 'none' : itemId;
    } else if (category === 'pet') {
      newPet = this.user.activePet === itemId ? 'none' : itemId;
    } else if (category === 'avatar') {
      newAvatar = itemId;
    }

    try {
      const res = await fetch(`${this.apiBase}/api/profile/update`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          userId: this.user.id,
          username: this.user.username,
          activeHat: newHat,
          activeTitle: newTitle,
          activePet: newPet,
          activeAvatar: newAvatar,
        }),
      });
      const data = await res.json();
      if (data.success && data.user) {
        this.user.activeHat = data.user.activeHat;
        this.user.activeTitle = data.user.activeTitle;
        this.user.activePet = data.user.activePet;
        this.user.activeAvatar = data.user.activeAvatar || newAvatar;
        localStorage.setItem('kamon_user', JSON.stringify(this.user));

        const hatBadge = document.getElementById('profile-hat-badge');
        const hatNameEl = document.getElementById('profile-hat-name');
        if (hatBadge) {
          const item = this.shopCatalog.find((i) => i.id === this.user.activeHat);
          hatBadge.textContent = item ? item.emoji : '👒';
        }
        if (hatNameEl) {
          const item = this.shopCatalog.find((i) => i.id === this.user.activeHat);
          hatNameEl.textContent = item ? item.name : 'Topi Jerami';
        }

        const toastText = category === 'pet' 
          ? (newPet !== 'none' ? 'Peliharaan diajak jalan-jalan! 🐾' : 'Peliharaan beristirahat di rumah.')
          : category === 'avatar'
          ? 'Karakter berhasil diubah! 👤✨'
          : 'Perlengkapan berhasil diubah! ✨';
        this.showToast(toastText);
        this.onProfileUpdated?.(this.user);
        this.renderInventory();
      } else {
        this.showToast(data.message || 'Gagal mengubah perlengkapan');
      }
    } catch (err) {
      this.showToast('Gagal terhubung ke server');
    }
  }

  private showToast(msg: string): void {
    const toastEl = document.getElementById('toast-msg');
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.style.display = 'block';
    setTimeout(() => {
      toastEl.style.display = 'none';
    }, 3500);
  }
}
