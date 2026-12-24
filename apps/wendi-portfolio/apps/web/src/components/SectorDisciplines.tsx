'use client';

import React, { useState } from 'react';
import { CYBERNOVA_SKILLS, SkillItem } from '../lib/skillsData';

interface SectorDisciplinesProps {
  opacity: number;
  isDark?: boolean;
}

export const SectorDisciplines: React.FC<SectorDisciplinesProps> = ({ opacity, isDark = false }) => {
  const [activeTab, setActiveTab] = useState<'all' | 'languages' | 'frameworks' | 'databases' | 'tools'>('all');

  const filteredSkills = activeTab === 'all' 
    ? CYBERNOVA_SKILLS 
    : CYBERNOVA_SKILLS.filter(s => s.category === activeTab);

  const tabs = [
    { id: 'all', label: 'SEMUA (22)' },
    { id: 'languages', label: 'LANGUAGES' },
    { id: 'frameworks', label: 'FRAMEWORKS' },
    { id: 'databases', label: 'DATABASES' },
    { id: 'tools', label: 'DEVOPS & TOOLS' },
  ] as const;

  return (
    <div 
      className={`absolute max-w-full sm:max-w-2xl right-0 sm:right-6 md:right-14 w-full text-left pointer-events-none px-1 sm:px-0 max-h-[75vh] overflow-y-auto transition-opacity duration-150 ${
        opacity > 0.01 ? 'visible z-20' : 'invisible -z-10'
      }`} 
      style={{ opacity, transform: `translateY(${(1 - opacity) * 20}px)` }}
    >
      {/* Giant Monumental Watermark Digit */}
      <div className={`font-display font-black text-[50px] sm:text-[110px] md:text-[140px] leading-none absolute -top-8 sm:-top-16 -right-1 sm:-right-6 -z-10 select-none transition-colors duration-300 ${
        isDark ? 'text-white/[0.06]' : 'text-slate-900/[0.05]'
      }`}>
        03
      </div>

      <div className={`font-mono-tech text-[8.5px] sm:text-[11px] font-bold tracking-[0.18em] sm:tracking-[0.25em] uppercase mb-1 sm:mb-2 flex items-center gap-1.5 sm:gap-2 ${
        isDark ? 'text-sky-300' : 'text-sky-700'
      }`}>
        <span className="w-1.5 h-1.5 rounded-sm bg-sky-500 shadow-[0_0_6px_#0284c7]" />
        <span className="truncate">TECH STACK // CAPABILITIES</span>
      </div>

      <div className="flex flex-wrap items-baseline justify-between gap-1 sm:gap-2">
        <h2 className="font-display text-xl sm:text-4xl md:text-5xl font-black text-glow-title tracking-tight leading-tight uppercase break-words">
          Keahlian &amp; Tools Inti
        </h2>
        <span className={`font-mono-tech text-[9px] sm:text-[10px] font-bold ${
          isDark ? 'text-sky-300' : 'text-sky-700'
        }`}>
          22 Modul Siap Tempur
        </span>
      </div>

      {/* Interactive Minimalist Filter Pills */}
      <div className="mt-2.5 sm:mt-3 flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1.5 pointer-events-auto select-none no-scrollbar relative z-30 touch-pan-x">
        {tabs.map(tab => {
          const isActive = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setActiveTab(tab.id);
              }}
              className={`px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full text-[10px] sm:text-[11px] font-mono-tech font-bold uppercase tracking-wider transition-all cursor-pointer whitespace-nowrap border touch-manipulation relative select-none ${
                isActive
                  ? isDark
                    ? 'bg-sky-500 text-slate-950 border-sky-400 shadow-[0_0_12px_rgba(56,189,248,0.4)]'
                    : 'bg-slate-950 text-white border-slate-950 shadow-xs'
                  : isDark
                    ? 'bg-black/40 text-white/80 border-white/20 hover:border-white/50 active:bg-white/10 hover:text-white'
                    : 'bg-white/80 text-slate-700 border-slate-900/20 hover:border-slate-900/50 active:bg-slate-100 hover:text-slate-950 shadow-2xs'
              }`}
            >
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Grid of Compact Architectural Skill Cards */}
      <div className="mt-2 sm:mt-3 grid grid-cols-2 sm:grid-cols-3 gap-1.5 sm:gap-2 max-h-[300px] sm:max-h-[360px] overflow-y-auto pr-1 pointer-events-auto select-none font-technical">
        {filteredSkills.map((skill) => (
          <div
            key={skill.id}
            className={`p-2 sm:p-2.5 rounded-xs transition-all duration-200 border flex flex-col justify-between ${
              isDark 
                ? 'border-white/15 bg-black/40 hover:border-sky-400/60 hover:bg-black/60' 
                : 'border-slate-900/15 bg-white/60 hover:border-slate-900/40 hover:bg-white/80 shadow-xs'
            }`}
          >
            <div>
              <div className="flex items-center justify-between gap-1.5 mb-1">
                {/* SVG Brand Icon */}
                <div 
                  className="w-4 h-4 sm:w-5 sm:h-5 shrink-0 transition-transform duration-200"
                  style={{ color: skill.color }}
                  dangerouslySetInnerHTML={{ __html: skill.iconSvg }}
                />
                {/* Proficiency Badge */}
                <span className={`text-[8px] sm:text-[9px] font-mono-tech font-extrabold px-1 py-0.2 rounded-2xs ${
                  isDark ? 'text-sky-300 bg-sky-950/60' : 'text-sky-800 bg-sky-100'
                }`}>
                  {skill.proficiency}%
                </span>
              </div>

              <div className="font-display font-bold text-[11px] sm:text-xs text-glow-title uppercase leading-tight truncate">
                {skill.name}
              </div>
            </div>

            <div className={`text-[9px] sm:text-[10px] mt-1 font-mono-tech truncate ${
              isDark ? 'text-white/60' : 'text-slate-600'
            }`}>
              {skill.role}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};
