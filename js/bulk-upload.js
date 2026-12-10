jQuery(function ($) {
  const $container = $('.abu-admin');
  if (!$container.length) return;
  const $form = $container.find('.jsProdForm');
  const $list = $container.find('.jsProdFormList');
  const $template = $list.children('li').first().clone();
  const categoryOptions = $template.find('.jsProdCat').html();
  let busy = false;
  let serial = 0;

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
  $form.on('submit', function (event) {
    if (busy) { event.preventDefault(); return; }
    let valid = true;
    $list.children('li').each(function () {
      const $name = $(this).find('.jsProdName');
      const $price = $(this).find('.jsProdPrice');
      const nameValid = !!$name.val().trim();
      const priceValid = /^\d+(?:[.,]\d+)?$/.test($price.val().trim()) && Number.isFinite(price($price.val()));
      $name.toggleClass('error', !nameValid);
      $price.toggleClass('error', !priceValid);
      valid = valid && nameValid && priceValid;
    });
    if (!valid) { event.preventDefault(); window.alert(atbu.invalid); return; }
    busy = true;
    $container.find('button').prop('disabled', true);
    $container.find('.jsSaveProd, .abu-save-all').text(atbu.saving);
  });
  window.addEventListener('pageshow', function () {
    if (busy) { busy = false; $container.find('button').prop('disabled', false); $container.find('.jsSaveProd').text(atbu.save); refresh(); }
  });

  if (atbu.retry.length) {
    $list.empty();
    atbu.retry.forEach(function (row) {
      const $card = $template.clone();
      Object.keys(row).forEach(function (key) { $card.find('[name="' + key + '[]"]').val(row[key]); });
      (row.images || []).forEach(function (id) {
        const attachment = wp.media.attachment(Number(id));
        addImage($card, { id: id, url: '' }, Number(id) === Number(row.featured));
        attachment.fetch().then(function () {
          $card.find('.jsImgWrapper input[type=hidden]').filter(function () { return String(this.value) === String(id); }).siblings('img').attr('src', attachment.get('url'));
        });
      });
      $list.append($card);
    });
  }
  refresh();
});
