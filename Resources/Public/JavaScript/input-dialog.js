import Modal from '@typo3/backend/modal.js';
import Severity from '@typo3/backend/severity.js';
import { html } from 'lit';

function renderInput({ name, type, default: value, isRequired, options }, id) {
  switch (type) {
    case 'check':
      return html`<input type="checkbox" class="form-check-input" id=${id} name=${name} ?required=${isRequired} ?checked=${value}>`;
    case 'number':
      return html`<input type="number" step="1" class="form-control" id=${id} name=${name} ?required=${isRequired} .value=${String(value)}>`;
    case 'select':
      return html`
        <select class="form-select" id=${id} name=${name} ?required=${isRequired}>
          ${options.map((option) => html`
            <option value=${option.value} ?selected=${option.value === String(value)}>${option.label}</option>
          `)}
        </select>
      `;
    case 'text':
      return html`<textarea class="form-control" rows="4" id=${id} name=${name} ?required=${isRequired} .value=${String(value)}></textarea>`;
    default:
      return html`<input type="text" class="form-control" id=${id} name=${name} ?required=${isRequired} .value=${String(value)}>`;
  }
}

/**
 * Returns the input as an object, or null if the editor cancels.
 */
export function askForInput({ title, fields, cancel, start }) {
  return new Promise((resolve) => {
    let input = null;

    const submit = (modal) => {
      input = Object.fromEntries([...modal.querySelectorAll('.modal-body [name]')].map((element) => [
        element.name,
        element.type === 'checkbox' ? Number(element.checked) : element.value,
      ]));
      modal.hideModal();
    };

    const modal = Modal.advanced({
      title,
      severity: Severity.notice,
      content: html`
        <form @submit=${(event) => {
          event.preventDefault();
          submit(event.target.closest('typo3-backend-modal'));
        }}>
          ${fields.map((field, index) => html`
            <div class="form-group">
              <label class="form-label" for="highlevel-input-${index}">${field.label}</label>
              ${field.description === '' ? '' : html`<div class="form-text">${field.description}</div>`}
              <div>${renderInput(field, `highlevel-input-${index}`)}</div>
            </div>
          `)}
        </form>
      `,
      buttons: [
        { text: cancel, btnClass: 'btn-default', name: 'cancel', trigger: (event, element) => element.hideModal() },
        { text: start, btnClass: 'btn-primary', name: 'start', trigger: (event, element) => element.querySelector('.modal-body form').requestSubmit() },
      ],
    });

    modal.addEventListener('typo3-modal-shown', () => modal.querySelector('.modal-body [name]')?.focus());

    // Also when the editor closes the modal in another way
    modal.addEventListener('typo3-modal-hidden', () => resolve(input));
  });
}
