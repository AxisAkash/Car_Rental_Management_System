/* Blog: post a story and delete one without reloading the page. */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
  const { fetchJson, toast, reportError, setBusy, showFieldErrors, confirmAction, confirmOptions } = Nordvale;
  const form = document.querySelector('[data-blog-form]');
  const feed = document.querySelector('[data-blog-feed]');

  form?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('button[type="submit"]');
    setBusy(button, true);
    try {
      const data = await fetchJson(form.action, { data: new FormData(form) });
      form.reset();
      showFieldErrors(form, {});
      feed.querySelector('[data-blog-empty]')?.remove();
      feed.insertAdjacentHTML('afterbegin', data.html);
      feed.firstElementChild?.querySelector('h2')?.setAttribute('tabindex', '-1');
      toast(data.message);
    } catch (error) {
      if (error.status === 422) showFieldErrors(form, error.errors);
      reportError(error);
    } finally {
      setBusy(button, false);
    }
  });

  feed?.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-delete-url]');
    if (!button) return;
    if (!(await confirmAction(confirmOptions(button)))) return;
    setBusy(button, true);
    try {
      const data = await fetchJson(button.dataset.deleteUrl);
      document.getElementById(`post-${data.id}`)?.remove();
      toast(data.message);
    } catch (error) {
      reportError(error);
      setBusy(button, false);
    }
  });
});
