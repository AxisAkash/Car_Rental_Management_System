/* Runs before the page paints (loaded without defer in <head>):
   - applies the saved theme, or the system setting, so there is no flash of the wrong theme
   - adds the "js" class that enables JavaScript-only styles (e.g. fade-in). Without it,
     every element stays visible. */
(function () {
  var root = document.documentElement;
  var saved = null;
  try { saved = localStorage.getItem('nordvale-theme'); } catch (e) { /* storage blocked */ }
  var system = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  root.setAttribute('data-theme', saved === 'light' || saved === 'dark' ? saved : system);
  root.classList.add('js');
})();
