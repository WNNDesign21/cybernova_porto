import { UserProfile } from '../types';

export class AppModals {
  private user: UserProfile;
  private apiBase: string;
  private audioCtx: AudioContext | null = null;
  private isRadioPlaying = false;
  private radioTimer: any = null;

  constructor(user: UserProfile) {
    this.user = user;
    this.apiBase = window.location.port === '3005' ? `http://${window.location.hostname}:3006` : '';
    this.setupFriendsModal();
    this.setupProfileModal();
    this.setupRadio();
    this.setupLogout();
  }

  private setupLogout(): void {
    const btnLogout = document.getElementById('btn-logout');
    btnLogout?.addEventListener('click', () => {
      if (confirm('Apakah kamu yakin ingin keluar dari Pulau Kamon?')) {
        localStorage.removeItem('kamon_user');
        window.location.reload();
      }
    });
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

  private setupRadio(): void {
    const radioToggleBtn = document.getElementById('btn-radio-toggle');
    if (!radioToggleBtn) return;

    radioToggleBtn.addEventListener('click', () => {
      this.isRadioPlaying = !this.isRadioPlaying;
      if (this.isRadioPlaying) {
        this.startLofiAmbience();
        radioToggleBtn.classList.add('playing');
        radioToggleBtn.innerHTML = `🔊<span class="hud-tooltip">Radio: Aktif</span>`;
        this.showToast('Memutar Lofi & Api Unggun 🎶');
      } else {
        this.stopLofiAmbience();
        radioToggleBtn.classList.remove('playing');
        radioToggleBtn.innerHTML = `📻<span class="hud-tooltip">Radio Lofi</span>`;
        this.showToast('Radio dimatikan');
      }
    });
  }

  private startLofiAmbience(): void {
    if (!this.audioCtx) {
      this.audioCtx = new (window.AudioContext || (window as any).webkitAudioContext)();
    }
    if (this.audioCtx.state === 'suspended') {
      this.audioCtx.resume();
    }

    const bufferSize = this.audioCtx.sampleRate * 2;
    const noiseBuffer = this.audioCtx.createBuffer(1, bufferSize, this.audioCtx.sampleRate);
    const output = noiseBuffer.getChannelData(0);
    for (let i = 0; i < bufferSize; i++) {
      output[i] = (Math.random() * 2 - 1) * 0.04;
    }
    const whiteNoise = this.audioCtx.createBufferSource();
    whiteNoise.buffer = noiseBuffer;
    whiteNoise.loop = true;

    const noiseFilter = this.audioCtx.createBiquadFilter();
    noiseFilter.type = 'lowpass';
    noiseFilter.frequency.value = 650;

    const noiseGain = this.audioCtx.createGain();
    noiseGain.gain.value = 0.35;

    whiteNoise.connect(noiseFilter);
    noiseFilter.connect(noiseGain);
    noiseGain.connect(this.audioCtx.destination);
    whiteNoise.start();

    const chords = [
      [261.63, 329.63, 392.00, 493.88], // Cmaj7
      [220.00, 261.63, 329.63, 392.00], // Am7
      [174.61, 220.00, 261.63, 329.63], // Fmaj7
      [196.00, 246.94, 293.66, 392.00]  // G7
    ];
    let chordIdx = 0;

    const playChord = () => {
      if (!this.isRadioPlaying || !this.audioCtx) return;
      const notes = chords[chordIdx % chords.length];
      chordIdx++;

      notes.forEach((freq) => {
        const osc = this.audioCtx!.createOscillator();
        const gain = this.audioCtx!.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, this.audioCtx!.currentTime);

        gain.gain.setValueAtTime(0.001, this.audioCtx!.currentTime);
        gain.gain.linearRampToValueAtTime(0.045, this.audioCtx!.currentTime + 0.8);
        gain.gain.exponentialRampToValueAtTime(0.0001, this.audioCtx!.currentTime + 3.8);

        osc.connect(gain);
        gain.connect(this.audioCtx!.destination);

        osc.start();
        osc.stop(this.audioCtx!.currentTime + 4.0);
      });

      this.radioTimer = setTimeout(playChord, 3800);
    };

    playChord();
  }

  private stopLofiAmbience(): void {
    if (this.radioTimer) clearTimeout(this.radioTimer);
    if (this.audioCtx && this.audioCtx.state === 'running') {
      this.audioCtx.suspend();
    }
  }

  private setupFriendsModal(): void {
    const modalFriends = document.getElementById('modal-friends');
    const btnOpenFriends = document.getElementById('btn-open-friends');
    const closeModalFriends = document.getElementById('close-modal-friends');
    const inputFriendId = document.getElementById('input-friend-id') as HTMLInputElement;
    const btnAddFriendById = document.getElementById('btn-add-friend-by-id');
    const friendListContainer = document.getElementById('friend-list-container');

    if (!modalFriends || !btnOpenFriends || !closeModalFriends) return;

    btnOpenFriends.addEventListener('click', () => {
      modalFriends.style.display = 'flex';
      this.loadFriendsList(friendListContainer);
    });
    closeModalFriends.addEventListener('click', () => {
      modalFriends.style.display = 'none';
    });

    btnAddFriendById?.addEventListener('click', async () => {
      const friendId = inputFriendId?.value.trim();
      if (!friendId) return;

      try {
        const res = await fetch(`${this.apiBase}/api/friends/add`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ userId: this.user.id, friendId }),
        });
        const data = await res.json();
        this.showToast(data.message || 'Selesai!');
        if (inputFriendId) inputFriendId.value = '';
        this.loadFriendsList(friendListContainer);
      } catch (err) {
        this.showToast('Gagal menambahkan teman');
      }
    });
  }

  private async loadFriendsList(container: HTMLElement | null): Promise<void> {
    if (!container) return;
    try {
      const res = await fetch(`${this.apiBase}/api/friends?userId=${this.user.id}`);
      const data = await res.json();
      if (data.success && data.friends && data.friends.length > 0) {
        container.innerHTML = '';
        data.friends.forEach((f: any) => {
          const card = document.createElement('div');
          card.className = 'friend-card';
          card.innerHTML = `
            <div>
              <div style="font-weight: 800; font-size: 0.95rem;">${f.username}</div>
              <div style="font-size: 0.75rem; color: #ff8c42; font-weight: 700;">#${f.id}</div>
            </div>
            <span class="${f.isOnline ? 'friend-online' : 'friend-offline'}">
              ${f.isOnline ? '<span class="badge-dot"></span> Online' : '● Offline'}
            </span>
          `;
          container.appendChild(card);
        });
      } else {
        container.innerHTML = '<div style="color: #8b949e; text-align: center; font-size: 0.85rem; padding: 16px;">Belum ada teman. Ajak berkenalan di pulau!</div>';
      }
    } catch (err) {
      console.error('Failed to load friends:', err);
    }
  }

  private setupProfileModal(): void {
    const modalProfile = document.getElementById('modal-profile');
    const userProfilePill = document.getElementById('user-profile-pill');
    const closeModalProfile = document.getElementById('close-modal-profile');
    const profileNameEl = document.getElementById('profile-name');
    const profileTagEl = document.getElementById('profile-tag');
    const profileCoinsEl = document.getElementById('profile-coins');
    const profileHatNameEl = document.getElementById('profile-hat-name');
    const profileAvatarBubble = document.getElementById('profile-avatar-bubble');
    const profileBioInput = document.getElementById('profile-bio-input') as HTMLInputElement;
    const btnSaveProfile = document.getElementById('btn-save-profile');
    const colorSwatches = document.querySelectorAll('.color-swatch');

    if (!modalProfile || !userProfilePill || !closeModalProfile) return;

    let selectedColor = this.user.color || 0x4a90e2;

    const updateColorSwatchUI = (colorHex: number) => {
      colorSwatches.forEach((swatch) => {
        const swColorStr = (swatch as HTMLElement).dataset.color;
        if (swColorStr && parseInt(swColorStr) === colorHex) {
          swatch.classList.add('active');
        } else {
          swatch.classList.remove('active');
        }
      });
      if (profileAvatarBubble) {
        const hexStr = '#' + colorHex.toString(16).padStart(6, '0');
        profileAvatarBubble.style.background = hexStr;
        profileAvatarBubble.style.boxShadow = `0 8px 24px ${hexStr}77`;
      }
    };

    userProfilePill.addEventListener('click', async () => {
      // 1. Show modal immediately with current local data
      if (profileNameEl) profileNameEl.textContent = this.user.username;
      if (profileTagEl) profileTagEl.textContent = '#' + this.user.id;
      const profileTitleNameEl = document.getElementById('profile-title-name');
      const profilePetNameEl = document.getElementById('profile-pet-name');
      const profileAvatarNameEl = document.getElementById('profile-avatar-name');

      const formatAvatar = (a?: string) => {
        if (!a || a === 'default') return 'Default Acorn 🌰';
        if (a === 'char_women') return 'Char Women 👩';
        return a;
      };

      const formatTitle = (t?: string) => {
        if (!t || t === 'none') return 'Warga Baru';
        if (t === 'title_sultan') return 'Sultan ⭐';
        if (t === 'title_veteran') return 'Veteran 🔥';
        if (t === 'title_pantai') return 'Warga Pantai 🌴';
        if (t === 'title_santai') return 'Santai Abis 😎';
        return t;
      };

      const formatPet = (p?: string) => {
        if (!p || p === 'none') return 'Belum Ada';
        if (p.includes('kucing')) return 'Kucing Nongkrong 🐱';
        if (p.includes('anjing')) return 'Anjing Loyal 🐶';
        return p;
      };

      if (profileCoinsEl) profileCoinsEl.textContent = String(this.user.coins || 100);
      if (profileBioInput) profileBioInput.value = this.user.bio || 'Warga santai Pulau Kamon 🏝️';
      if (profileHatNameEl) profileHatNameEl.textContent = this.user.activeHat === 'straw_hat' ? 'Topi Jerami' : (this.user.activeHat || 'Topi Jerami');
      if (profileTitleNameEl) profileTitleNameEl.textContent = formatTitle(this.user.activeTitle);
      if (profilePetNameEl) profilePetNameEl.textContent = formatPet(this.user.activePet);
      if (profileAvatarNameEl) profileAvatarNameEl.textContent = formatAvatar(this.user.activeAvatar);

      selectedColor = this.user.color || 0x4a90e2;
      updateColorSwatchUI(selectedColor);
      modalProfile.style.display = 'flex';

      // 2. Fetch fresh live profile data from backend server
      try {
        const res = await fetch(`${this.apiBase}/api/profile?userId=${this.user.id}`);
        const data = await res.json();
        if (data.success && data.user) {
          this.user.coins = data.user.coins;
          this.user.bio = data.user.bio;
          this.user.color = data.user.color;
          this.user.activeHat = data.user.activeHat;
          this.user.activeTitle = data.user.activeTitle;
          this.user.activePet = data.user.activePet;
          this.user.activeAvatar = data.user.activeAvatar || 'default';
          localStorage.setItem('kamon_user', JSON.stringify(this.user));

          if (profileCoinsEl) profileCoinsEl.textContent = String(this.user.coins);
          if (profileBioInput) profileBioInput.value = this.user.bio || '';
          if (profileHatNameEl) profileHatNameEl.textContent = this.user.activeHat === 'straw_hat' ? 'Topi Jerami' : (this.user.activeHat || 'none');
          if (profileTitleNameEl) profileTitleNameEl.textContent = formatTitle(this.user.activeTitle);
          if (profilePetNameEl) profilePetNameEl.textContent = formatPet(this.user.activePet);
          if (profileAvatarNameEl) profileAvatarNameEl.textContent = formatAvatar(this.user.activeAvatar);
          updateColorSwatchUI(this.user.color);
        }
      } catch (err) {
        console.error('Failed to refresh profile from DB:', err);
      }
    });

    closeModalProfile.addEventListener('click', () => {
      modalProfile.style.display = 'none';
    });

    colorSwatches.forEach((swatch) => {
      swatch.addEventListener('click', () => {
        const colorVal = (swatch as HTMLElement).dataset.color;
        if (colorVal) {
          selectedColor = parseInt(colorVal);
          updateColorSwatchUI(selectedColor);
        }
      });
    });

    btnSaveProfile?.addEventListener('click', async () => {
      const newBio = profileBioInput?.value.trim();
      btnSaveProfile.textContent = 'Menyimpan... ⏳';
      (btnSaveProfile as HTMLButtonElement).disabled = true;

      try {
        const res = await fetch(`${this.apiBase}/api/profile/update`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            userId: this.user.id,
            username: this.user.username,
            bio: newBio,
            color: selectedColor,
            activeHat: this.user.activeHat || 'straw_hat',
          }),
        });
        const data = await res.json();
        if (data.success && data.user) {
          this.user.bio = data.user.bio;
          this.user.color = data.user.color;
          localStorage.setItem('kamon_user', JSON.stringify(this.user));
          this.showToast('Profil berhasil diperbarui! ✨');
          modalProfile.style.display = 'none';
        } else {
          this.showToast(data.message || 'Gagal menyimpan');
        }
      } catch (err) {
        this.showToast('Gagal terhubung ke server');
      } finally {
        btnSaveProfile.textContent = 'Simpan Perubahan ✨';
        (btnSaveProfile as HTMLButtonElement).disabled = false;
      }
    });
  }
}
