'use client';

import React, { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { fetchManifest, updateEngineConfig, fetchAdminTransmissions, EngineConfigData } from '../../lib/api';

export default function AdminDashboardPage() {
  const router = useRouter();
  const [token, setToken] = useState<string | null>(null);
  const [config, setConfig] = useState<EngineConfigData | null>(null);
  const [transmissions, setTransmissions] = useState<any[]>([]);
  const [saving, setSaving] = useState(false);
  const [loadingTransmissions, setLoadingTransmissions] = useState(false);
  const [statusMsg, setStatusMsg] = useState('');

  const loadTransmissions = async (jwtToken: string) => {
    setLoadingTransmissions(true);
    try {
      const res = await fetchAdminTransmissions(jwtToken);
      if (res?.success && Array.isArray(res.data)) {
        setTransmissions(res.data);
      } else if (res?.error && res.error.includes('expired')) {
        localStorage.removeItem('monolith_jwt');
        router.push('/admin/login');
      }
    } catch {
      // API error fallback
    } finally {
      setLoadingTransmissions(false);
    }
  };

  useEffect(() => {
    const savedToken = localStorage.getItem('monolith_jwt');
    if (!savedToken) {
      router.push('/admin/login');
      return;
    }
    setToken(savedToken);

    // Fetch live config & transmissions
    fetchManifest().then((data) => {
      if (data?.engine_config) setConfig(data.engine_config);
    });

    loadTransmissions(savedToken);

    // Auto-polling inbox every 3 seconds to sync incoming visitor messages in realtime
    const pollTimer = setInterval(() => {
      loadTransmissions(savedToken);
    }, 3000);

    return () => clearInterval(pollTimer);
  }, [router]);

  const handleUpdate = async () => {
    if (!token || !config) return;
    setSaving(true);
    setStatusMsg('');

    try {
      const res = await updateEngineConfig(token, config);
      if (res?.success) {
        setStatusMsg('CACHE INVALIDATED & MEMORY SYNCHRONIZED INSTANTLY.');
      } else {
        setStatusMsg('MUTATION REJECTED: ' + (res?.error || 'Unknown error'));
      }
    } catch {
      setStatusMsg('API COMMUNICATION ERROR.');
    } finally {
      setSaving(false);
    }
  };

  const handleLogout = () => {
    localStorage.removeItem('monolith_jwt');
    router.push('/admin/login');
  };

  if (!config) {
    return (
      <div className="w-screen h-screen flex items-center justify-center bg-obsidian text-gypsum font-mono text-xs">
        INITIALIZING COMMAND LINK...
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-obsidian text-gypsum font-mono p-6 md:p-12">
      {/* Header */}
      <div className="max-w-6xl mx-auto flex justify-between items-center border-b border-[#EDEDED]/20 pb-4 mb-8">
        <div className="flex items-center gap-3.5">
          <div className="w-9 h-9 rounded-xs p-1 border border-[#EDEDED]/30 bg-[#161616] flex items-center justify-center shrink-0 shadow-md">
            <img src="/iconcbrn.png" alt="Admin Emblem" className="w-full h-full object-contain" />
          </div>
          <div>
            <h1 className="text-sm font-bold tracking-monolith text-[#EDEDED]">
              // MONOLITH // COMMAND CENTER
            </h1>
            <p className="text-[10px] text-dimGypsum mt-0.5">
              RUNTIME UNIFORMS & TRANSMISSION LOGS
            </p>
          </div>
        </div>
        <div className="flex gap-4 items-center">
          <a
            href="/"
            className="text-[10px] text-dimGypsum hover:text-[#EDEDED] border border-[#EDEDED]/20 px-3 py-1.5 transition-colors"
          >
            VIEW CANVAS
          </a>
          <button
            onClick={handleLogout}
            className="text-[10px] bg-[#EDEDED] text-obsidian px-3 py-1.5 font-bold hover:bg-white transition-colors"
          >
            TERMINATE SESSION
          </button>
        </div>
      </div>

      <div className="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-2 gap-8">
        {/* Sliders: Dynamic Uniforms */}
        <div className="border border-[#EDEDED]/20 bg-[#0C0C0C] p-6 shadow-xl">
          <div className="text-xs font-bold tracking-ultra text-[#EDEDED] border-b border-[#EDEDED]/10 pb-3 mb-6">
            // SHADER UNIFORMS & PHYSICS CONTROLLER
          </div>

          <div className="space-y-5">
            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>PARTICLE COUNT</span>
                <span className="text-[#EDEDED] font-bold">{config.particle_count.toLocaleString()}</span>
              </div>
              <input
                type="range"
                min={20000}
                max={150000}
                step={5000}
                value={config.particle_count}
                onChange={(e) => setConfig({ ...config, particle_count: parseInt(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>

            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>PARTICLE SIZE (PT)</span>
                <span className="text-[#EDEDED] font-bold">{config.particle_size.toFixed(2)}</span>
              </div>
              <input
                type="range"
                min={0.5}
                max={4.0}
                step={0.1}
                value={config.particle_size}
                onChange={(e) => setConfig({ ...config, particle_size: parseFloat(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>

            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>NOISE INTENSITY</span>
                <span className="text-[#EDEDED] font-bold">{config.noise_intensity.toFixed(2)}</span>
              </div>
              <input
                type="range"
                min={0.0}
                max={1.5}
                step={0.05}
                value={config.noise_intensity}
                onChange={(e) => setConfig({ ...config, noise_intensity: parseFloat(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>

            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>DISPLACEMENT SCALE</span>
                <span className="text-[#EDEDED] font-bold">{config.displacement_scale.toFixed(2)}</span>
              </div>
              <input
                type="range"
                min={0.2}
                max={2.5}
                step={0.05}
                value={config.displacement_scale}
                onChange={(e) => setConfig({ ...config, displacement_scale: parseFloat(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>

            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>CAMERA DAMPING LERP</span>
                <span className="text-[#EDEDED] font-bold">{config.camera_damping.toFixed(3)}</span>
              </div>
              <input
                type="range"
                min={0.01}
                max={0.2}
                step={0.005}
                value={config.camera_damping}
                onChange={(e) => setConfig({ ...config, camera_damping: parseFloat(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>

            <div>
              <div className="flex justify-between text-xs mb-1">
                <span>GYPSUM ROUGHNESS</span>
                <span className="text-[#EDEDED] font-bold">{config.gypsum_roughness.toFixed(2)}</span>
              </div>
              <input
                type="range"
                min={0.1}
                max={1.0}
                step={0.05}
                value={config.gypsum_roughness}
                onChange={(e) => setConfig({ ...config, gypsum_roughness: parseFloat(e.target.value) })}
                className="w-full accent-[#EDEDED]"
              />
            </div>
          </div>

          {statusMsg && (
            <div className="mt-5 text-[10px] text-green-400 font-bold border border-green-500/30 p-2 bg-green-950/20">
              {statusMsg}
            </div>
          )}

          <button
            onClick={handleUpdate}
            disabled={saving}
            className="mt-6 w-full py-2.5 bg-[#EDEDED] text-obsidian text-xs font-bold tracking-monolith hover:bg-white transition-colors disabled:opacity-50"
          >
            {saving ? 'SYNCHRONIZING WITH RAM...' : 'COMMIT CHANGES & FLUSH CACHE'}
          </button>
        </div>

        {/* Transmissions Log Inbox */}
        <div className="border border-[#EDEDED]/20 bg-[#0C0C0C] p-6 shadow-xl">
          <div className="flex justify-between items-center border-b border-[#EDEDED]/10 pb-3 mb-6">
            <div>
              <span className="text-xs font-bold tracking-ultra text-[#EDEDED] block">
                // TRANSMISSION LOGS INBOX
              </span>
              <span className="text-[10px] text-dimGypsum">
                TOTAL: {transmissions.length} RECORD(S)
              </span>
            </div>
            <button
              onClick={() => token && loadTransmissions(token)}
              disabled={loadingTransmissions}
              className="text-[10px] border border-[#EDEDED]/30 hover:border-[#EDEDED] px-2.5 py-1 text-[#EDEDED] transition-colors disabled:opacity-50"
            >
              {loadingTransmissions ? 'FETCHING...' : 'REFRESH INBOX'}
            </button>
          </div>

          <div className="space-y-3 max-h-[500px] overflow-y-auto pr-2">
            {transmissions.length === 0 ? (
              <div className="text-xs text-dimGypsum py-12 text-center">
                NO TRANSMISSION RECEIVED YET.
              </div>
            ) : (
              transmissions.map((t) => (
                <div
                  key={t.id}
                  className="border border-[#EDEDED]/10 p-3 bg-[#111111] hover:border-[#EDEDED]/30 transition-colors"
                >
                  <div className="flex justify-between text-xs font-bold text-[#EDEDED]">
                    <span>{t.callsign}</span>
                    <span className="text-[10px] text-dimGypsum">
                      {new Date(t.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' })} {new Date(t.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}
                    </span>
                  </div>
                  <div className="text-[10px] text-dimGypsum mt-0.5">
                    VECTOR: {t.vector} // IP: {t.ip_origin}
                  </div>
                  <p className="mt-2 text-xs text-[#EDEDED]/80 leading-relaxed break-words">
                    {t.payload}
                  </p>
                </div>
              ))
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
