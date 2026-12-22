/**
 * Tiny DOM helpers shared by every module.
 */

export const qs = (selector, scope = document) => scope.querySelector(selector);
export const qsa = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

/**
 * Wrap every word of `el` in a span, keeping inline children such as <em>.
 *
 * mask = true  -> <span class="w"><span class="wi">word</span></span>   (slide-up reveals)
 * mask = false -> <span class="sw">word</span>                          (opacity scrubbing)
 *
 * Returns the elements that should be animated.
 */
export function splitWords(el, { mask = true } = {}) {
  const targets = [];

  const walk = (node) => {
    Array.from(node.childNodes).forEach((child) => {
      if (child.nodeType === Node.TEXT_NODE) {
        const fragment = document.createDocumentFragment();
        child.textContent.split(/(\s+)/).forEach((part) => {
          if (part === '') return;
          if (/^\s+$/.test(part)) {
            fragment.appendChild(document.createTextNode(' '));
            return;
          }
          const word = document.createElement('span');
          if (mask) {
            const inner = document.createElement('span');
            word.className = 'w';
            inner.className = 'wi';
            inner.textContent = part;
            word.appendChild(inner);
            targets.push(inner);
          } else {
            word.className = 'sw';
            word.textContent = part;
            targets.push(word);
          }
          fragment.appendChild(word);
        });
        child.replaceWith(fragment);
      } else if (child.nodeType === Node.ELEMENT_NODE && !child.matches('br, script, style')) {
        walk(child);
      }
    });
  };

  walk(el);
  return targets;
}

export const clamp = (value, min, max) => Math.min(Math.max(value, min), max);
export const pad2 = (n) => String(n).padStart(2, '0');

/**
 * Split text into per-character spans, keeping each word intact (so lines never break mid-word)
 * and preserving inline children such as <em>.
 *   <span class="cw"><span class="ch">L</span><span class="ch">i</span>…</span>
 * Returns the .ch elements.
 */
export function splitChars(el) {
  const chars = [];

  const walk = (node) => {
    Array.from(node.childNodes).forEach((child) => {
      if (child.nodeType === Node.TEXT_NODE) {
        const fragment = document.createDocumentFragment();
        child.textContent.split(/(\s+)/).forEach((part) => {
          if (part === '') return;
          if (/^\s+$/.test(part)) {
            fragment.appendChild(document.createTextNode(' '));
            return;
          }
          const word = document.createElement('span');
          word.className = 'cw';
          Array.from(part).forEach((glyph) => {
            const ch = document.createElement('span');
            ch.className = 'ch';
            ch.textContent = glyph;
            word.appendChild(ch);
            chars.push(ch);
          });
          fragment.appendChild(word);
        });
        child.replaceWith(fragment);
      } else if (child.nodeType === Node.ELEMENT_NODE && !child.matches('br, script, style')) {
        walk(child);
      }
    });
  };

  walk(el);
  return chars;
}

/**
 * Wrap every letter of a logo word in its own mask:  <span class="lc"><i>M</i></span>
 * Used for the animated logo (header + preloader). Returns the <i> elements.
 */
export function splitLetters(el) {
  const letters = [];
  Array.from(el.childNodes).forEach((node) => {
    if (node.nodeType === Node.ELEMENT_NODE) {
      letters.push(...splitLetters(node));
      return;
    }
    if (node.nodeType !== Node.TEXT_NODE || node.textContent.trim() === '') return;
    const fragment = document.createDocumentFragment();
    Array.from(node.textContent.trim()).forEach((glyph) => {
      const mask = document.createElement('span');
      const inner = document.createElement('i');
      mask.className = 'lc';
      inner.textContent = glyph;
      mask.appendChild(inner);
      fragment.appendChild(mask);
      letters.push(inner);
    });
    node.replaceWith(fragment);
  });
  return letters;
}
