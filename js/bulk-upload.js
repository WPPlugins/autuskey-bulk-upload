jQuery(function ($) {
  const $container = $('.abu-admin');
  if (!$container.length) return;
  const $form = $container.find('.jsProdForm');
  const $list = $container.find('.jsProdFormList');
  const $template = $list.children('li').first().clone();
  const categoryOptions = $template.find('.jsProdCat').html();
  let busy = false;
  let submitting = false;
  let serial = 0;
  let initialized = false;
  let timer;
  let saving = null;
  let conflicted = false;
  let savedSnapshot = '';
  let reviewedSnapshot = '';
  let batchId = atbu.batchId || uuid();
  let revision = Number(atbu.revision || 0);
  const t = atbu.messages;

  function uuid() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      const bytes = new Uint8Array(1);
      window.crypto.getRandomValues(bytes);
      const n = bytes[0] & 15;
      return (c === 'x' ? n : (n & 3) | 8).toString(16);
    });
  }
  function rows() {
    return $list.children('li').map(function () {
      const $card = $(this);
      const row = {};
      ['prod_name', 'prod_price', 'prod_desc', 'prod_sku', 'prod_stock', 'prod_discount', 'category', 'prod_shipping'].forEach(function (key) {
        row[key] = String($card.find('[name="' + key + '[]"]').val() || '');
      });
      row.images = $card.find('.jsImgWrapper input[type=hidden]').map(function () { return this.value; }).get();
      row.featured = String($card.find('.jsRadioBox:checked').val() || '');
      return row;
    }).get();
  }
  function snapshot() {
    return JSON.stringify({ rows: rows(), name: $container.find('.jsBatchName').val(), status: $container.find('.jsProductStatus').val() });
  }
  function message(text) { $container.find('.jsWorkspaceMessage').text(text); }
  function api(operation, data) {
    return $.ajax({ url: atbu.ajaxUrl, method: 'POST', data: Object.assign({ action: 'atbu_workspace', nonce: atbu.nonce, operation: operation }, data || {}) }).then(function (response) {
      if (!response.success) return $.Deferred().reject({ responseJSON: response }).promise();
      return response.data;
    });
  }
  function failure(error) {
    const data = error && error.responseJSON && error.responseJSON.data;
    if (data && data.conflict) conflicted = true;
    message(data && data.message ? data.message : t.requestFailed);
  }
  function batchFields() {
    $container.find('.jsBatchId').val(revision ? batchId : '');
    $container.find('.jsBatchRevision').val(revision);
  }
  async function listBatches() {
    const batches = await api('list');
    const $select = $container.find('.jsSavedBatches');
    const selected = $select.val();
    $select.empty().append($('<option>', { value: '', text: t.chooseBatch }));
    batches.forEach(function (batch) {
      $select.append($('<option>', { value: batch.id, text: (batch.name || t.untitled) + ' (' + batch.count + ') — ' + new Date(batch.updated * 1000).toLocaleString() }));
    });
    $select.val(selected || (revision ? batchId : ''));
  }
  async function saveBatch() {
    clearTimeout(timer);
    if (saving) { await saving; return saveBatch(); }
    if (conflicted) throw new Error(t.conflict);
    const current = snapshot();
    if (current === savedSnapshot && revision) return;
    const data = JSON.parse(current);
    message(t.savingBatch);
    saving = api('save', { id: batchId, revision: revision, name: data.name, status: data.status, rows: JSON.stringify(data.rows) });
    try {
      const result = await saving;
      revision = result.revision;
      savedSnapshot = current;
      batchFields();
      message(t.batchSaved + ' ' + new Date(result.updated * 1000).toLocaleTimeString());
    } catch (error) { failure(error); throw error; }
    finally { saving = null; }
    listBatches().catch(failure);
    if (snapshot() !== savedSnapshot) changed();
  }
  function changed() {
    if (!initialized || busy) return;
    if (reviewedSnapshot && reviewedSnapshot !== snapshot()) {
      $container.find('.abu-review').prop('hidden', true);
      reviewedSnapshot = '';
    }
    clearTimeout(timer);
    if (snapshot() !== savedSnapshot) {
      message(conflicted ? t.conflict : t.unsaved);
      if (!conflicted) timer = setTimeout(function () { saveBatch().catch(function () {}); }, 1500);
    }
  }
  function showErrors(errors) {
    $list.find('.jsFieldError').remove();
    $list.find('[aria-invalid]').removeAttr('aria-invalid aria-describedby').removeClass('error');
    $list.find('.jsRowError').empty().prop('hidden', true);
    Object.keys(errors || {}).forEach(function (index) {
      const error = errors[index];
      const $card = $list.children('li').eq(Number(index));
      const $field = $card.find('[name="' + error.field + '[]"]').first();
      const id = 'atbu_error_' + index;
      $card.find('.jsRowError').text(error.message).prop('hidden', false);
      if ($field.length) {
        $field.attr({ 'aria-invalid': 'true', 'aria-describedby': id }).addClass('error');
        $('<span>', { id: id, class: 'jsFieldError abu-field-error', text: error.message }).insertAfter($field);
      }
    });
  }
  function selectCount() {
    const count = $list.find('.jsSelectProduct:checked').length;
    const total = $list.children('li').length;
    $container.find('.jsSelectedCount').text(count + ' ' + t.selected);
    $container.find('.jsSelectAll').prop('checked', count === total).prop('indeterminate', count > 0 && count < total);
  }
  function restore(restored) {
    $list.empty();
    (restored.length ? restored : [{}]).forEach(function (row) {
      const $card = $template.clone();
      Object.keys(row).forEach(function (key) {
        const $field = $card.find('[name="' + key + '[]"]');
        if ($field.is('select') && row[key] && !$field.find('option').filter(function () { return this.value === row[key]; }).length) {
          $field.append($('<option>', { value: row[key], text: t.unavailable + ' (' + row[key] + ')' }));
        }
        $field.val(row[key]);
        if (row[key] !== '' && (row[key] !== '0' || key === 'prod_stock')) $field.parents('[hidden]').prop('hidden', false);
      });
      (row.images || []).forEach(function (id) {
        const attachment = wp.media.attachment(Number(id));
        addImage($card, { id: id, url: '' }, Number(id) === Number(row.featured));
        attachment.fetch().then(function () {
          $card.find('.jsImgWrapper input[type=hidden]').filter(function () { return String(this.value) === String(id); }).siblings('img').attr('src', attachment.get('url'));
        });
      });
      $list.append($card);
    });
    refresh();
  }
  function lock(value) {
    busy = value;
    $container.find('.abu-workspace, .jsProdFormList').prop('inert', value);
    $container.find('button').prop('disabled', value);
    refresh();
  }

  function price(value) {
    return Number(String(value).replace(',', '.'));
  }

  function refresh() {
    const $cards = $list.children('li');
    // Detach radio groups first to avoid collisions when inserting/removing cards.
    $cards.each(function () {
      $(this).find('.jsRadioBox').attr('name', 'atbu_temporary_' + (++serial));
    });
    $cards.each(function (index) {
      const $card = $(this);
      $card.find('.prd-count').text(index + 1);
      $card.find('.abu-prod-title strong').text(atbu.product + ' ' + (index + 1));
      $card.find('.form-group').each(function () {
        $(this).find('input:not([type=hidden]), select, textarea').each(function (fieldIndex) {
          const id = 'atbu_' + index + '_' + (++serial);
          $(this).attr('id', id);
          $(this).closest('.form-group').find('label').eq(fieldIndex).attr('for', id);
        });
      });
      $card.find('.jsImgWrapper input[type=hidden]').attr('name', 'gallery_img_' + index + '[]');
      $card.find('.jsRadioBox').attr('name', 'featured_img_' + index);
      if (!$card.find('.jsRadioBox:checked').length) $card.find('.jsRadioBox').first().prop('checked', true);
      updatePrice($card);
    });
    $container.find('.abu-save-all').text(atbu.save + ' (' + $cards.length + ')').prop('disabled', busy);
    $container.find('.jsAddProd, .jsDuplicateBlock').prop('disabled', busy || $cards.length >= 100);
    $container.find('.jsRemoveBlock').prop('disabled', busy || $cards.length <= 1);
    selectCount();
    changed();
  }

  function updatePrice($card) {
    const regular = price($card.find('.jsProdPrice').val());
    const discount = Number($card.find('.jsProdDisc').val() || 0);
    const sale = discount > 0 && Number.isFinite(regular) ? (regular * (1 - discount / 100)).toFixed(atbu.decimals) : '';
    $card.find('.jsProdSellPrice').val(sale);
    const amount = Number.isFinite(regular) ? regular.toFixed(atbu.decimals) : '—';
    $card.find('.abu-prod-meta').text(( $card.find('.jsProdSKU').val() || '—' ) + ' · ' + atbu.currency + ' ' + amount);
  }

  function addImage($card, attachment, selected) {
    if ($card.find('.jsImgWrapper input[type=hidden]').filter(function () { return String(this.value) === String(attachment.id); }).length) return;
    const $image = $('<img>', { src: attachment.url, alt: '' });
    const $id = $('<input>', { type: 'hidden', value: attachment.id });
    const $radio = $('<input>', { type: 'radio', value: attachment.id, class: 'jsRadioBox', 'aria-label': atbu.featured }).prop('checked', !!selected);
    const $remove = $('<button>', { type: 'button', class: 'button jsRemoveImg', 'aria-label': atbu.remove }).text('×');
    $card.find('.jsImgWrapper').append($('<p>').append($image, $id, $radio, $remove));
  }

  $container.on('click', '.jsImgeUploadBtn', function () {
    const $card = $(this).closest('li');
    const frame = wp.media({ title: atbu.images, library: { type: 'image' }, multiple: true });
    frame.on('select', function () {
      frame.state().get('selection').each(function (attachment) { addImage($card, attachment.toJSON(), false); });
      refresh();
    });
    frame.open();
  });
  $container.on('click', '.jsRemoveImg', function () {
    const $card = $(this).closest('li');
    $(this).closest('p').remove();
    if (!$card.find('.jsRadioBox:checked').length) $card.find('.jsRadioBox').first().prop('checked', true);
    changed();
  });
  $container.on('click', '.jsRemoveBlock', function () {
    if ($list.children('li').length > 1) $(this).closest('li').remove();
    refresh();
  });
  $container.on('click', '.jsAddProd', function () {
    if ($list.children('li').length >= 100) return;
    $list.append($template.clone());
    refresh();
  });
  $container.on('click', '.jsDuplicateBlock', function () {
    if ($list.children('li').length >= 100) return;
    const $source = $(this).closest('li');
    const $copy = $source.clone();
    // jQuery does not copy the current selection of selects and textareas reliably.
    $source.find('select, textarea').each(function (index) { $copy.find('select, textarea').eq(index).val($(this).val()); });
    const category = $source.find('.jsProdCat').val();
    $copy.find('.jsProdCat').html(categoryOptions).val(category);
    $copy.find('.jsCategorySearch, .jsProdSKU').val('');
    $copy.find('.jsSelectProduct').prop('checked', false);
    $copy.find('.jsFieldError').remove();
    $copy.find('[aria-invalid]').removeAttr('aria-invalid aria-describedby').removeClass('error');
    $copy.find('.jsRowError').empty().prop('hidden', true);
    $copy.find('.jsRadioBox').attr('name', 'atbu_copy_' + (++serial));
    $source.after($copy);
    refresh();
  });
  $container.on('input change', '.jsProdPrice, .jsProdDisc, .jsProdSKU', function () { updatePrice($(this).closest('li')); });
  $container.on('input', '.jsCategorySearch', function () {
    const query = this.value.toLowerCase();
    const $select = $(this).closest('li').find('.jsProdCat');
    const selected = $select.val();
    $select.html(categoryOptions);
    $select.find('option').each(function () {
      if (this.value !== '0' && this.value !== selected && !this.text.toLowerCase().includes(query)) $(this).remove();
    });
    $select.val(selected);
  });
  $container.on('click', '.abu-save-all', function () { $form[0].requestSubmit(); });
  $form.on('submit', async function (event) {
    event.preventDefault();
    if (busy) return;
    lock(true);
    message(t.checking);
    try {
      const current = snapshot();
      const result = await api('validate', { rows: JSON.stringify(rows()), status: $container.find('.jsProductStatus').val() });
      showErrors(result.errors);
      if (Object.keys(result.errors || {}).length) {
        message(t.correctErrors);
        $list.find('[aria-invalid=true]').first().trigger('focus');
        return;
      }
      await saveBatch();
      reviewedSnapshot = current;
      const $body = $container.find('.jsReviewRows').empty();
      rows().forEach(function (row, index) {
        const amount = Number(row.prod_discount) > 0 ? (price(row.prod_price) * (1 - Number(row.prod_discount) / 100)) : price(row.prod_price);
        const category = $list.children('li').eq(index).find('.jsProdCat option:selected').text();
        const $tr = $('<tr>');
        [row.prod_name, row.prod_sku || '—', atbu.currency + ' ' + amount.toFixed(atbu.decimals), category].forEach(function (value) { $tr.append($('<td>').text(value)); });
        $body.append($tr);
      });
      const publish = $container.find('.jsProductStatus').val() === 'publish';
      $container.find('.jsReviewSummary').text(rows().length + ' ' + (publish ? t.reviewPublish : t.reviewDraft));
      $container.find('.jsConfirmProducts').text(publish ? t.publishProducts : t.createDrafts);
      $container.find('.abu-review').prop('hidden', false).trigger('focus');
    } catch (error) { failure(error); }
    finally { lock(false); if ($list.find('[aria-invalid=true]').length) $list.find('[aria-invalid=true]').first().trigger('focus'); }
  });
  $container.on('click', '.jsConfirmProducts', async function () {
    if (busy || !reviewedSnapshot || reviewedSnapshot !== snapshot()) return;
    lock(true);
    clearTimeout(timer);
    try {
      await saveBatch();
      $container.find('.jsSaveProd, .abu-save-all').text(atbu.saving);
      submitting = true;
      HTMLFormElement.prototype.submit.call($form[0]);
    } catch (error) { failure(error); lock(false); }
  });
  $container.on('click', '.jsCancelReview', function () { $container.find('.abu-review').prop('hidden', true); $list.find('.jsProdName').first().trigger('focus'); });
  $container.on('input change', '.jsProdFormList input, .jsProdFormList select, .jsProdFormList textarea, .jsBatchName, .jsProductStatus', function () {
    if ($(this).is('.jsSelectProduct, .jsCategorySearch')) return;
    changed();
  });
  $container.on('focusout', '.jsProdSKU', async function () {
    if (busy) return;
    const current = snapshot();
    try {
      const result = await api('validate', { rows: JSON.stringify(rows()), status: $container.find('.jsProductStatus').val() });
      if (busy || current !== snapshot()) return;
      const errors = {};
      Object.keys(result.errors || {}).forEach(function (index) { if (result.errors[index].field === 'prod_sku') errors[index] = result.errors[index]; });
      showErrors(errors);
    } catch (error) { failure(error); }
  });
  $container.on('click', '.jsSaveBatch', function () { saveBatch().catch(function () {}); });
  $container.on('click', '.jsLoadBatch', async function () {
    const id = $container.find('.jsSavedBatches').val();
    if (!id || busy) return;
    if (conflicted && !window.confirm(t.discardChanges)) return;
    lock(true);
    clearTimeout(timer);
    try {
      if (saving) await saving;
      if (!conflicted && snapshot() !== savedSnapshot) await saveBatch();
      const batch = await api('load', { id: id });
      initialized = false;
      batchId = id;
      revision = batch.revision;
      conflicted = false;
      $container.find('.jsBatchName').val(batch.name);
      $container.find('.jsProductStatus').val(batch.status);
      if (!$container.find('.jsProductStatus').val()) $container.find('.jsProductStatus').val('draft');
      restore(batch.rows);
      savedSnapshot = snapshot();
      batchFields();
      reviewedSnapshot = '';
      $container.find('.abu-review').prop('hidden', true);
      message(t.batchLoaded);
    } catch (error) { failure(error); }
    finally { initialized = true; lock(false); }
  });
  $container.on('click', '.jsNewBatch', async function () {
    if (busy) return;
    if (conflicted && !window.confirm(t.discardChanges)) return;
    lock(true);
    clearTimeout(timer);
    try {
      if (saving) await saving;
      if (!conflicted && snapshot() !== savedSnapshot) await saveBatch();
      resetBatch();
    } catch (error) { failure(error); }
    finally { lock(false); }
  });
  function resetBatch() {
    initialized = false;
    batchId = uuid(); revision = 0; conflicted = false;
    $container.find('.jsBatchName').val('');
    $container.find('.jsProductStatus').val('draft');
    $container.find('.jsSavedBatches').val('');
    restore([]); batchFields();
    savedSnapshot = snapshot(); reviewedSnapshot = '';
    $container.find('.abu-review').prop('hidden', true);
    $container.find('.jsBulkMessage').empty();
    message(t.newBatch);
    initialized = true;
  }
  $container.on('click', '.jsDeleteBatch', async function () {
    const id = $container.find('.jsSavedBatches').val();
    if (!id || busy || !window.confirm(t.deleteBatch)) return;
    lock(true); clearTimeout(timer);
    try {
      if (saving) await saving;
      const batch = await api('load', { id: id });
      await api('delete', { id: id, revision: batch.revision });
      if (id === batchId) resetBatch();
      await listBatches();
      message(t.batchDeleted);
    } catch (error) { failure(error); }
    finally { lock(false); }
  });
  $container.on('change', '.jsSelectProduct', selectCount);
  $container.on('change', '.jsSelectAll', function () { $list.find('.jsSelectProduct').prop('checked', this.checked); selectCount(); });
  const bulkFields = { category: t.category, prod_shipping: t.shipping, prod_discount: t.discount, prod_stock: t.stock };
  Object.keys(bulkFields).forEach(function (key) {
    const $source = $template.find('[name="' + key + '[]"]');
    if (!$source.length || $source.closest('[hidden]').length) return;
    const $value = $source.clone().removeAttr('name id required').removeClass().addClass('jsBulkValue').attr('id', 'bulk_' + key);
    const $check = $('<input>', { type: 'checkbox', class: 'jsBulkEnabled', 'data-field': key });
    const $group = $('<div>', { class: 'abu-bulk-field' });
    $group.append($('<label>').append($check, document.createTextNode(' ' + bulkFields[key])));
    $group.append($('<label>', { class: 'screen-reader-text', for: 'bulk_' + key, text: bulkFields[key] }), $value);
    $container.find('.jsBulkFields').append($group);
  });
  $container.on('click', '.jsApplySelected', function () {
    const $selected = $list.children('li').filter(function () { return $(this).find('.jsSelectProduct').prop('checked'); });
    const $enabled = $container.find('.jsBulkEnabled:checked');
    if (!$selected.length || !$enabled.length) { $container.find('.jsBulkMessage').text(t.selectFields); return; }
    let valid = true;
    $enabled.each(function () {
      const input = $(this).closest('.abu-bulk-field').find('.jsBulkValue')[0];
      if (!input.checkValidity()) { input.reportValidity(); valid = false; }
    });
    if (!valid) return;
    $enabled.each(function () {
      const key = $(this).data('field');
      const value = $(this).closest('.abu-bulk-field').find('.jsBulkValue').val();
      $selected.each(function () {
        const $field = $(this).find('[name="' + key + '[]"]');
        if (key === 'category') { $field.html(categoryOptions); $(this).find('.jsCategorySearch').val(''); }
        $field.val(value).trigger('change');
      });
    });
    showErrors({});
    refresh();
    $container.find('.jsBulkMessage').text($selected.length + ' ' + t.updated);
  });
  window.addEventListener('beforeunload', function (event) {
    if (!submitting && (saving || snapshot() !== savedSnapshot)) { event.preventDefault(); event.returnValue = ''; }
  });
  window.addEventListener('pageshow', function () {
    submitting = false;
    if (busy) { lock(false); $container.find('.jsSaveProd').text(atbu.save); }
  });
  $container.find('.jsBatchName').val(atbu.batchName || '');
  $container.find('.jsProductStatus').val(atbu.status || 'draft');
  if (!$container.find('.jsProductStatus').val()) $container.find('.jsProductStatus').val('draft');
  if (atbu.retry.length) restore(atbu.retry);
  refresh();
  savedSnapshot = snapshot();
  batchFields();
  initialized = true;
  showErrors(atbu.rowErrors);
  listBatches().catch(failure);
});
