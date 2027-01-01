import messages from '~labels/highlevel.errors';
import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Modal, { Types } from '@typo3/backend/modal.js';
import Notification from '@typo3/backend/notification.js';
import Severity from '@typo3/backend/severity.js';
import '@typo3/backend/element/progress-bar-element.js';
import { html } from 'lit';
import { askForInput } from '@mabolek/highlevel/input-dialog.js';

// The service is probably down or does not accept the key.
const MAXIMUM_ERRORS_IN_A_ROW = 10;

/**
 * Buttons in lists and items in context menus. Both ask for the records first and then use the value for one after the
 * other.
 */
class Button {
  constructor() {
    document.addEventListener('click', (event) => {
      const button = event.target.closest?.('[data-highlevel-button]');

      if (button) {
        const { highlevelButton, highlevelTable, highlevelTarget } = button.dataset;

        event.preventDefault();
        this.use(highlevelButton, highlevelTable, highlevelTarget, button);
      }
    });
  }

  // Called by the context menu
  useMenuItem(table, target, { identifier, buttonTable }) {
    this.use(identifier, buttonTable, target);
  }

  async use(identifier, table, target, button = null) {
    if (button?.disabled) {
      return;
    }

    button?.setAttribute('disabled', 'disabled');

    try {
      const context = await this.request('highlevel_button_find', { identifier, table, target });

      if (context.records.length === 0) {
        Notification.info(context.label, context.labels.nothing);

        return;
      }

      const choice = await this.askForRecords(context);

      if (choice === null) {
        return;
      }

      const input = context.fields.length === 0
        ? {}
        : await askForInput({ ...context.labels, title: context.label, fields: context.fields });

      if (input !== null) {
        this.finish(context, table, await this.run(context, identifier, table, { ...choice, input }));
      }
    } catch (error) {
      Notification.error('', error.message);
    } finally {
      button?.removeAttribute('disabled');
    }
  }

  async request(route, body) {
    try {
      const response = await new AjaxRequest(TYPO3.settings.ajaxUrls[route]).post(body);

      return await response.resolve();
    } catch (error) {
      throw new Error((await error.response?.json().catch(() => null))?.message ?? messages.get('error.request'));
    }
  }

  /**
   * Only asks if there is something to decide: many records, or a text that would be replaced.
   */
  async askForRecords({ label, labels, records, confirm, savesText }) {
    const all = { records, onlyEmpty: false };
    const empty = { records: records.filter(({ isFilled }) => !isFilled), onlyEmpty: true };
    const withText = records.length - empty.records.length;

    if (records.length === 1) {
      // A file is added to the others and replaces nothing, so there is no text to ask about.
      if (records[0].text === '' || !confirm) {
        return all;
      }

      return this.ask(label, html`<h4>${labels.current}</h4><p style="white-space: pre-wrap">${records[0].text}</p>`, [
        { text: labels.keep, value: null },
        { text: labels.replace, value: all },
      ]);
    }

    const content = html`
      <p>${labels.found} ${records.length}</p>
      ${savesText ? html`<p>${labels.withText} ${withText}</p>` : ''}
    `;

    if (!confirm || withText === 0) {
      return this.ask(label, content, [
        { text: labels.cancel, value: null },
        { text: `${labels.start} (${records.length})`, value: all },
      ]);
    }

    return this.ask(label, content, [
      { text: labels.cancel, value: null },
      { text: `${labels.all} (${records.length})`, value: all },
      ...(empty.records.length > 0 ? [{ text: `${labels.empty} (${empty.records.length})`, value: empty }] : []),
    ]);
  }

  ask(title, content, options) {
    return new Promise((resolve) => {
      let answer = null;

      const modal = Modal.advanced({
        title,
        content,
        severity: Severity.notice,
        buttons: options.map(({ text, value }, index) => ({
          text,
          active: index === options.length - 1,
          btnClass: index === options.length - 1 ? 'btn-primary' : 'btn-default',
          name: `option${index}`,
          trigger: (event, element) => {
            answer = value;
            element.hideModal();
          },
        })),
      });

      // Also when the editor closes the modal in another way
      modal.addEventListener('typo3-modal-hidden', () => resolve(answer));
    });
  }

  async run({ label, labels }, identifier, table, { records, onlyEmpty, input }) {
    const result = { changed: 0, unchanged: 0, errors: [], text: '', isStopped: false, stoppedBecause: '' };
    const progress = records.length > 1 ? this.showProgress(label, labels, records.length) : null;
    let errorsInARow = 0;

    for (const [index, { uid, title }] of records.entries()) {
      if (progress?.isStopped()) {
        result.stoppedBecause = labels.stopped;
        break;
      }

      if (errorsInARow >= MAXIMUM_ERRORS_IN_A_ROW) {
        result.stoppedBecause = labels.tooManyErrors;
        break;
      }

      progress?.update(index, title);

      try {
        const { isChanged, text, isStopped = false } = await this.request(
          'highlevel_button_run',
          { identifier, table, uid, onlyEmpty: onlyEmpty ? '1' : '0', input }
        );

        result.text = text;
        result.isStopped = isStopped;
        result[isChanged ? 'changed' : 'unchanged']++;
        errorsInARow = 0;
      } catch (error) {
        result.errors.push(`${title}: ${error.message}`);
        errorsInARow++;
      }
    }

    progress?.close();

    return result;
  }

  showProgress(title, labels, total) {
    const content = (done, current) => html`
      <typo3-backend-progress-bar value=${done} max=${total}></typo3-backend-progress-bar>
      <p aria-live="polite">${done} / ${total}</p>
      <p>${current}</p>
    `;
    let stopped = false;

    const modal = Modal.advanced({
      title,
      type: Types.template,
      content: content(0, ''),
      severity: Severity.notice,
      staticBackdrop: true,
      buttons: [{
        text: labels.stop,
        btnClass: 'btn-default',
        name: 'stop',
        trigger: (event, element) => element.hideModal(),
      }],
    });

    modal.addEventListener('typo3-modal-hide', () => {
      stopped = true;
    });

    return {
      isStopped: () => stopped,
      update: (done, current) => modal.setContent(content(done, current)),
      close: () => !stopped && modal.hideModal(),
    };
  }

  finish({ label, labels, savesText }, table, { changed, unchanged, errors, text, isStopped, stoppedBecause }) {
    const isOne = changed + unchanged + errors.length === 1 && stoppedBecause === '';
    const summary = !savesText || isOne
      ? text || (savesText || (isOne && isStopped) ? labels.nothing : labels.done)
      : `${labels.changed} ${changed}, ${labels.unchanged} ${unchanged}, ${labels.failed} ${errors.length}`;

    if (isOne && errors.length === 1) {
      Notification.error(label, errors[0]);
    } else if (errors.length > 0) {
      this.showErrors(label, labels, errors, [stoppedBecause, summary]);
    } else {
      // The value has decided that there is nothing to do, which is neither a success nor a problem.
      const type = isOne && isStopped ? 'info' : 'success';

      Notification[stoppedBecause === '' ? type : 'warning'](label, `${stoppedBecause} ${summary}`.trim());
    }

    if (changed > 0) {
      top.TYPO3.Backend.ContentContainer.refresh();

      if (table === 'pages') {
        top.document.dispatchEvent(new CustomEvent('typo3:pagetree:refresh'));
      }
    }
  }

  showErrors(title, labels, errors, summary) {
    Modal.advanced({
      title,
      severity: Severity.error,
      content: html`
        ${summary.filter((line) => line !== '').map((line) => html`<p>${line}</p>`)}
        <ul>${errors.map((error) => html`<li>${error}</li>`)}</ul>
      `,
      buttons: [{
        text: labels.close,
        active: true,
        btnClass: 'btn-default',
        name: 'close',
        trigger: (event, element) => element.hideModal(),
      }],
    });
  }
}

export default new Button();
