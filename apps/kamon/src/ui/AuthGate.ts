import { UserProfile } from '../types';

export class AuthGate {
  private static apiBase = window.location.port === '3005' ? `http://${window.location.hostname}:3006` : '';
  private onAuthenticated: (user: UserProfile) => void;

  constructor(onAuthenticated: (user: UserProfile) => void) {
    this.onAuthenticated = onAuthenticated;
    this.setupTabSwitching();
    this.setupGoogleAuth();
    this.setupManualAuth();
  }

  public static getSavedUser(): UserProfile | null {
    const saved = localStorage.getItem('kamon_user');
    if (!saved) return null;
    try {
      return JSON.parse(saved);
    } catch (_) {
      return null;
    }
  }

  public static showToast(msg: string): void {
    const toastEl = document.getElementById('toast-msg');
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.style.display = 'block';
    setTimeout(() => { toastEl.style.display = 'none'; }, 3500);
  }

  private setupTabSwitching(): void {
    const tabBtnLogin = document.getElementById('tab-btn-login');
    const tabBtnRegister = document.getElementById('tab-btn-register');
    const formLoginPane = document.getElementById('form-login-pane');
    const formRegisterPane = document.getElementById('form-register-pane');
    const authDividerText = document.getElementById('auth-divider-text');

    tabBtnLogin?.addEventListener('click', () => {
      tabBtnLogin.classList.add('active');
      tabBtnRegister?.classList.remove('active');
      if (formLoginPane) formLoginPane.style.display = 'block';
      if (formRegisterPane) formRegisterPane.style.display = 'none';
      if (authDividerText) authDividerText.textContent = 'ATAU DENGAN EMAIL / AKUN';
    });

    tabBtnRegister?.addEventListener('click', () => {
      tabBtnRegister.classList.add('active');
      tabBtnLogin?.classList.remove('active');
      if (formLoginPane) formLoginPane.style.display = 'none';
      if (formRegisterPane) formRegisterPane.style.display = 'block';
      if (authDividerText) authDividerText.textContent = 'ATAU DAFTAR DENGAN FORM';
    });

    document.getElementById('btn-logout')?.addEventListener('click', () => {
      localStorage.removeItem('kamon_user');
      window.location.reload();
    });
  }

  private setupGoogleAuth(): void {
    (window as any).handleGoogleCredentialResponse = async (response: any) => {
      if (!response?.credential) return AuthGate.showToast('Gagal menerima token Google');
      try {
        const res = await fetch(`${AuthGate.apiBase}/api/auth/google`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ credential: response.credential }),
        });
        const data = await res.json();
        if (data.success && data.user) {
          const user: UserProfile = {
            id: data.user.id,
            username: data.user.username,
            color: data.user.color,
            activeHat: data.user.activeHat,
            coins: data.user.coins,
            bio: data.user.bio || 'Warga santai Pulau Kamon 🏝️',
            sessionToken: data.user.sessionToken || '',
          };
          localStorage.setItem('kamon_user', JSON.stringify(user));
          this.onAuthenticated(user);
        } else {
          AuthGate.showToast(data.message || 'Gagal login Google');
        }
      } catch (_) {
        AuthGate.showToast('Gagal menghubungi server database');
      }
    };
  }

  private setupManualAuth(): void {
    const loginId = document.getElementById('login-identifier') as HTMLInputElement;
    const loginPass = document.getElementById('login-password') as HTMLInputElement;
    document.getElementById('btn-submit-login')?.addEventListener('click', async () => {
      const identifier = loginId?.value.trim();
      const password = loginPass?.value;
      if (!identifier || !password) return AuthGate.showToast('Harap isi akun & password!');
      try {
        const res = await fetch(`${AuthGate.apiBase}/api/auth/login`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ identifier, password }),
        });
        const data = await res.json();
        if (data.success && data.user) {
          const user: UserProfile = {
            id: data.user.id,
            username: data.user.username,
            color: data.user.color,
            activeHat: data.user.activeHat,
            coins: data.user.coins,
            bio: data.user.bio || 'Warga santai Pulau Kamon 🏝️',
            sessionToken: data.user.sessionToken || '',
          };
          localStorage.setItem('kamon_user', JSON.stringify(user));
          this.onAuthenticated(user);
        } else {
          AuthGate.showToast(data.message || 'Email atau password salah');
        }
      } catch (_) {
        AuthGate.showToast('Gagal menghubungi server');
      }
    });

    const regUser = document.getElementById('reg-username') as HTMLInputElement;
    const regEmail = document.getElementById('reg-email') as HTMLInputElement;
    const regPass = document.getElementById('reg-password') as HTMLInputElement;
    const regConf = document.getElementById('reg-confirm-password') as HTMLInputElement;
    document.getElementById('btn-submit-register')?.addEventListener('click', async () => {
      const username = regUser?.value.trim();
      const email = regEmail?.value.trim();
      const password = regPass?.value;
      const confirmPassword = regConf?.value;
      if (!username || !email || !password || !confirmPassword) return AuthGate.showToast('Semua kolom wajib diisi!');
      if (password !== confirmPassword) return AuthGate.showToast('Password tidak cocok!');
      try {
        const res = await fetch(`${AuthGate.apiBase}/api/auth/register`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            username,
            email,
            password,
            color: parseInt((document.getElementById('reg-selected-color') as HTMLInputElement)?.value || '0x4a90e2', 16),
          }),
        });
        const data = await res.json();
        if (data.success && data.user) {
          const user: UserProfile = {
            id: data.user.id,
            username: data.user.username,
            color: data.user.color,
            activeHat: data.user.activeHat,
            coins: data.user.coins,
            bio: data.user.bio || 'Warga baru Pulau Kamon 🏝️',
            sessionToken: data.user.sessionToken || '',
          };
          localStorage.setItem('kamon_user', JSON.stringify(user));
          this.onAuthenticated(user);
        } else {
          AuthGate.showToast(data.message || 'Pendaftaran gagal');
        }
      } catch (_) {
        AuthGate.showToast('Gagal menghubungi server');
      }
    });
  }
}
