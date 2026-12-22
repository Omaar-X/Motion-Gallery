/**
 * Motion settings of the admin panel (Animation Settings). The page only carries what differs from these defaults,
 * which are the original choreography of the site. Reduced motion is decided by the visitor's device and always wins.
 */
const defaults = {
  intro: false,
  intro_seconds: 1.5,
  hero_autoplay: true,
  transitions: false,
  reveals: true,
  cursor: false,
  parallax: false,
  marquee_speed: 1,
  gallery_seconds: 0.85,
  slideshow_seconds: 5,
};

let saved = {};
try {
  saved = JSON.parse(document.querySelector('meta[name="mg-motion"]')?.content ?? '{}');
} catch (error) { /* unreadable: defaults */ }

export const settings = { ...defaults, ...saved };
