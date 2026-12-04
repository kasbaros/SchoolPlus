import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import $ from 'jquery';
import 'select2';
import { Turbo } from '@hotwired/turbo';


import 'datatables.net';
import 'datatables.net-select';
import 'datatables.net-bs5';
import 'datatables.net-buttons';
import 'datatables.net-buttons-bs5';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-select-bs5';
import 'datatables.net-responsive-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.min.css';
import 'datatables.net-select-bs5/css/select.bootstrap5.min.css';
import 'datatables.net-responsive-bs5/css/responsive.bootstrap5.min.css';


import './bootstrap';


import 'tom-select/dist/css/tom-select.bootstrap5.css';


Turbo.start();


window.$ = window.jQuery = $;
window.DataTable = DataTable;


window.Pusher = Pusher;
window.Echo = new Echo({
  broadcaster: 'pusher',
  key: process.env.MIX_PUSHER_APP_KEY,
  wsHost: window.location.hostname,
  wsPort: 6001,
  forceTLS: false,
  disableStats: true
});


document.addEventListener('turbo:load', () => {

  $('.select2').select2({
    theme: 'bootstrap-5',
    width: '100%'
  });
});

document.addEventListener('turbo:frame-load', event => {

  const frame = event.target;
  $(frame)
    .find('.select2')
    .select2({
      theme: 'bootstrap-5',
      width: '100%',
      dropdownParent: $(frame.closest('.modal') || 'body')
    });
});


$(document).ready(function () {
  const table = $('#studentsTable').DataTable({
    responsive: true,
    select: {
      style: 'multi',
      selector: 'td:first-child'
    },
    columnDefs: [
      {
        orderable: false,
        className: 'select-checkbox',
        targets: 0
      }
    ],
    order: [[1, 'asc']],
    language: {
      emptyTable: 'No students available for promotion'
    },
    dom: 'Bfrtip',
    buttons: ['selectAll', 'selectNone']
  });

  table.on('select deselect', function () {
    const selectedCount = table.rows({ selected: true }).count();
    $('#selectedCount').text(selectedCount);
    $('#confirmPromotionBtn').prop('disabled', selectedCount === 0);
  });

  $('#promotionForm').on('submit', function (e) {
    const selectedRows = table.rows({ selected: true }).data();
    if (selectedRows.length === 0) {
      e.preventDefault();
      return false;
    }

    $(this).find('input[name="student_ids[]"]').remove();

    table.rows({ selected: true }).every(function () {
      const data = this.data();
      const studentId = data[1];
      $('#promotionForm').append(`<input type="hidden" name="student_ids[]" value="${studentId}">`);
    });

    return true;
  });
});
