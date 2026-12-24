'use client';

import React from 'react';
import { ProfileData } from '../lib/api';
import { SectorDisciplines } from './SectorDisciplines';
import { SectorWorks } from './SectorWorks';

interface SceneTypographyProps {
  progress: number;
  profile?: ProfileData;
  isDark?: boolean;
}

export const SceneTypography: React.FC<SceneTypographyProps> = ({ 
  progress, 
  profile,
  isDark = true,
}) => {
  // Rapid Fade-In / Rapid Fade-Out with Extended 100% Opacity Plateau (Trapezoid Curve)
  // s: start fade-in, pStart: start 100% opacity, pEnd: end 100% opacity, e: end fade-out
  const fade = (s: number, pStart: number, pEnd: number, e: number) => {
    if (progress < s || progress > e) return 0;
    if (progress < pStart) return (progress - s) / (pStart - s);
    if (progress <= pEnd) return 1.0; // Stabil 100% opacity jauh lebih lama
    return 1 - (progress - pEnd) / (e - pEnd);
  };

  const op0 = fade(-0.05, 0.01, 0.17, 0.21); // Sector 1 (Overview)
  const op1 = fade(0.19,  0.23, 0.39, 0.43); // Sector 2 (Experience)
  const op2 = fade(0.41,  0.45, 0.63, 0.67); // Sector 3 (Skills & Architecture)
  const op3 = fade(0.65,  0.69, 0.85, 0.89); // Sector 4 (Works & Projects)
  const op4 = fade(0.87,  0.91, 1.05, 1.10); // Sector 5 (Contact & Dispatch)

  const sectorLabel = ['OVERVIEW', 'EXPERIENCE', 'EXPERTISE', 'WORKS', 'CONTACT'];
  const sectorIdx = Math.min(4, Math.floor(progress * 5));

  return (
    <div className={`pointer-events-none fixed inset-0 z-20 flex flex-col justify-between p-3.5 sm:p-8 md:p-12 select-none font-technical overflow-hidden ${
      isDark ? 'theme-dark' : 'theme-light'
    }`}>
      {/* ── TOP EXECUTIVE NAVIGATION (ARCHITECTURAL MONUMENTAL BAR) ── */}
      <header className={`flex items-center pb-2 sm:pb-4 border-b transition-colors duration-300 ${
        isDark ? 'border-white/15' : 'border-slate-900/20'
      }`}>
        <div className="flex items-center gap-2.5 sm:gap-4 py-0.5 w-full min-w-0">
          {/* CyberNova Dev Holographic Emblem */}
          <div className="relative group shrink-0 pointer-events-auto cursor-pointer">
            <div className={`absolute -inset-1 rounded-xl blur-sm opacity-40 transition-all duration-500 group-hover:opacity-100 ${
              isDark ? 'bg-sky-400/40' : 'bg-sky-600/30'
            }`} />
            <div className={`relative w-7 h-7 sm:w-10 sm:h-10 rounded-lg p-1 flex items-center justify-center border transition-all duration-300 shadow-md ${
              isDark 
                ? 'bg-black/60 border-white/20 group-hover:border-sky-400 group-hover:shadow-[0_0_15px_rgba(56,189,248,0.4)]' 
                : 'bg-white/90 border-slate-900/20 group-hover:border-sky-600 group-hover:shadow-[0_4px_12px_rgba(14,165,233,0.25)]'
            }`}>
              <img 
                src="/iconcbrn.png" 
                alt="CyberNova Emblem" 
                className="w-full h-full object-contain filter drop-shadow-[0_1px_3px_rgba(0,0,0,0.4)]"
              />
            </div>
          </div>

          <div className="min-w-0 flex-1">
            <div className="font-display font-black text-xs sm:text-lg md:text-xl tracking-tight leading-none text-glow-title uppercase truncate">
              Wendi Nugraha Nurrahmansyah
            </div>
            <div className="font-mono-tech text-[8.5px] sm:text-[11px] font-medium tracking-wider uppercase mt-1 text-glow-subtle flex items-center gap-1.5 sm:gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-sky-500 shadow-[0_0_8px_#0284c7] animate-pulse shrink-0" />
              <span className="truncate">Amateur Full-Stack Architect &bull; Systems Engineer</span>
            </div>
          </div>
        </div>
      </header>

      {/* ── CENTER EDITORIAL CONTENT ────────────────────── */}
      <div className="relative w-full flex-1 flex items-center justify-center my-auto min-h-0 overflow-hidden">

        {/* ── SECTOR 1: EXECUTIVE EDITORIAL INTRODUCTION ── */}
        <div
          className={`absolute left-0 sm:left-6 md:left-14 w-full sm:max-w-xl text-left pointer-events-none px-0.5 sm:px-0 max-h-[75vh] overflow-y-auto ${
            op0 > 0.01 ? 'visible z-10' : 'invisible -z-10'
          }`}
          style={{
            opacity: op0,
            transform: `translateY(${(1 - op0) * 16}px)`,
            transition: 'opacity 150ms ease-out, transform 150ms ease-out',
          }}
        >
          {/* Giant Monumental Watermark Digit */}
          <div className={`font-display font-black text-[60px] sm:text-[110px] md:text-[140px] leading-none absolute -top-8 sm:-top-16 -left-2 sm:-left-6 -z-10 select-none transition-colors duration-300 ${
            isDark ? 'text-white/[0.06]' : 'text-slate-900/[0.05]'
          }`}>
            01
          </div>

          {/* Blueprint Telemetry Tag */}
          <div className={`flex items-center gap-1.5 mb-1 sm:mb-2 font-mono-tech text-[8.5px] sm:text-[11px] font-bold tracking-[0.18em] sm:tracking-[0.25em] uppercase ${
            isDark ? 'text-sky-300' : 'text-sky-700'
          }`}>
            <span className="w-1.5 h-1.5 rounded-sm bg-sky-500 shadow-[0_0_6px_#0284c7]" />
            <span className="truncate">EXECUTIVE DOSSIER // BLUEPRINT</span>
          </div>

          {/* Grand Clean Name Header */}
          <h1 className="font-display text-xl sm:text-5xl md:text-6xl font-black text-glow-title tracking-tight leading-[1.05] uppercase break-words">
            Wendi Nugraha
            <br />
            <span className={`font-bold text-lg sm:text-4xl md:text-5xl tracking-normal break-words ${
              isDark ? 'text-white/95' : 'text-slate-800'
            }`}>
              Nurrahmansyah
            </span>
          </h1>

          {/* Sub-headline Tags */}
          <div className={`mt-1.5 sm:mt-3 flex flex-wrap items-center gap-1 sm:gap-2 font-mono-tech text-[9.5px] sm:text-xs md:text-sm font-bold tracking-wide sm:tracking-widest uppercase ${
            isDark ? 'text-sky-300' : 'text-sky-700'
          }`}>
            <span>System Architect</span>
            <span className={isDark ? 'text-white/40' : 'text-slate-400'}>/</span>
            <span>Full-Stack Engineer</span>
          </div>

          {/* Full Professional Bio */}
          <div className="mt-3 sm:mt-5 space-y-2 sm:space-y-3 max-w-lg font-technical">
            <p className="text-xs sm:text-[15px] font-medium leading-relaxed text-glow-body">
              Arsitek Sistem dan Full-Stack Engineer berpengalaman yang menguasai ekosistem dari optimasi sistem tingkat rendah (Linux &amp; IoT) hingga{' '}
              <span className={`font-bold underline decoration-2 underline-offset-4 text-glow-title ${
                isDark ? 'decoration-sky-400' : 'decoration-sky-600'
              }`}>
                mikroservis Golang
              </span>{' '}
              dan keamanan aplikasi.
            </p>

            <p className={`hidden sm:block text-xs sm:text-sm font-normal leading-relaxed text-glow-body ${
              isDark ? 'text-white/90' : 'text-slate-700'
            }`}>
              Berfokus pada efisiensi brutal dan eksekusi presisi, saya memiliki rekam jejak dalam merancang infrastruktur IT berskala besar: mulai dari{' '}
              <span className={`font-bold underline decoration-2 underline-offset-4 text-glow-title ${
                isDark ? 'decoration-sky-400' : 'decoration-sky-600'
              }`}>
                sistem ERP &amp; core banking
              </span>
              , modul absensi digital berbasis{' '}
              <span className={`font-bold underline decoration-2 underline-offset-4 text-glow-title ${
                isDark ? 'decoration-sky-400' : 'decoration-sky-600'
              }`}>
                biometrik facial AI
              </span>
              , hingga analisis psikometri.
            </p>

            <p className={`font-mono-tech text-[10px] sm:text-xs font-semibold tracking-wide uppercase leading-relaxed pt-0.5 sm:pt-1 ${
              isDark ? 'text-sky-200' : 'text-sky-800 font-bold'
            }`}>
              &mdash; Menghadirkan standar rekayasa perangkat lunak tanpa kompromi untuk menyelesaikan tantangan bisnis paling kompleks.
            </p>
          </div>
        </div>

        {/* SECTOR 2: Career History & Work Experience (MONUMENTAL ARCHIVAL LEDGER) */}
        <div 
          className={`absolute max-w-full sm:max-w-2xl left-0 sm:left-6 md:left-14 w-full text-left pointer-events-none px-1 sm:px-0 max-h-[75vh] overflow-y-auto ${
            op1 > 0.01 ? 'visible z-10' : 'invisible -z-10'
          }`}
          style={{ opacity: op1, transform: `translateY(${(1-op1)*20}px)` }}
        >
          {/* Giant Monumental Watermark Digit */}
          <div className={`font-display font-black text-[50px] sm:text-[110px] md:text-[140px] leading-none absolute -top-8 sm:-top-16 -left-1 sm:-left-6 -z-10 select-none transition-colors duration-300 ${
            isDark ? 'text-white/[0.06]' : 'text-slate-900/[0.05]'
          }`}>
            02
          </div>

          <div className={`font-mono-tech text-[8.5px] sm:text-[11px] font-bold tracking-[0.18em] sm:tracking-[0.25em] uppercase mb-1 sm:mb-2 flex items-center gap-1.5 sm:gap-2 ${
            isDark ? 'text-sky-300' : 'text-sky-700'
          }`}>
            <span className="w-1.5 h-1.5 rounded-sm bg-sky-500 shadow-[0_0_6px_#0284c7]" />
            <span className="truncate">ARCHIVAL LEDGER // CHRONICLE</span>
          </div>
          <h2 className="font-display text-xl sm:text-4xl md:text-5xl font-black text-glow-title tracking-tight leading-tight uppercase break-words">
            Perjalanan Karier Profesional
          </h2>
          
          <div className="mt-2.5 sm:mt-5 space-y-2 sm:space-y-3.5 font-technical">
            {/* Milestone 1: CyberNova Dev & Systems Architect */}
            <div className={`pl-2.5 sm:pl-3.5 py-0.5 border-l-2 ${
              isDark ? 'border-sky-400/80' : 'border-sky-600'
            }`}>
              <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline font-display gap-0.5 sm:gap-0">
                <span className="text-xs sm:text-base md:text-lg font-bold text-glow-title uppercase break-words">
                  Founder &amp; Lead Systems Architect &mdash; CyberNova Dev
                </span>
                <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold shrink-0 sm:ml-2 ${
                  isDark ? 'text-sky-300' : 'text-sky-700'
                }`}>2024 &mdash; PRESENT</span>
              </div>
              <div className={`font-mono-tech text-[9.5px] sm:text-[11px] font-medium mt-0.5 ${
                isDark ? 'text-sky-200' : 'text-sky-800 font-semibold'
              }`}>Enterprise Software, Microservices &amp; Digital Ecosystems</div>
              <p className={`text-[10.5px] sm:text-xs md:text-sm text-glow-body mt-1 sm:mt-1.5 leading-relaxed font-normal ${
                isDark ? 'text-white/90' : 'text-slate-700'
              }`}>
                Mendirikan CyberNova Dev; merancang solusi arsitektur perangkat lunak enterprise, sistem Core ERP multi-outlet terintegrasi, modular Smart POS, dan arsitektur microservices berkinerja tinggi.
              </p>
            </div>

            {/* Milestone 2: Bank Mandiri */}
            <div className={`pl-2.5 sm:pl-3.5 py-0.5 border-l-2 ${
              isDark ? 'border-white/40' : 'border-slate-800/40'
            }`}>
              <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline font-display gap-0.5 sm:gap-0">
                <span className="text-xs sm:text-base md:text-lg font-bold text-glow-title uppercase break-words">
                  Commercial &amp; Consumer Banking Specialist &mdash; Bank Mandiri
                </span>
                <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold shrink-0 sm:ml-2 ${
                  isDark ? 'text-white/70' : 'text-slate-600'
                }`}>10/2024 &mdash; 08/2026</span>
              </div>
              <div className={`font-mono-tech text-[9.5px] sm:text-[11px] font-medium mt-0.5 ${
                isDark ? 'text-white/70' : 'text-slate-600 font-semibold'
              }`}>Financial Services, Portfolio Operations &amp; Risk Compliance</div>
              <p className={`text-[10.5px] sm:text-xs md:text-sm text-glow-body mt-1 sm:mt-1.5 leading-relaxed font-normal ${
                isDark ? 'text-white/90' : 'text-slate-700'
              }`}>
                Mengelola portofolio nasabah reguler, eksekusi pembiayaan terstruktur, mitigasi risiko kredit perbankan, serta analisis kebutuhan operasional bisnis komersial.
              </p>
            </div>

            {/* Milestone 3: BPR Kredit Mandiri & BFI Finance */}
            <div className={`pl-2.5 sm:pl-3.5 py-0.5 border-l-2 ${
              isDark ? 'border-white/25' : 'border-slate-800/25'
            }`}>
              <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline font-display gap-0.5 sm:gap-0">
                <span className="text-xs sm:text-base md:text-lg font-bold text-glow-title uppercase break-words">
                  Credit &amp; Agency Specialist &mdash; BPR Kredit Mandiri &bull; BFI
                </span>
                <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold shrink-0 sm:ml-2 ${
                  isDark ? 'text-white/60' : 'text-slate-500'
                }`}>2019 &mdash; 2024</span>
              </div>
              <div className={`font-mono-tech text-[9.5px] sm:text-[11px] font-medium mt-0.5 ${
                isDark ? 'text-white/60' : 'text-slate-600 font-semibold'
              }`}>Credit Underwriting, Agency Acquisition &amp; Risk Analysis</div>
              <p className={`text-[10.5px] sm:text-xs md:text-sm text-glow-body mt-1 sm:mt-1.5 leading-relaxed font-normal ${
                isDark ? 'text-white/90' : 'text-slate-700'
              }`}>
                5+ tahun di industri perbankan &amp; multifinance: memimpin akuisisi mitra agen, uji kelayakan debitur, dan manajemen risiko kredit—fondasi mendalam untuk logika ERP finansial enterprise.
              </p>
            </div>
          </div>
        </div>

        {/* SECTOR 3: Deep Technical Disciplines & Skills (SYSTEM MATRIX) */}
        <SectorDisciplines opacity={op2} isDark={isDark} />

        {/* SECTOR 4: Selected Real-World Works & Case Studies (SYSTEM ARCHIVE) */}
        <SectorWorks opacity={op3} isDark={isDark} />

        {/* SECTOR 5: Direct Contact, Collaboration & Dispatch (TRANSMISSION DISPATCH) */}
        <div 
          className={`absolute max-w-full sm:max-w-xl left-0 sm:left-6 md:left-14 w-full text-left pointer-events-none px-1 sm:px-0 max-h-[75vh] overflow-y-auto ${
            op4 > 0.01 ? 'visible z-10' : 'invisible -z-10'
          }`}
          style={{ opacity: op4, transform: `translateY(${(1-op4)*20}px)` }}
        >
          {/* Giant Monumental Watermark Digit */}
          <div className={`font-display font-black text-[50px] sm:text-[110px] md:text-[140px] leading-none absolute -top-8 sm:-top-16 -left-1 sm:-left-6 -z-10 select-none transition-colors duration-300 ${
            isDark ? 'text-white/[0.06]' : 'text-slate-900/[0.05]'
          }`}>
            05
          </div>

          <div className={`font-mono-tech text-[8.5px] sm:text-[11px] font-bold tracking-[0.18em] sm:tracking-[0.25em] uppercase mb-1 sm:mb-2 flex items-center gap-1.5 sm:gap-2 ${
            isDark ? 'text-sky-300' : 'text-sky-700'
          }`}>
            <span className="w-1.5 h-1.5 rounded-sm bg-sky-500 shadow-[0_0_6px_#0284c7]" />
            <span className="truncate">KONTAK &bull; KERJASAMA</span>
          </div>
          <h2 className="font-display text-xl sm:text-4xl md:text-5xl font-black text-glow-title tracking-tight leading-tight uppercase break-words">
            Hubungi Saya Langsung
          </h2>
          <p className="mt-1.5 sm:mt-3 text-xs sm:text-sm leading-relaxed font-normal text-glow-body font-technical">
            Punya ide proyek, kebutuhan pembuatan sistem aplikasi, atau ingin berdiskusi? Jangan ragu untuk mengirimkan pesan melalui formulir di bawah.
          </p>

          <div className="mt-2.5 sm:mt-5 space-y-1.5 sm:space-y-2 text-xs font-technical">
            <div className={`flex items-center gap-2 border-b pb-1 sm:pb-1.5 font-mono-tech ${
              isDark ? 'border-white/15' : 'border-slate-900/15'
            }`}>
              <span className={`text-[8.5px] sm:text-[10px] w-18 sm:w-24 uppercase tracking-wider font-bold shrink-0 ${
                isDark ? 'text-sky-300' : 'text-sky-700'
              }`}>LOKASI:</span>
              <span className="text-glow-body text-[10.5px] sm:text-xs truncate">Karawang &bull; Indonesia (Tersedia Remote)</span>
            </div>
            <div className={`flex items-center gap-2 border-b pb-1 sm:pb-1.5 font-mono-tech ${
              isDark ? 'border-white/15' : 'border-slate-900/15'
            }`}>
              <span className={`text-[8.5px] sm:text-[10px] w-18 sm:w-24 uppercase tracking-wider font-bold shrink-0 ${
                isDark ? 'text-sky-300' : 'text-sky-700'
              }`}>KATEGORI:</span>
              <span className="text-glow-body text-[10.5px] sm:text-xs truncate">Enterprise System, ERP &amp; Full-Stack Dev</span>
            </div>
            <div className={`flex items-center gap-2 border-b pb-1 sm:pb-1.5 font-mono-tech ${
              isDark ? 'border-white/15' : 'border-slate-900/15'
            }`}>
              <span className={`text-[8.5px] sm:text-[10px] w-18 sm:w-24 uppercase tracking-wider font-bold shrink-0 ${
                isDark ? 'text-sky-300' : 'text-sky-700'
              }`}>STATUS:</span>
              <span className="font-black text-glow-title uppercase text-[10px] sm:text-xs truncate text-emerald-400">SIAP BEKERJA SAMA</span>
            </div>
          </div>

          <div className={`mt-2.5 sm:mt-4 font-mono-tech text-[9.5px] sm:text-[11px] flex items-center gap-1.5 ${
            isDark ? 'text-sky-300' : 'text-sky-800 font-bold'
          }`}>
            <span>&rarr;</span>
            <span className="truncate">Silakan isi formulir di samping untuk mengirim pesan.</span>
          </div>
        </div>
      </div>

      {/* ── BOTTOM EXECUTIVE STATUS BAR (ARCHITECTURAL METRIC BAR) ── */}
      <footer className={`flex justify-between items-center text-[10px] sm:text-xs font-mono-tech border-t pt-2 sm:pt-3 transition-colors duration-300 ${
        isDark ? 'border-white/15 text-white' : 'border-slate-900/20 text-slate-900'
      }`}>
        <div className="flex items-center gap-2 sm:gap-3 py-0.5">
          <span className="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-sky-500 shadow-[0_0_8px_#0284c7] animate-pulse shrink-0" />
          <span className="text-glow-title font-bold tracking-wider uppercase text-[10px] sm:text-xs">
            SEKTOR {sectorIdx + 1}
          </span>
          <span className={`font-medium ${isDark ? 'text-sky-300' : 'text-sky-700 font-bold'}`}>({(progress * 100).toFixed(0)}%)</span>
        </div>

        <div className="flex items-center gap-2 sm:gap-4 py-0.5">
          <div className={`w-20 sm:w-48 h-1 rounded-full overflow-hidden ${
            isDark ? 'bg-white/20' : 'bg-slate-900/20'
          }`}>
            <div
              className="h-full bg-sky-500 shadow-[0_0_8px_#0284c7] transition-all duration-100"
              style={{ width: `${Math.max(2, progress * 100)}%` }}
            />
          </div>
          <a
            href="/admin/login"
            className={`pointer-events-auto text-glow-title font-bold transition-colors uppercase tracking-wider text-[9px] sm:text-[10px] px-2 py-0.5 sm:px-2.5 sm:py-1 border rounded-xs ${
              isDark 
                ? 'border-white/20 hover:border-white/60 bg-black/20 hover:text-sky-300' 
                : 'border-slate-900/25 hover:border-slate-900 bg-white/40 hover:text-sky-700 shadow-xs'
            }`}
          >
            Admin
          </a>
        </div>
      </footer>
    </div>
  );
};

