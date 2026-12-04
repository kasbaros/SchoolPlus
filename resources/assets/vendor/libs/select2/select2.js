import jQuery from 'jquery';

window.$ = window.jQuery = jQuery;

require('select2');

document.addEventListener('DOMContentLoaded', function () {
  jQuery('.select2-multiple').select2({
    theme: 'bootstrap-5',
    width: '100%',
    placeholder: 'Select options',
    allowClear: true,
    closeOnSelect: false
  });
});
