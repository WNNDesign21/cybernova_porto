'use client';

import { useEffect, useState } from 'react';

export function useVirtualScroll() {
  const [progress, setProgress] = useState(0);

  useEffect(() => {
    let current = 0;
    let target = 0;

    const onWheel = (e: WheelEvent) => {
      // Extended scroll travel: allows experiencing the monumental 10x cross-city journey without rushing
      const delta = e.deltaY * 0.00028;
      target = Math.max(0, Math.min(1, target + delta));
    };

    // Keyboard navigation (Arrow keys / Space)
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'ArrowDown' || e.key === 'PageDown' || e.key === ' ') {
        target = Math.max(0, Math.min(1, target + 0.08));
      } else if (e.key === 'ArrowUp' || e.key === 'PageUp') {
        target = Math.max(0, Math.min(1, target - 0.08));
      }
    };

    // Touch support for mobile devices
    let touchStartY = 0;
    const onTouchStart = (e: TouchEvent) => {
      touchStartY = e.touches[0].clientY;
    };
    const onTouchMove = (e: TouchEvent) => {
      const deltaY = touchStartY - e.touches[0].clientY;
      target = Math.max(0, Math.min(1, target + deltaY * 0.0012));
      touchStartY = e.touches[0].clientY;
    };

    window.addEventListener('wheel', onWheel, { passive: true });
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('touchstart', onTouchStart, { passive: true });
    window.addEventListener('touchmove', onTouchMove, { passive: true });

    let animId: number;
    let lastReported = -1;

    const update = () => {
      // Smooth lerp easing
      current += (target - current) * 0.08;

      // Only trigger React state update if value has meaningfully moved
      if (Math.abs(current - lastReported) > 0.00015) {
        lastReported = current;
        setProgress(current);
      }

      animId = requestAnimationFrame(update);
    };
    animId = requestAnimationFrame(update);

    return () => {
      window.removeEventListener('wheel', onWheel);
      window.removeEventListener('keydown', onKeyDown);
      window.removeEventListener('touchstart', onTouchStart);
      window.removeEventListener('touchmove', onTouchMove);
      cancelAnimationFrame(animId);
    };
  }, []);

  return { progress, setProgress };
}
