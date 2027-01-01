import labels from '~labels/highlevel.errors';
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Modal from '@typo3/backend/modal.js';
import Notification from '@typo3/backend/notification.js';
import { MessageUtility } from '@typo3/backend/utility/message-utility.js';
import { html } from 'lit';
import { askForInput } from '@mabolek/highlevel/input-dialog.js';

export default class FieldButton {
  constructor(selector) {
    document.querySelector(selector)?.addEventListener('click', (event) => {
      event.preventDefault();
      this.run(event.currentTarget);
    });
  }

  async run(button) {
    const { identifier, table, field, uid, element, objectGroup } = button.dataset;
    const input = button.dataset.input ? await askForInput(JSON.parse(button.dataset.input)) : {};

    if (input === null) {
      return;
    }

    const hidden = document.querySelector(`[name="${CSS.escape(element)}"]`);
    const visible = document.querySelector(`[data-formengine-input-name="${CSS.escape(element)}"]`) ?? hidden;

    button.classList.add('disabled');
    button.setAttribute('aria-busy', 'true');

    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.highlevel_field_button)
        .post({ identifier, table, field, uid, value: hidden.value, input });
      const { value, file, isStopped, message } = await response.resolve();

      if (isStopped) {
        Notification.info(this.getLabel(button), message);

        return;
      }

      // Fields with files add it in the same way as a file from the file browser.
      if (file !== undefined) {
        MessageUtility.send({
          actionName: 'typo3:foreignRelation:insert',
          objectGroup,
          table: 'sys_file',
          uid: file,
        });

        return;
      }

      if (hidden.value !== '' && hidden.value !== value && !(await this.isConfirmed(button, hidden.value, value))) {
        return;
      }

      hidden.value = value;
      visible.value = value;
      visible.dispatchEvent(new Event('change', { bubbles: true }));
    } catch (error) {
      const body = await error.response?.json().catch(() => null);

      Notification.error(this.getLabel(button), body?.message ?? labels.get('error.request'));
    } finally {
      button.classList.remove('disabled');
      button.removeAttribute('aria-busy');
    }
  }

  getLabel(button) {
    return button.querySelector('[title]')?.title ?? button.textContent.trim();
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
