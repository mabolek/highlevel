import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';

export default class FieldButton {
  constructor(selector) {
    document.querySelector(selector)?.addEventListener('click', (event) => {
      event.preventDefault();
      this.run(event.currentTarget);
    });
  }

  async run(button) {
    const { button: identifier, table, field, uid, element } = button.dataset;
    const hidden = document.querySelector(`[name="${CSS.escape(element)}"]`);
    const visible = document.querySelector(`[data-formengine-input-name="${CSS.escape(element)}"]`) ?? hidden;

    button.classList.add('disabled');

    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.highlevel_field_button)
        .post({ button: identifier, table, field, uid, value: hidden.value });
      const { value } = await response.resolve();

      hidden.value = value;
      visible.value = value;
      visible.dispatchEvent(new Event('change', { bubbles: true }));
    } catch (error) {
      const body = await error.response?.json().catch(() => null);

      Notification.error(button.querySelector('[title]')?.title ?? 'Action failed', body?.message ?? 'The request failed.');
    } finally {
      button.classList.remove('disabled');
    }
  }
}
