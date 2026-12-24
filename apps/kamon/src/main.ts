import { UserProfile } from './types';
import { KamonGame } from './KamonGame';
import { AppModals } from './ui/AppModals';
import { AuthGate } from './ui/AuthGate';

// 1. DOM Elements
const gateOverlay = document.getElementById('gate-overlay')!;
const displayUsernameEl = document.getElementById('display-username')!;
const displayUserIdEl = document.getElementById('display-user-id')!;

// 2. Orchestrate Game Launch
function launchGame(user: UserProfile): void {
  gateOverlay.style.display = 'none';
  displayUsernameEl.textContent = user.username;
  displayUserIdEl.textContent = '#' + user.id;

  // Initialize Modular 3D Kamon Hangout & Audio Modals
  new KamonGame(user);
  new AppModals(user);
}

// 3. Entry point bootstrap
const savedUser = AuthGate.getSavedUser();
if (savedUser) {
  launchGame(savedUser);
} else {
  gateOverlay.style.display = 'flex';
  new AuthGate((user) => launchGame(user));
}
