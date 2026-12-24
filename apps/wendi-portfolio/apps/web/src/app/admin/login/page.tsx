'use client';

import React, { useState } from 'react';
import { useRouter } from 'next/navigation';
import { loginAdmin } from '../../../lib/api';

export default function AdminLoginPage() {
  const router = useRouter();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleLogin = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError('');

    try {
      const res = await loginAdmin(username, password);
      if (res.success && res.data?.token) {
        localStorage.setItem('monolith_jwt', res.data.token);
        router.push('/admin');
      } else {
        setError(res.error || 'Authentication rejected by security guard.');
      }
    } catch {
      setError('Connection to auth engine timed out.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="w-screen h-screen flex items-center justify-center bg-obsidian text-gypsum font-mono p-4">
      <div className="w-full max-w-sm border border-[#EDEDED]/20 bg-[#0E0E0E] p-8 shadow-2xl">
        <div className="border-b border-[#EDEDED]/10 pb-4 mb-6 flex items-center gap-3.5">
          <div className="w-10 h-10 rounded-xs p-1 border border-[#EDEDED]/25 bg-[#141414] flex items-center justify-center shrink-0 shadow-md">
            <img src="/iconcbrn.png" alt="Login Emblem" className="w-full h-full object-contain" />
          </div>
          <div>
            <h1 className="text-xs font-bold tracking-monolith text-[#EDEDED]">
              // COMMAND_CENTER // AUTH
            </h1>
            <p className="text-[10px] text-dimGypsum mt-0.5">
              SEALED RUNTIME OPERATOR ACCESS
            </p>
          </div>
        </div>

        <form onSubmit={handleLogin} className="space-y-4">
          <div>
            <label className="block text-[10px] text-dimGypsum mb-1 tracking-widest">
              OPERATOR ID
            </label>
            <input
              type="text"
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              required
              className="w-full bg-[#050505] border border-[#EDEDED]/20 px-3 py-2 text-xs text-[#EDEDED] focus:border-[#EDEDED] outline-none"
            />
          </div>

          <div>
            <label className="block text-[10px] text-dimGypsum mb-1 tracking-widest">
              PASSKEY
            </label>
            <input
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
              className="w-full bg-[#050505] border border-[#EDEDED]/20 px-3 py-2 text-xs text-[#EDEDED] focus:border-[#EDEDED] outline-none"
            />
          </div>

          {error && (
            <div className="text-[10px] text-red-400 font-bold">
              ERR: {error}
            </div>
          )}

          <button
            type="submit"
            disabled={loading}
            className="w-full py-2.5 bg-[#EDEDED] text-obsidian text-xs font-bold tracking-ultra hover:bg-white transition-colors disabled:opacity-50"
          >
            {loading ? 'VERIFYING WITH ARGON2ID...' : 'ESTABLISH SESSION'}
          </button>
        </form>

        <div className="mt-6 pt-4 border-t border-[#EDEDED]/10 text-center">
          <a
            href="/"
            className="text-[10px] text-dimGypsum hover:text-[#EDEDED] transition-colors"
          >
            &larr; RETURN TO MONOLITH
          </a>
        </div>
      </div>
    </div>
  );
}
