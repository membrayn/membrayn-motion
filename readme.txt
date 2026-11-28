=== Membrayn Motion ===
Version: 0.5.1
Requires: Elementor (free), WordPress 6.0+ (6.3+ recommended), PHP 7.4+ with the Zip extension (for image sequences)

One "Membrayn Motion" section in the Advanced tab of every Elementor widget, container and section,
laid out like Elementor's own Motion Effects:
- Scrolling Effects: movement, transparency, blur, rotate and scale tied to scroll position
- Mouse Effects: mouse track, 3D tilt (with optional glare), magnetic, spotlight; depth multiplier
- Sticky: stick to top or bottom, per device, with offset
- Entrance Animation: fade, zoom, blur and parallax

Widgets (panel category "Membrayn Widgets", shown at the top):
- Pinned Reveal: a section that pins while steps (image + title + text) swap as you scroll
- Image Sequence: scrubs through numbered frames as you scroll (product-rotation effect)

Image sequences: Settings > Membrayn Motion > Image sequences. Upload a ZIP of numbered frames
(webp recommended; jpg, png, avif also work; max 500 frames, 5 MB each).

Smooth scrolling: optional Lenis (v1.3.28, self-hosted), off by default. Settings > Membrayn Motion.
Never runs in the Elementor editor; skipped for reduced motion; scrub smoothing is shortened while it is on.

GSAP + ScrollTrigger (self-hosted, v3.15.1) load only on pages that use an effect.
Use one movement effect per element (scroll wins, then mouse, then entrance); sticky combines with anything.
Respects prefers-reduced-motion.
