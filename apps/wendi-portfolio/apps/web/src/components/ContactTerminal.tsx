'use client';

import React, { useState } from 'react';
import { submitTransmission } from '../lib/api';

interface ContactTerminalProps {
  progress: number;
  isDark?: boolean;
}

export const ContactTerminal: React.FC<ContactTerminalProps> = ({ progress, isDark = false }) => {
  // Only activate during Sector 4 (progress 0.88 - 1.00)
  const isVisible = progress >= 0.88;

  const [callsign, setCallsign] = useState('');
  const [vector, setVector] = useState('');
  const [payload, setPayload] = useState('');
  const [status, setStatus] = useState<'IDLE' | 'TRANSMITTING' | 'SENT' | 'ERROR'>('IDLE');
  const [errorMessage, setErrorMessage] = useState('');

  if (!isVisible) return null;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!callsign || !vector || !payload) {
      setStatus('ERROR');
      setErrorMessage('ALL FIELDS ARE REQUIRED');
      return;
    }

    setStatus('TRANSMITTING');
    try {
      const res = await submitTransmission({ callsign, vector, payload });
      if (res.success) {
        setStatus('SENT');
        setCallsign('');
        setVector('');
        setPayload('');
      } else {
        setStatus('ERROR');
        setErrorMessage(res.error || 'TRANSMISSION FAILED');
      }
    } catch {
      setStatus('ERROR');
      setErrorMessage('CONNECTION ERROR');
    }
  };

  return (
    <div className="fixed inset-x-2 sm:inset-x-auto sm:right-8 md:right-12 bottom-12 sm:bottom-14 z-30 flex justify-center sm:justify-end pointer-events-auto font-technical">
      <div className={`w-full max-w-sm sm:max-w-md p-3 sm:p-4 border rounded-xs backdrop-blur-md transition-colors duration-300 max-h-[82vh] overflow-y-auto ${
        isDark ? 'border-white/20 bg-black/60 shadow-[0_8px_32px_rgba(0,0,0,0.6)]' : 'border-slate-900/20 bg-white/85 shadow-lg'
      }`}>
        <div className={`flex justify-between items-center border-b pb-2 mb-2.5 ${
          isDark ? 'border-white/20' : 'border-slate-900/15'
        }`}>
          <div className="flex items-center gap-2.5">
            <div className={`w-7 h-7 rounded-xs p-0.5 border flex items-center justify-center shrink-0 ${
              isDark ? 'bg-black/60 border-white/20' : 'bg-white/90 border-slate-900/20 shadow-xs'
            }`}>
              <img src="/iconcbrn.png" alt="Emblem" className="w-full h-full object-contain" />
            </div>
            <div>
              <span className={`text-xs sm:text-sm font-display font-bold tracking-tight block uppercase ${
                isDark ? 'text-white' : 'text-slate-900'
              }`}>
                Kirim Pesan Langsung
              </span>
              <span className={`text-[9px] sm:text-[10px] font-mono-tech ${
                isDark ? 'text-white/70' : 'text-slate-600 font-medium'
              }`}>
                Terkirim langsung ke database pribadi saya
              </span>
            </div>
          </div>
          <span className={`text-[9px] sm:text-[10px] font-mono-tech font-bold tracking-widest uppercase flex items-center gap-1.5 ${
            isDark ? 'text-sky-300' : 'text-sky-700'
          }`}>
            <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 shadow-[0_0_6px_#10b981] animate-pulse" />
            TERHUBUNG
          </span>
        </div>

        {status === 'SENT' ? (
          <div className="py-6 text-center">
            <div className="w-8 h-8 mx-auto mb-2 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-base">
              ✓
            </div>
            <div className="text-sm font-display font-bold text-glow-title tracking-tight">
              Pesan Berhasil Terkirim!
            </div>
            <p className={`text-[11px] mt-1 ${isDark ? 'text-white/70' : 'text-slate-600'}`}>
              Terima kasih! Pesan Anda sudah saya terima dan akan segera saya balas.
            </p>
            <button
              onClick={() => setStatus('IDLE')}
              className="mt-4 px-4 py-1.5 border border-sky-400/40 text-xs font-mono-tech font-bold rounded-xs hover:bg-sky-500/10 transition-colors uppercase"
            >
              Kirim Pesan Lain
            </button>
          </div>
        ) : (
          <form onSubmit={handleSubmit} className="space-y-3 font-technical">
            <div>
              <label className={`block text-[10px] font-mono-tech font-bold mb-1 tracking-wider uppercase ${
                isDark ? 'text-sky-300' : 'text-sky-800'
              }`}>
                Nama Lengkap / Perusahaan
              </label>
              <input
                type="text"
                value={callsign}
                onChange={(e) => setCallsign(e.target.value)}
                placeholder="Contoh: Budi Santoso / PT Maju Bersama"
                className={`w-full px-3 py-1.5 text-xs placeholder:opacity-50 focus:outline-none transition-colors font-medium rounded-xs border ${
                  isDark 
                    ? 'bg-black/50 border-white/25 text-white focus:border-sky-400 placeholder:text-white/40' 
                    : 'bg-white/80 border-slate-900/30 text-slate-950 focus:border-sky-600 placeholder:text-slate-500 shadow-2xs'
                }`}
              />
            </div>
            <div>
              <label className={`block text-[10px] font-mono-tech font-bold mb-1 tracking-wider uppercase ${
                isDark ? 'text-sky-300' : 'text-sky-800'
              }`}>
                Kontak Anda (Email / No. WhatsApp)
              </label>
              <input
                type="text"
                value={vector}
                onChange={(e) => setVector(e.target.value)}
                placeholder="Contoh: budi@gmail.com / 08123456789"
                className={`w-full px-3 py-1.5 text-xs placeholder:opacity-50 focus:outline-none transition-colors font-medium rounded-xs border ${
                  isDark 
                    ? 'bg-black/50 border-white/25 text-white focus:border-sky-400 placeholder:text-white/40' 
                    : 'bg-white/80 border-slate-900/30 text-slate-950 focus:border-sky-600 placeholder:text-slate-500 shadow-2xs'
                }`}
              />
            </div>
            <div>
              <label className={`block text-[10px] font-mono-tech font-bold mb-1 tracking-wider uppercase ${
                isDark ? 'text-sky-300' : 'text-sky-800'
              }`}>
                Isi Pesan / Penawaran Proyek
              </label>
              <textarea
                rows={3}
                value={payload}
                onChange={(e) => setPayload(e.target.value)}
                placeholder="Tuliskan kebutuhan proyek, pertanyaan, atau pesan Anda di sini..."
                className={`w-full px-3 py-1.5 text-xs placeholder:opacity-50 focus:outline-none transition-colors font-medium resize-none rounded-xs border ${
                  isDark 
                    ? 'bg-black/50 border-white/25 text-white focus:border-sky-400 placeholder:text-white/40' 
                    : 'bg-white/80 border-slate-900/30 text-slate-950 focus:border-sky-600 placeholder:text-slate-500 shadow-2xs'
                }`}
              />
            </div>

            {status === 'ERROR' && (
              <div className="text-[10px] font-mono-tech text-rose-500 font-bold tracking-wider">
                Gagal: {errorMessage}
              </div>
            )}

            <button
              type="submit"
              disabled={status === 'TRANSMITTING'}
              className={`w-full py-2 text-xs font-mono-tech font-bold tracking-widest transition-colors uppercase rounded-xs border cursor-pointer ${
                isDark
                  ? 'border-sky-400/50 bg-sky-500/15 hover:bg-sky-500/30 text-white'
                  : 'border-sky-600/50 bg-sky-600/20 hover:bg-sky-600/35 text-slate-950 shadow-xs'
              }`}
            >
              {status === 'TRANSMITTING' ? 'MENGIRIM PESAN...' : 'KIRIM PESAN SEKARANG'}
            </button>
          </form>
        )}
      </div>
    </div>
  );
};
