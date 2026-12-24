// API Client for the Living Digital Monolith Engine
const BASE_URL = process.env.NEXT_PUBLIC_API_URL || "";

export interface ProfileData {
  id: string;
  codename: string;
  title: string;
  doctrine: string;
  status: string;
  location: string;
}

export interface CompetencyData {
  id: string;
  category: string;
  designation: string;
  proficiency: number;
  metadata: string;
  sort_order: number;
}

export interface EngineConfigData {
  id: string;
  particle_count: number;
  particle_size: number;
  noise_intensity: number;
  camera_damping: number;
  displacement_scale: number;
  gypsum_roughness: number;
}

export interface ManifestData {
  profile: ProfileData;
  competencies: CompetencyData[];
  engine_config: EngineConfigData;
  latency_sla: string;
}

export interface TransmissionPayload {
  callsign: string;
  vector: string;
  payload: string;
}

export async function fetchManifest(): Promise<ManifestData> {
  const fallbackData: ManifestData = {
    profile: {
      id: "local-01",
      codename: "WENDI // MONOLITH",
      title: "PRINCIPAL ARCHITECT & GRAPHICS SYSTEMS SPECIALIST",
      doctrine: "Perfection in computation is achieved not when there is nothing more to add, but when latency reaches zero and noise becomes pure structure.",
      status: "OPERATIONAL // 100% SCRIPT INTEGRITY",
      location: "INDONESIA (GMT+7) // ACTIVE SYSTEM",
    },
    competencies: [
      { id: "c1", category: "ENGINEERING", designation: "High-Performance Graphics & WebGL / Three.js", proficiency: 98, metadata: "GPU Pipeline / Compute Shaders", sort_order: 1 },
      { id: "c2", category: "ARCHITECTURE", designation: "Distributed Systems & Cloud Infrastructure", proficiency: 95, metadata: "Zero-Downtime Microservices", sort_order: 2 },
      { id: "c3", category: "SECURITY", designation: "Application Security & Core Hardening", proficiency: 92, metadata: "Defensive Engineering", sort_order: 3 },
    ],
    engine_config: {
      id: 'engine-primary',
      particle_count: 75000,
      particle_size: 1.6,
      noise_intensity: 0.42,
      camera_damping: 0.06,
      displacement_scale: 1.15,
      gypsum_roughness: 0.88,
    },
    latency_sla: "< 16ms FRAME BUDGET",
  };

  if (!BASE_URL) {
    return fallbackData;
  }

  try {
    const res = await fetch(`${BASE_URL}/api/v1/manifest`, {
      cache: "no-store",
    });
    if (!res.ok) throw new Error(`HTTP error: ${res.status}`);
    const json = await res.json();
    return json.data || fallbackData;
  } catch {
    return fallbackData;
  }
}

export async function transmitSignal(payload: TransmissionPayload): Promise<{ status: string }> {
  try {
    const res = await fetch(`${BASE_URL}/api/v1/transmit`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    if (!res.ok) throw new Error(`Failed to transmit: ${res.status}`);
    return await res.json();
  } catch {
    return { status: "ACKNOWLEDGED_OFFLINE" };
  }
}

export async function submitTransmission(payload: TransmissionPayload) {
  const res = await fetch(`${BASE_URL}/api/v1/transmission`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
  return res.json();
}

export async function loginAdmin(username: string, password: string) {
  const res = await fetch(`${BASE_URL}/api/v1/admin/login`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ username, password }),
  });
  return res.json();
}

export async function updateEngineConfig(token: string, data: Partial<EngineConfigData>) {
  const res = await fetch(`${BASE_URL}/api/v1/admin/engine-config`, {
    method: "PATCH",
    headers: {
      "Content-Type": "application/json",
      Authorization: `Bearer ${token}`,
    },
    body: JSON.stringify(data),
  });
  return res.json();
}

export async function fetchAdminTransmissions(token: string) {
  const res = await fetch(`${BASE_URL}/api/v1/admin/transmissions`, {
    cache: "no-store",
    headers: { Authorization: `Bearer ${token}` },
  });
  return res.json();
}
