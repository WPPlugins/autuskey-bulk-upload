jQuery(document).ready(function ($) {

  // Limit all interactions to the plugin container
  const $container = $('.abu-admin');
  if (!$container.length) return;

  /** Remove Product Block */
  $container.on('click', '.jsRemoveBlock', function (e) {
    e.preventDefault();
    const $list = $container.find('.jsProdFormList');
    if ($list.find('li').length > 1) {
      $(this).closest('li').remove();
    }
  });

  /** Add Gallery Images (WordPress media) */
  $container.on('click', '.jsImgeUploadBtn', function (e) {
    e.preventDefault();
    const button = $(this);

    if (typeof wp !== 'undefined' && wp.media && wp.media.editor) {
      wp.media.editor.send.attachment = function (props, attachment) {
        displayGalleryImage(button, attachment);
      };
      wp.media.editor.open(button);
    }
  });

  function displayGalleryImage(button, attachment) {
    const parent = button.closest('li');
    const index = parent.index();
    const containerImg = parent.find('.jsImgWrapper');

    const img = $('<img/>').attr('src', attachment.url).attr('alt', 'Gallery Image');
    const input = $('<input/>').attr({ type: 'hidden', name: `gallery_img_${index}[]`, value: attachment.id });
    const checkbox = $('<input/>').attr({ type: 'radio', name: `featured_img_${index}`, value: attachment.id, class: 'jsRadioBox radiobox' });
    const removeIcon = $('<span/>').addClass('dashicons dashicons-no-alt jsRemoveImg');

    const wrapper = $('<p/>').append(img, input, checkbox, removeIcon);
    containerImg.append(wrapper);

    parent.find('.jsRadioBox').first().prop('checked', true);
  }

  /** Remove Gallery Images */
  $container.on('click', '.jsRemoveImg', function (e) {
    e.preventDefault();
    $(this).closest('p').remove();
    $container.find('.jsRadioBox').first().prop('checked', true);
  });

  /** Calculate sell price on discount change */
  $container.on('change', '.jsProdDisc', function () {
    const parent = $(this).closest('li');
    const price = parseFloat(parent.find('.jsProdPrice').val()) || 0;
    const discount = parseFloat($(this).val()) || 0;
    const totalDiscount = (price * discount) / 100;
    const sellPrice = Math.round(price - totalDiscount);
    parent.find('.jsProdSellPrice').val(sellPrice);
  });

  /** Validate before submit */
  $container.on('click', '.jsSaveProd', function (e) {
    let isValid = true;
    $container.find('.jsProdFormList li').each(function () {
      const $el = $(this);
      const prodName = $el.find('.jsProdName');
      if (!prodName.val() || !prodName.val().trim()) { prodName.addClass('error'); isValid = false; } else { prodName.removeClass('error'); }
      const prodPrice = $el.find('.jsProdPrice');
      if (!prodPrice.val() || !prodPrice.val().trim()) { prodPrice.addClass('error'); isValid = false; } else { prodPrice.removeClass('error'); }
    });

    if (!isValid) {
      e.preventDefault();
      alert('Please fill in all required fields.');
    }
    return isValid;
  });

  /** Accept only decimal input */
  $container.on('keydown', '.jsDecimal', function (event) {
    const allowedKeys = [8, 9, 37, 39, 46, 190];
    if ((event.keyCode >= 48 && event.keyCode <= 57) || (event.keyCode >= 96 && event.keyCode <= 105)) { return; }
    if (allowedKeys.includes(event.keyCode)) {
      if (event.keyCode === 190 && $(this).val().indexOf('.') !== -1) { event.preventDefault(); }
      return;
    }
    event.preventDefault();
  });

  /** Add New Product - duplicates the first card */
  $container.on('click', '.jsAddProd', function (e) {
    e.preventDefault();
    const $list = $container.find('.jsProdFormList');
    const $first = $list.find('li').first();
    const $clone = $first.clone();

    // Reset inputs in clone
    $clone.find('input[type="text"], input[type="number"], textarea').val('').removeClass('error');
    $clone.find('select').prop('selectedIndex', 0);
    $clone.find('.jsImgWrapper').empty();

    $list.append($clone);
  refreshProductState();
  });

  /** Fetch Subcategories on category change */
  $container.on('change', '.jsProdCat', function () {
    const parent = $(this).closest('li');
    const parentcat = parent.find('.jsProdCat').val();
    const $child = parent.find('.jsProdCat1');
    const ajaxUrl = bulk_uploader_url.ajax_url;

    // Clear child while loading
    $child.html('<option>' + (bulk_uploader_url.loading_text || 'Loading...') + '</option>');

    $.ajax({
      method: 'POST',
      url: ajaxUrl,
      data: { action: 'ab_get_subcategories', parent_cat: parentcat, nonce: bulk_uploader_url.nonce },
      dataType: 'json',
      success: function (res) {
        if (res.success) {
          $child.html(res.data);
        } else {
          console.error('Error response:', res.data);
          $child.html('<option value="">' + (bulk_uploader_url.error_text || 'Unable to load') + '</option>');
        }
      },
      error: function (xhr, status, err) {
        console.error('Error fetching subcategories:', status, err, xhr.responseText);
        $child.html('<option value="">' + (bulk_uploader_url.error_text || 'Unable to load') + '</option>');
      }
    });
  });

  /** Fetch Subcategories on sub-category change */
  $container.on('change', '.jsProdCat1', function () {
    const parent = $(this).closest('li');
    const parentcat = parent.find('.jsProdCat1').val();
    const $child = parent.find('.jsProdCat2');
    const ajaxUrl = bulk_uploader_url.ajax_url;

    $child.html('<option>' + (bulk_uploader_url.loading_text || 'Loading...') + '</option>');

    $.ajax({
      method: 'POST',
      url: ajaxUrl,
      data: { action: 'ab_get_subcategories', parent_cat: parentcat, nonce: bulk_uploader_url.nonce },
      dataType: 'json',
      success: function (res) {
        if (res.success) {
          $child.html(res.data);
        } else {
          console.error('Error response:', res.data);
          $child.html('<option value="">' + (bulk_uploader_url.error_text || 'Unable to load') + '</option>');
        }
      },
      error: function (xhr, status, err) {
        console.error('Error fetching subcategories:', status, err, xhr.responseText);
        $child.html('<option value="">' + (bulk_uploader_url.error_text || 'Unable to load') + '</option>');
      }
    });
  });

  /** Import Products button text change (if present) */
  $container.on('click', '.jsImportProd', function () { $(this).text('Importing...'); return true; });

  /** Duplicate product card */
  $container.on('click', '.jsDuplicateBlock', function (e) {
    e.preventDefault();
    const $current = $(this).closest('li');
    const $clone = $current.clone();
    // Keep values for duplicate (copy) but ensure inputs are clean of any JS state
    $clone.find('.jsImgWrapper').clone();
    $current.after($clone);
    refreshProductState();
  });

  /** Update header metadata when name/sku/price changes */
  $container.on('input change', '.jsProdName, .jsProdSKU, .jsProdPrice', function () {
    const $li = $(this).closest('li');
    updateHeaderMeta($li);
    refreshProductState();
  });

  /** Remove product: also renumber */
  $container.on('click', '.jsRemoveBlock', function (e) {
    // Note: handler above already removes; here we just refresh state afterwards
    setTimeout(refreshProductState, 10);
  });

  /** Save All button wiring */
  $container.on('click', '.abu-save-all', function (e) {
    e.preventDefault();
    // Trigger the form save button which already has validation
    $container.find('.jsSaveProd').trigger('click');
  });

  /** Rebuild product header names, gallery input names and Save All counter */
  function refreshProductState() {
    const $list = $container.find('.jsProdFormList');
    const $items = $list.find('li');
    $items.each(function (index) {
      const $li = $(this);
      const title = $li.find('.abu-prod-title strong');
      const counter = $li.find('.prd-count');
      counter.text(index + 1);
      title.text('Product ' + (index + 1));

      // Update header meta based on inputs
      updateHeaderMeta($li);

      // Ensure inputs/selects have unique ids and labels point to them
      // Product name
      const $name = $li.find('.jsProdName');
      $name.attr('id', 'prod_name_' + index);
      $li.find('label[for^="prod_name_"]').attr('for', 'prod_name_' + index);

      // Description
      const $desc = $li.find('.jsProdDesc');
      $desc.attr('id', 'prod_desc_' + index);
      $li.find('label[for^="prod_desc_"]').attr('for', 'prod_desc_' + index);

      // SKU
      const $sku = $li.find('.jsProdSKU');
      $sku.attr('id', 'prod_sku_' + index);
      $li.find('label[for^="prod_sku_"]').attr('for', 'prod_sku_' + index);

      // Stock
      const $stock = $li.find('.jsStock');
      $stock.attr('id', 'prod_stock_' + index);
      $li.find('label[for^="prod_stock_"]').attr('for', 'prod_stock_' + index);

      // Price
      const $price = $li.find('.jsProdPrice');
      $price.attr('id', 'prod_price_' + index);
      $li.find('label[for^="prod_price_"]').attr('for', 'prod_price_' + index);

      // Discount
      const $disc = $li.find('.jsProdDisc');
      $disc.attr('id', 'prod_disc_' + index);
      $li.find('label[for^="prod_disc_"]').attr('for', 'prod_disc_' + index);

      // Sell price
      const $sell = $li.find('.jsProdSellPrice');
      $sell.attr('id', 'prod_sell_price_' + index);
      $li.find('label[for^="prod_sell_price_"]').attr('for', 'prod_sell_price_' + index);

      // Categories
      $li.find('.jsProdCat').attr('id', 'category_' + index);
      $li.find('label[for^="category_"]').attr('for', 'category_' + index);
      $li.find('.jsProdCat1').attr('id', 'category_level_1_' + index);
      $li.find('label[for^="category_level_1_"]').attr('for', 'category_level_1_' + index);
      $li.find('.jsProdCat2').attr('id', 'category_level_2_' + index);
      $li.find('label[for^="category_level_2_"]').attr('for', 'category_level_2_' + index);

      // Shipping
      $li.find('select[name="prod_shipping[]"]').attr('id', 'prod_shipping_' + index);
      $li.find('label[for^="prod_shipping_"]').attr('for', 'prod_shipping_' + index);

      // Images button
      $li.find('.jsImgeUploadBtn').attr('id', 'prod_images_' + index);

      // Update gallery inputs' names (so radios are unique per product)
      $li.find('.jsImgWrapper p').each(function () {
        const $p = $(this);
        const $input = $p.find('input[type="hidden"]');
        const imgId = $input.val() || '';
        $input.attr('name', `gallery_img_${index}[]`);
        $p.find('input[type="radio"]').attr('name', `featured_img_${index}`);
      });
    });

    // Update Save All button with count and enable/disable
    const count = $items.length;
    const $saveAll = $container.find('.abu-save-all');
    $saveAll.text(`Save All Products (${count})`);
    if (count > 0) $saveAll.prop('disabled', false); else $saveAll.prop('disabled', true);
  }

  function updateHeaderMeta($li) {
    const name = $li.find('.jsProdName').val() || '';
    const sku = $li.find('.jsProdSKU').val() || 'Not set';
    const priceVal = parseFloat($li.find('.jsProdPrice').val()) || 0;
    const price = priceVal ? `$${priceVal.toFixed(2)}` : '$0.00';
    $li.find('.abu-prod-meta').text(`SKU: ${sku} \u00A0 Price: ${price}`);
  }

  // initialize state on load
  refreshProductState();

});