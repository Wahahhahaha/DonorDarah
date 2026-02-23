document.addEventListener('DOMContentLoaded', function () {
    let table1 = $("#table1")
    let table2 = $("#table2")

    function setTableColor() {
        document.querySelectorAll('.dataTables_paginate .pagination').forEach(function (dt) {
            dt.classList.add('pagination-primary')
        })
    }

    let jquery_datatable

    if (table1.length) {
        let table1Options = {
            responsive: true
        }

        let orderAttr = table1.data("order")
        if (orderAttr === "desc-first-col") {
            table1Options.order = [[0, "desc"]]
        } else if (orderAttr === "asc-first-col") {
            table1Options.order = [[0, "asc"]]
        }

        jquery_datatable = table1.DataTable(table1Options)
        jquery_datatable.on('draw', setTableColor)
    }

    if (table2.length) {
        let customized_datatable = table2.DataTable({
            responsive: true,
            pagingType: 'simple',
            dom:
                "<'row'<'col-3'l><'col-9'f>>" +
                "<'row dt-row'<'col-sm-12'tr>>" +
                "<'row'<'col-4'i><'col-8'p>>",
            language: {
                info: "Page _PAGE_ of _PAGES_",
                lengthMenu: "_MENU_ ",
                search: "",
                searchPlaceholder: "Search.."
            }
        })

        customized_datatable.on('draw', setTableColor)
    }

    setTableColor()
})
