import React from 'react';

interface SectorWorksProps {
  opacity: number;
  isDark?: boolean;
}

export const SectorWorks: React.FC<SectorWorksProps> = ({ opacity, isDark = false }) => {
  return (
    <div 
      className={`absolute max-w-full sm:max-w-2xl left-0 sm:left-6 md:left-14 w-full text-left pointer-events-none px-1 sm:px-0 max-h-[75vh] overflow-y-auto transition-opacity duration-150 ${
        opacity > 0.01 ? 'visible z-20' : 'invisible -z-10'
      }`} 
      style={{ opacity, transform: `translateY(${(1 - opacity) * 20}px)` }}
    >
      {/* Giant Monumental Watermark Digit */}
      <div className={`font-display font-black text-[50px] sm:text-[110px] md:text-[140px] leading-none absolute -top-8 sm:-top-16 -left-1 sm:-left-6 -z-10 select-none transition-colors duration-300 ${
        isDark ? 'text-white/[0.06]' : 'text-slate-900/[0.05]'
      }`}>
        04
      </div>

      <div className={`font-mono-tech text-[8.5px] sm:text-[11px] font-bold tracking-[0.18em] sm:tracking-[0.25em] uppercase mb-1 sm:mb-2 flex items-center gap-1.5 sm:gap-2 ${
        isDark ? 'text-sky-300' : 'text-sky-700'
      }`}>
        <span className="w-1.5 h-1.5 rounded-sm bg-sky-500 shadow-[0_0_6px_#0284c7]" />
        <span className="truncate">PORTFOLIO // PRODUCTION ARCHIVE</span>
      </div>
      <h2 className="font-display text-xl sm:text-4xl md:text-5xl font-black text-glow-title tracking-tight leading-tight uppercase break-words">
        Proyek Unggulan Teruji
      </h2>

      <div className="mt-2.5 sm:mt-4 space-y-2 sm:space-y-2.5 font-technical">
        {/* Project 1: Core ERP */}
        <div className={`p-2 sm:p-3 rounded-xs transition-colors duration-300 pointer-events-auto ${
          isDark 
            ? 'border border-white/20 bg-black/35 backdrop-blur-xs' 
            : 'border border-slate-900/20 bg-white/50 backdrop-blur-xs shadow-xs'
        }`}>
          <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-1 font-display">
            <span className="text-xs sm:text-sm font-bold text-glow-title uppercase break-words">
              Core ERP (Enterprise Resource Planning)
            </span>
            <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold ${
              isDark ? 'text-sky-300' : 'text-sky-700'
            }`}>
              PHP 8.2 &bull; Laravel 10 &bull; Livewire 3 &bull; MySQL
            </span>
          </div>
          <p className={`text-[10.5px] sm:text-xs mt-1 leading-relaxed font-normal text-glow-body ${
            isDark ? 'text-white/90' : 'text-slate-700'
          }`}>
            Sistem Manajemen Enterprise Multi-Outlet Skala Besar: Matrix KPI Realtime, Presensi GPS &amp; Dynamic Shift, Payroll Otomatis, Approval Beban, dan Analisis Keuangan Multi-Role.
          </p>
          <div className="mt-1.5 flex items-center justify-between">
            <span className={`text-[8.5px] sm:text-[9px] font-mono-tech font-bold uppercase tracking-wider ${
              isDark ? 'text-emerald-400' : 'text-emerald-700'
            }`}>
              &bull; PRODUCTION READY
            </span>
            <a
              href="https://erp.cybernovadev.my.id"
              target="_blank"
              rel="noopener noreferrer"
              className={`text-[9.5px] sm:text-[10px] font-mono-tech font-bold flex items-center gap-1 uppercase tracking-wider transition-colors ${
                isDark 
                  ? 'text-sky-300 hover:text-white underline decoration-sky-400/60' 
                  : 'text-sky-700 hover:text-slate-950 underline decoration-sky-700/60'
              }`}
            >
              <span>Akses Live Demo</span>
              <span>&rarr;</span>
            </a>
          </div>
        </div>

        {/* Project 2: CyberNova Smart POS */}
        <div className={`p-2 sm:p-3 rounded-xs transition-colors duration-300 pointer-events-auto ${
          isDark 
            ? 'border border-white/20 bg-black/35 backdrop-blur-xs' 
            : 'border border-slate-900/20 bg-white/50 backdrop-blur-xs shadow-xs'
        }`}>
          <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-1 font-display">
            <span className="text-xs sm:text-sm font-bold text-glow-title uppercase break-words">
              CyberNova Smart POS &mdash; Financial Ledger
            </span>
            <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold ${
              isDark ? 'text-sky-300' : 'text-sky-700'
            }`}>
              Vue 3 &bull; Vite &bull; Laravel 11 &bull; MySQL
            </span>
          </div>
          <p className={`text-[10.5px] sm:text-xs mt-1 leading-relaxed font-normal text-glow-body ${
            isDark ? 'text-white/90' : 'text-slate-700'
          }`}>
            Point of Sale &amp; Financial Ledger mutakhir dengan arsitektur Database-Centric kalkulasi sub-milidetik, telemetri keamanan real-time, RBAC multi-cabang, serta UI luxury glassmorphism.
          </p>
          <div className="mt-1.5 flex items-center justify-between">
            <span className={`text-[8.5px] sm:text-[9px] font-mono-tech font-bold uppercase tracking-wider ${
              isDark ? 'text-emerald-400' : 'text-emerald-700'
            }`}>
              &bull; PRODUCTION READY
            </span>
            <a
              href="https://pos.cybernovadev.my.id"
              target="_blank"
              rel="noopener noreferrer"
              className={`text-[9.5px] sm:text-[10px] font-mono-tech font-bold flex items-center gap-1 uppercase tracking-wider transition-colors ${
                isDark 
                  ? 'text-sky-300 hover:text-white underline decoration-sky-400/60' 
                  : 'text-sky-700 hover:text-slate-950 underline decoration-sky-700/60'
              }`}
            >
              <span>Akses Live Demo</span>
              <span>&rarr;</span>
            </a>
          </div>
        </div>

        {/* Project 3: CyberNova Engineering Team */}
        <div className={`p-2 sm:p-3 rounded-xs transition-colors duration-300 pointer-events-auto ${
          isDark 
            ? 'border border-white/20 bg-black/35 backdrop-blur-xs' 
            : 'border border-slate-900/20 bg-white/50 backdrop-blur-xs shadow-xs'
        }`}>
          <div className="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-0.5 sm:gap-1 font-display">
            <span className="text-xs sm:text-sm font-bold text-glow-title uppercase break-words">
              CyberNova Enterprise Technology Partner
            </span>
            <span className={`font-mono-tech text-[8.5px] sm:text-[10px] font-bold ${
              isDark ? 'text-sky-300' : 'text-sky-700'
            }`}>
              Go &bull; Microservices &bull; Enterprise Web
            </span>
          </div>
          <p className={`text-[10.5px] sm:text-xs mt-1 leading-relaxed font-normal text-glow-body ${
            isDark ? 'text-white/90' : 'text-slate-700'
          }`}>
            Platform resmi kolektif rekayasa perangkat lunak CyberNova: arsitektur sistem enterprise, konsolidasi modul bisnis multi-cabang, dan standar infrastruktur cloud-native berkinerja tinggi.
          </p>
          <div className="mt-1.5 flex items-center justify-between">
            <span className={`text-[8.5px] sm:text-[9px] font-mono-tech font-bold uppercase tracking-wider ${
              isDark ? 'text-sky-400' : 'text-sky-800'
            }`}>
              &bull; OFFICIAL TEAM PORTAL
            </span>
            <a
              href="https://cybernovadev.my.id"
              target="_blank"
              rel="noopener noreferrer"
              className={`text-[9.5px] sm:text-[10px] font-mono-tech font-bold flex items-center gap-1 uppercase tracking-wider transition-colors ${
                isDark 
                  ? 'text-sky-300 hover:text-white underline decoration-sky-400/60' 
                  : 'text-sky-700 hover:text-slate-950 underline decoration-sky-700/60'
              }`}
            >
              <span>Kunjungi CyberNova</span>
              <span>&rarr;</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  );
};
