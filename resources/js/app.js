import * as bootstrap from 'bootstrap';
import $ from 'jquery';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-responsive-bs5';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

function initLeaveApplicationsTable() {
    const table = document.querySelector('#leaveApplicationsTable');

    if (!table) {
        return;
    }

    const filterContainer = document.querySelector('[data-table-filters]');
    const filterFields = filterContainer ? [...filterContainer.querySelectorAll('[data-filter]')] : [];
    const getFilters = () => Object.fromEntries(
        filterFields.map((field) => [field.dataset.filter, field.value.trim()]),
    );
    const leaveTable = new DataTable(table, {
        responsive: true,
        processing: true,
        serverSide: true,
        searchDelay: 350,
        deferRender: true,
        pageLength: 10,
        lengthMenu: [
            [10, 25, 50, 100],
            [10, 25, 50, 100],
        ],
        ajax: {
            url: table.dataset.datatableUrl,
            data(data) {
                data.filters = getFilters();
            },
        },
        columns: [
            { data: 'id' },
            { data: 'staff_no' },
            { data: 'nama' },
            { data: 'jenis_cuti' },
            { data: 'tarikh_mohon' },
            { data: 'hari' },
            { data: 'status' },
            { data: 'approved_by' },
            { data: 'tindakan' },
        ],
        order: [[0, 'desc']],
        columnDefs: [
            { targets: -1, orderable: false, searchable: false },
        ],
        language: {
            processing: 'Memproses...',
            search: 'Carian:',
            lengthMenu: 'Papar _MENU_ rekod',
            info: 'Papar _START_ hingga _END_ daripada _TOTAL_ rekod',
            infoEmpty: 'Tiada rekod',
            infoFiltered: '(ditapis daripada _MAX_ jumlah rekod)',
            zeroRecords: 'Tiada rekod yang sepadan',
            paginate: {
                first: 'Pertama',
                last: 'Terakhir',
                next: 'Seterusnya',
                previous: 'Sebelum',
            },
        },
    });

    let filterTimer = null;
    const redrawTable = () => {
        window.clearTimeout(filterTimer);
        filterTimer = window.setTimeout(() => leaveTable.ajax.reload(null, true), 250);
    };

    filterFields.forEach((field) => {
        field.addEventListener('input', redrawTable);
        field.addEventListener('change', redrawTable);
    });

    document.querySelector('[data-reset-filters]')?.addEventListener('click', () => {
        filterFields.forEach((field) => {
            field.value = '';
        });
        leaveTable.search('');
        leaveTable.ajax.reload(null, true);
    });
}

function initDeleteModal() {
    const deleteModal = document.getElementById('deleteModal');

    if (!deleteModal) {
        return;
    }

    deleteModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        const form = deleteModal.querySelector('[data-delete-form]');
        const applicant = deleteModal.querySelector('[data-delete-applicant]');

        form.action = trigger.dataset.deleteUrl;
        applicant.textContent = trigger.dataset.deleteApplicant;
    });
}

function initDetailRows() {
    const container = document.querySelector('[data-detail-rows]');
    const template = document.querySelector('#detailRowTemplate');
    const addButton = document.querySelector('[data-add-detail-row]');

    if (!container || !template || !addButton) {
        return;
    }

    const reindexRows = () => {
        container.querySelectorAll('[data-detail-row]').forEach((row, index) => {
            row.querySelector('[data-row-number]').textContent = index + 1;
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/details\[\d+]/, `details[${index}]`);
            });
        });

        const removeButtons = container.querySelectorAll('[data-remove-detail-row]');
        removeButtons.forEach((button) => {
            button.disabled = removeButtons.length === 1;
        });
    };

    addButton.addEventListener('click', () => {
        const nextIndex = container.querySelectorAll('[data-detail-row]').length;
        const html = template.innerHTML.replaceAll('__INDEX__', nextIndex);
        container.insertAdjacentHTML('beforeend', html);
        reindexRows();
    });

    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-detail-row]');

        if (!button) {
            return;
        }

        button.closest('[data-detail-row]').remove();
        reindexRows();
    });

    reindexRows();
}

document.addEventListener('DOMContentLoaded', () => {
    initLeaveApplicationsTable();
    initDeleteModal();
    initDetailRows();
});
