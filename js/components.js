/*
╔════════════════════════════════════════════════════════════════════════╗
║                  COMPONENTS.JS - SHARED COMPONENT LOADER               ║
╠════════════════════════════════════════════════════════════════════════╣
║  Loads nav-bar.html and footer.html into placeholder divs.             ║
║                                                                        ║
║  PLACEHOLDERS (add these to every page):                               ║
║    <div id="nav-placeholder"></div>      ← top of <body>               ║
║    <div id="footer-placeholder"></div>   ← bottom, before </body>      ║
║                                                                        ║
║  INCLUDE:                                                               ║
║    <script src="/js/components.js"></script>  (before </body>)         ║
║                                                                        ║
║  NOTE: <script> tags inside innerHTML are NOT executed by browsers.    ║
║  This loader re-creates each script element to force execution.        ║
║  <style> blocks are moved to <head> so CSS applies page-wide.          ║
╚════════════════════════════════════════════════════════════════════════╝
*/

/**
 * Loads an HTML component file into a placeholder element.
 *
 * IMPORTANT: Browsers do NOT execute <script> tags set via innerHTML.
 * This function re-creates every <script> element so the browser runs them.
 * <style> blocks are moved to <head> so they cascade globally on the page.
 *
 * @param {string} placeholderId  - id of the container div (e.g. "nav-placeholder")
 * @param {string} filePath       - root-relative path to the component file
 * @returns {Promise<void>}
 */
// Capture the site base URL at parse time from this script's own src.
// e.g. "http://localhost/Site22.02.2026/js/components.js"
//   → "http://localhost/Site22.02.2026"
// This makes the loader work regardless of which subdirectory the site lives in.
var _COMPONENTS_BASE_URL = (function() {
  if (document.currentScript && document.currentScript.src) {
    return document.currentScript.src.replace(/\/js\/components\.js[\s\S]*$/, '');
  }
  return '';
}());

async function loadComponent(placeholderId, filePath) {
  try {
    const res = await fetch(filePath);
    if (!res.ok) throw new Error('HTTP ' + res.status + ' fetching ' + filePath);

    const html = await res.text();
    const el = document.getElementById(placeholderId);
    if (!el) {
      console.warn('[components.js] Placeholder not found: #' + placeholderId);
      return;
    }

    el.innerHTML = html;

    // Move <style> blocks into <head> so the CSS rules apply page-wide
    el.querySelectorAll('style').forEach(function(style) {
      document.head.appendChild(style);
    });

    // Replace every <script> with a new element — this forces execution
    el.querySelectorAll('script').forEach(function(oldScript) {
      var newScript = document.createElement('script');
      Array.from(oldScript.attributes).forEach(function(attr) {
        newScript.setAttribute(attr.name, attr.value);
      });
      newScript.textContent = oldScript.textContent;
      oldScript.parentNode.replaceChild(newScript, oldScript);
    });

    // Notify other scripts that this component is ready
    document.dispatchEvent(new CustomEvent('componentLoaded', {
      detail: { id: placeholderId, path: filePath }
    }));

  } catch (e) {
    console.error('[components.js] Failed to load "' + filePath + '":', e);
  }
}

/** Load nav and footer as soon as the DOM is available. */
function initComponents() {
  var tasks = [];
  if (document.getElementById('nav-placeholder')) {
    tasks.push(loadComponent('nav-placeholder', _COMPONENTS_BASE_URL + '/nav-bar.html'));
  }
  if (document.getElementById('footer-placeholder')) {
    tasks.push(loadComponent('footer-placeholder', _COMPONENTS_BASE_URL + '/footer.html'));
  }
  Promise.all(tasks).then(function() {
    document.dispatchEvent(new CustomEvent('allComponentsLoaded'));
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initComponents);
} else {
  initComponents();
}