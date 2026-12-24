'use client';

import React from 'react';
import { CompetencyData } from '../lib/api';

interface DossierViewerProps {
  progress: number;
  competencies: CompetencyData[];
}

export const DossierViewer: React.FC<DossierViewerProps> = ({ progress, competencies }) => {
  // Visible during Scene 2 (Armory, progress 0.45-0.70) and Scene 3 (Archive, progress 0.70-0.90)
  const isArmory = progress >= 0.42 && progress < 0.68;
  const isArchive = progress >= 0.68 && progress <= 0.90;

  if (!isArmory && !isArchive) return null;

  const filtered = isArmory
    ? competencies.filter((c) => c.category === 'CORE_ENGINEERING' || c.category === 'GRAPHICS_SPATIAL')
    : competencies.filter((c) => c.category === 'HARDENING' || c.category === 'INFRASTRUCTURE');

  return (
    <div className="fixed inset-x-0 bottom-24 z-20 flex justify-center px-6 pointer-events-auto font-mono">
      <div className="w-full max-w-4xl bg-obsidian/90 border border-[#EDEDED]/20 backdrop-blur-md p-6 shadow-2xl transition-all duration-300">
        <div className="flex justify-between items-center border-b border-[#EDEDED]/10 pb-3 mb-4">
          <div className="text-[11px] tracking-ultra text-[#EDEDED]">
            {isArmory ? '// SYSTEM_CAPABILITIES_MANIFEST' : '// PRODUCTION_ARCHIVE_VERIFIED'}
          </div>
          <div className="text-[10px] text-dimGypsum">
            RECORDS: {filtered.length} // ALLOCATION: 0 HEAP
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {filtered.map((item) => (
            <div
              key={item.id}
              className="border border-[#EDEDED]/10 p-3 hover:border-[#EDEDED]/40 transition-colors bg-[#0D0D0D]/60"
            >
              <div className="flex justify-between items-center">
                <span className="text-xs font-semibold text-[#EDEDED]">{item.designation}</span>
                <span className="text-[10px] text-dimGypsum">{item.proficiency}%</span>
              </div>
              <div className="mt-2 w-full bg-graphite h-1">
                <div
                  className="bg-[#EDEDED] h-full"
                  style={{ width: `${item.proficiency}%` }}
                />
              </div>
              {item.metadata && (
                <div className="mt-2 text-[9px] text-[#EDEDED]/50 truncate">
                  METADATA: {item.metadata}
                </div>
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};
