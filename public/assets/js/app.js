// Shared admin JS.
// Module-specific behaviour (item autocomplete, live invoice totals) will be
// added here as those views are built (see /api/items/search and
// /api/invoices/calculate).

function hideSidebar() {
    let sidebar = document.getElementById("sidebar");
    console.log('working',sidebar.classList.contains("hide-sidebar"));

    if(!sidebar.classList.contains("hide-sidebar")) {
        sidebar.classList.add("hide-sidebar");
    } else {
        sidebar.classList.remove("hide-sidebar");
    }
}