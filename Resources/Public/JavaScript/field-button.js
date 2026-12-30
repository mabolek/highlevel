import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Modal from '@typo3/backend/modal.js';
import Notification from '@typo3/backend/notification.js';
import { html } from 'lit';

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

    const oldValue = hidden.value;

    button.classList.add('disabled');

    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.highlevel_field_button)
        .post({ button: identifier, table, field, uid, value: oldValue });
      const { value } = await response.resolve();

      if (hidden.value !== '' && hidden.value !== value && !(await this.isConfirmed(button, hidden.value, value))) {
        return;
      }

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

  isConfirmed(button, currentValue, newValue) {
    const labels = button.dataset;

    if (!('confirm' in labels)) {
      return true;
    }

    return new Promise((resolve) => {
      let isConfirmed = false;

      const modal = Modal.advanced({
        title: labels.confirm,
        content: html`
          <h4>${labels.confirmCurrent}</h4>
          <p style="white-space: pre-wrap">${currentValue}</p>
          <h4>${labels.confirmNew}</h4>
          <p style="white-space: pre-wrap">${newValue}</p>
        `,
        buttons: [
          {
            text: labels.confirmKeep,
            active: true,
            btnClass: 'btn-default',
            name: 'keep',
            trigger: (event, element) => element.hideModal(),
          },
          {
            text: labels.confirmReplace,
            btnClass: 'btn-primary',
            name: 'replace',
            trigger: (event, element) => {
              isConfirmed = true;
              element.hideModal();
            },
          },
        ],
      });

      // Also when the editor closes the modal in another way
      modal.addEventListener('typo3-modal-hidden', () => resolve(isConfirmed));
    });
  }
}
