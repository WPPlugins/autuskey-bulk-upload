jQuery(document).ready(function ($) {

  /**
   * Remove Product Block
   */
  $(".jsProdFormList").on('click', '.jsRemoveBlock', function () {
    if ($(".jsProdFormList li").length > 1) {
      $(this).closest('li').remove();
    }
  });

  /**
   * Add Gallery Images
   */
  $('.jsProdFormList').on('click', '.jsImgeUploadBtn', function (e) {
    e.preventDefault();

    const button = $(this);

    // Check if WordPress media uploader is available
    if (typeof wp !== 'undefined' && wp.media && wp.media.editor) {
      wp.media.editor.send.attachment = function (props, attachment) {
        displayGalleryImage(button, attachment);
      };

      wp.media.editor.open(button);
    }
  });

  /**
   * Display Gallery Images
   * @param {object} button - The button triggering the gallery image upload
   * @param {object} attachment - The attachment object from WordPress media library
   */
  function displayGalleryImage(button, attachment) {
    const parent = button.closest('li');
    const index = parent.index();
    const container = $(".jsImgWrapper", parent);

    // Create image preview and inputs
    const img = $('<img/>').attr('src', attachment.url).attr('alt', 'Gallery Image');
    const input = $('<input/>').attr({
      type: 'hidden',
      name: `gallery_img_${index}[]`,
      value: attachment.id,
    });
    const checkbox = $('<input/>').attr({
      type: 'radio',
      name: `featured_img_${index}`,
      value: attachment.id,
      class: 'jsRadioBox radiobox',
    });
    const removeIcon = $('<span/>').addClass('dashicons dashicons-no-alt jsRemoveImg');

    // Append elements to the wrapper
    const wrapper = $('<p/>').append(img, input, checkbox, removeIcon);
    container.append(wrapper);

    // Trigger first radio button as the default
    $(".jsRadioBox", parent).eq(0).prop('checked', true);
  }

  /**
   * Remove Gallery Images
   */
  $(".jsProdFormList").on('click', '.jsRemoveImg', function () {
    $(this).closest('p').remove();

    // Trigger the first available radio button as the default
    $(".jsRadioBox", ".jsImgWrapper").eq(0).prop('checked', true);
  });

  /**
   * On price change, calculate and update the sell price
   */
  $(".jsProdFormList").on('change', '.jsProdDisc', function () {
    const parent = $(this).closest('li');
    const price = parseFloat($(".jsProdPrice", parent).val()) || 0;
    const discount = parseFloat($(this).val()) || 0;

    // Calculate sell price
    const totalDiscount = (price * discount) / 100;
    const sellPrice = Math.round(price - totalDiscount);

    $(".jsProdSellPrice", parent).val(sellPrice);
  });

  /**
   * Validate form before submission
   */
  $(".jsSaveProd").on('click', function (e) {
    let isValid = true;

    $("li", ".jsProdFormList").each(function () {
      const $el = $(this);

      // Validate product name
      const prodName = $(".jsProdName", $el);
      if (!prodName.val().trim()) {
        prodName.addClass('error');
        isValid = false;
      } else {
        prodName.removeClass('error');
      }

      // Validate product price
      const prodPrice = $(".jsProdPrice", $el);
      if (!prodPrice.val().trim()) {
        prodPrice.addClass('error');
        isValid = false;
      } else {
        prodPrice.removeClass('error');
      }
    });

    if (!isValid) {
      e.preventDefault();
      alert('Please fill in all required fields.'); // Optional alert for user feedback
    }

    return isValid;
  });

  /**
   * Accept only decimal input
   */
  $(".jsDecimal").on('keydown', function (event) {
    const allowedKeys = [
      8, 9, 37, 39, 46, // Backspace, Tab, Left Arrow, Right Arrow, Delete
      190, // Period (.)
    ];

    // Allow numeric keys (top row and keypad)
    if (
      (event.keyCode >= 48 && event.keyCode <= 57) || // Numbers (0-9)
      (event.keyCode >= 96 && event.keyCode <= 105) // Numpad Numbers (0-9)
    ) {
      return;
    }

    // Allow only allowed keys
    if (allowedKeys.includes(event.keyCode)) {
      // Prevent multiple periods
      if (event.keyCode === 190 && $(this).val().indexOf('.') !== -1) {
        event.preventDefault();
      }
      return;
    }

    // Prevent all other keys
    event.preventDefault();
  });

  /**
   * Add New Product
   */
  $(".jsAddProd").on('click', function (e) {
    e.preventDefault();

    const lidata = $("li", '.jsProdFormList').eq(0).clone();

    // Reset fields to default
    $(".jsProdCat option", lidata).prop('selected', false).first().prop('selected', true);
    $(".jsProdCat1 option", lidata).prop('selected', false).first().prop('selected', true);
    $(".jsProdCat2 option", lidata).prop('selected', false).first().prop('selected', true);
    $(".jsProdName, .jsProdSKU, .jsProdPrice, .jsProdSellPrice, .jsStock, .jsProdDesc, .jsWeight, .jsLength, .jsWidth, .jsHeight", lidata)
      .val('')
      .removeClass('error');
    $(".jsProdDisc option", lidata).prop('selected', false).first().prop('selected', true);
    $(".jsImgWrapper", lidata).empty();

    $('.jsProdFormList').append(lidata);
  });

  /**
   * Fetch Subcategories on Product Category Change
   */
  jQuery(document).ready(function ($) {
    $(".jsProdFormList").on("change", ".jsProdCat", function () {
      const parent = $(this).closest("li");
      const parentcat = $(".jsProdCat", parent).val();
      const ajaxUrl = `${bulk_uploader_url.url}/prod_categories.php`;
  
      $.ajax({
        method: "POST",
        url: ajaxUrl,
        data: {
          parent_cat: parentcat,
          _ajax_nonce: bulk_uploader_url.nonce // Include nonce here
        },
        success: function (data) {
          $(".jsProdCat1", parent).html(data);
        },
        error: function (err) {
          console.error("Error fetching subcategories:", err);
        }
      });
    });
  });  

  /**
   * Fetch Subcategories on Sub-Category 1 Change
   */
  $(".jsProdFormList").on('change', '.jsProdCat1', function () {
    const parent = $(this).closest('li');
    const parentcat = $(".jsProdCat1", parent).val();
    const ajaxUrl = `${bulk_uploader_url.url}/prod_categories.php`;

    $.ajax({
      method: "POST",
      url: ajaxUrl,
      data: { parent_cat: parentcat },
      success: function (data) {
        $('.jsProdCat2', parent).html(data);
      },
      error: function (err) {
        console.error('Error fetching subcategories:', err);
      }
    });
  });

  /**
   * Import Products
   */
  $(".jsImportProd").on('click', function () {
    $(this).text("Importing...");
    return true; // Allow form submission
  });

});