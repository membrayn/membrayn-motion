# Membrayn Motion

Scroll, mouse, sticky and entrance effects for **Elementor (free)**, plus animated widgets and optional smooth scrolling. Built on GSAP and ScrollTrigger. No Elementor Pro needed.

## What it adds

One **Membrayn Motion** section in the Advanced tab of every widget, container and section:

- **Scrolling Effects**: movement, transparency, blur, rotate and scale tied to scroll position
- **Mouse Effects**: mouse track, 3D tilt (with glare), magnetic, spotlight, depth multiplier
- **Sticky**: stick to top or bottom, per device, with an offset
- **Entrance Animation**: fade, zoom, blur and parallax

Widgets (panel category **Membrayn Widgets**):

- **Pinned Reveal**: a section that pins while steps (image, title, text) swap as you scroll
- **Image Sequence**: scrubs through numbered frames as you scroll. Upload a ZIP of frames under Settings > Membrayn Motion.

Optional **Lenis smooth scrolling** (off by default) under Settings > Membrayn Motion.

## Requirements

WordPress 6.0+ (6.3+ recommended), PHP 7.4+ (with the Zip extension for image sequences), Elementor (free).

## Install

Download `membrayn-motion.zip` from the [latest release](../../releases/latest) and upload it at Plugins > Add New > Upload Plugin.
(Do not use GitHub's "Download ZIP" button: its folder name is wrong for WordPress.)
The Membrayn Motion Theme can also install it for you in one click.

## Releasing

1. Change `Version:` in `membrayn-motion.php` (and the matching `MEMBRAYN_MOTION_VERSION` constant and `readme.txt`).
2. Add an entry to `CHANGELOG.md`.
3. Commit, then tag and push: `git tag v0.5.2 && git push --tags`.
   The workflow in `.github/workflows/release.yml` checks the tag matches the plugin version, builds `membrayn-motion.zip` and attaches it to a new release.

## Third-party code

- **GSAP 3.15.1 and ScrollTrigger** are under GreenSock's own "no charge" licence, **not** the GPL: <https://gsap.com/standard-license>. Read it before redistributing this plugin publicly or inside a product.
- **Lenis 1.3.28** is MIT licensed (`assets/vendor/LICENSE-lenis.txt`).

See `assets/vendor/README-vendor.txt`.

## Licence

The plugin's own code is GPL-2.0-or-later (see `LICENSE`). Bundled libraries keep their own licences, listed above.
