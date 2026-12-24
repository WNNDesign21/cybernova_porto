'use client';

import { useEffect, useState } from 'react';
import { EngineConfigData, fetchManifest } from '../lib/api';

const DEFAULT_CONFIG: EngineConfigData = {
  id: 'engine-primary',
  particle_count: 75000,
  particle_size: 1.6,
  noise_intensity: 0.42,
  camera_damping: 0.06,
  displacement_scale: 1.15,
  gypsum_roughness: 0.88,
};

export function useEngineConfig() {
  const [config, setConfig] = useState<EngineConfigData>(DEFAULT_CONFIG);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let mounted = true;
    fetchManifest().then((data) => {
      if (mounted && data?.engine_config) {
        setConfig(data.engine_config);
        setLoading(false);
      }
    });

    return () => {
      mounted = false;
    };
  }, []);

  return { config, setConfig, loading };
}
