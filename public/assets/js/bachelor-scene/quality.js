/*
 * Responsive quality configuration (pure module).
 *
 * One tier decision feeds every budget: renderer pixel-ratio cap,
 * antialiasing, sphere tessellation, point counts, arc count and whether
 * the optional pointer parallax runs at all. Small screens and low-memory
 * / low-core devices get the lean tier automatically.
 */

export const QUALITY_TIERS = {
  high: {
    tier: 'high',
    dprCap: 2,
    antialias: true,
    sphereSegments: [64, 44],
    points: 900,
    shellPoints: 300,
    arcs: 6,
    pointer: true,
  },
  low: {
    tier: 'low',
    dprCap: 1.5,
    antialias: false,
    sphereSegments: [32, 24],
    points: 320,
    shellPoints: 120,
    arcs: 4,
    pointer: false,
  },
};

const LOW_WIDTH = 768;

/**
 * Pick the quality tier for the current device/viewport.
 * @param {{width?: number, deviceMemory?: number, hardwareConcurrency?: number, dpr?: number}} env
 */
export function pickQuality({
  width = 1400,
  deviceMemory,
  hardwareConcurrency,
  dpr = 1,
} = {}) {
  const low =
    width < LOW_WIDTH ||
    (typeof deviceMemory === 'number' && deviceMemory > 0 && deviceMemory <= 2) ||
    (typeof hardwareConcurrency === 'number' && hardwareConcurrency > 0 && hardwareConcurrency <= 2);

  const base = low ? QUALITY_TIERS.low : QUALITY_TIERS.high;
  // Never spend more pixels than the budget allows, whatever the screen says.
  return { ...base, dpr: Math.min(dpr || 1, base.dprCap) };
}
