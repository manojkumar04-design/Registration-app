$(function () {
  const $form = $('#regForm');
  const required = ['first_name', 'last_name', 'email', 'phone', 'dob', 'gender',
                    'address', 'city', 'state', 'pincode', 'course', 'qualification', 'agree'];
  const patterns = {
    email:   [/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email.'],
    phone:   [/^[6-9]\d{9}$/, 'Enter a valid 10-digit mobile number.'],
    pincode: [/^[1-9]\d{5}$/, 'Enter a valid 6-digit PIN code.']
  };

  const field = name => $form.find(`[name="${name}"]`);

  function value(name) {
    const $f = field(name);
    if ($f.is(':radio, :checkbox')) return $f.filter(':checked').val() || '';
    return $.trim($f.val());
  }

  function clearErrors() {
    $form.find('.error').remove();
    $form.find('.invalid').removeClass('invalid');
    $('#formError').prop('hidden', true);
  }

  function showErrors(errors) {
    $.each(errors, (name, message) => {
      const $f = field(name).addClass('invalid');
      const $box = $f.first().closest('.field, .agree, .grid > label');
      $('<span class="error">').text(message).appendTo($box);
    });
    $('#formError').text('Please correct the highlighted fields.').prop('hidden', false);
    $form.find('.invalid').first().trigger('focus');
  }

  function validate() {
    const errors = {};
    required.forEach(name => { if (!value(name)) errors[name] = 'This field is required.'; });
    $.each(patterns, (name, [regex, message]) => {
      if (value(name) && !regex.test(value(name))) errors[name] = message;
    });
    if (value('dob') && new Date(value('dob')) >= new Date()) errors.dob = 'Date must be in the past.';
    return errors;
  }

  function showResult(res) {
    const $body = $('#resultBody').empty();
    $.each(res.data, (label, val) => {
      // .text() escapes user input, preventing XSS
      $('<tr>').append($('<th>').text(label), $('<td>').text(val)).appendTo($body);
    });
    $('#refNo').text(res.reference);
    $('#submittedAt').text(res.submitted_at);
    $('#formSection').prop('hidden', true);
    $('#resultSection').prop('hidden', false).find('h2').trigger('focus');
  }

  $form.on('submit', function (e) {
    e.preventDefault();
    clearErrors();

    const errors = validate();
    if (!$.isEmptyObject(errors)) return showErrors(errors);

    const $btn = $('#submitBtn').prop('disabled', true).text('Submitting...');

    $.ajax({ url: $form.attr('action'), method: 'POST', data: $form.serialize(), dataType: 'json' })
      .done(showResult)
      .fail(xhr => {
        if (xhr.responseJSON && xhr.responseJSON.errors) return showErrors(xhr.responseJSON.errors);
        $('#formError').text('Submission failed. Check that the app is running on a PHP server.').prop('hidden', false);
      })
      .always(() => $btn.prop('disabled', false).text('Submit Application'));
  });

  $form.on('reset', clearErrors);
  $('#printBtn').on('click', () => window.print());
  $('#newBtn').on('click', () => {
    $form[0].reset();
    $('#resultSection').prop('hidden', true);
    $('#formSection').prop('hidden', false);
  });
});
