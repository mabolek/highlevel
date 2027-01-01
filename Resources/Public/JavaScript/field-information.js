import labels from '~labels/highlevel.errors';
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';

export default class FieldInformation {
  constructor(selector) {
    this.element = document.querySelector(selector);

    if (this.element === null) {
      return;
    }

    const name = CSS.escape(this.element.dataset.element);

    this.input = document.querySelector(`[name="${name}"]`);
    this.latestRequest = 0;

    // Inputs have a second, visible element. FormEngine copies its text to the one with the name on "change".
    for (const element of document.querySelectorAll(`[name="${name}"], [data-formengine-input-name="${name}"]`)) {
      element.addEventListener('change', () => this.loadAfterPause());
    }

    this.load();
  }

  // One change can trigger several events, and the rich text editor has one for every key.
  loadAfterPause() {
    clearTimeout(this.timeout);
    this.timeout = setTimeout(() => this.load(), 500);
  }

  async load() {
    const { identifier, table, field, uid } = this.element.dataset;
    const request = ++this.latestRequest;
    const body = { identifier, table, field, uid };

    // Without it, the stored text is used, for example for fields that cannot be changed.
    if (this.input !== null) {
      body.value = this.input.value;
    }

    let text;
    let hasFailed = false;

    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.highlevel_field_information).post(body);

      text = (await response.resolve()).value ?? '';
    } catch (error) {
      text = (await error.response?.json().catch(() => null))?.message ?? labels.get('error.request');
      hasFailed = true;
    }

    // The text can be changed again before the answer is there.
    if (request !== this.latestRequest) {
      return;
    }

    this.element.hidden = text === '';
    this.element.classList.toggle('text-danger', hasFailed);
    this.element.querySelector('span').textContent = text;
  }
}
