/* BizPermit Kenya - small helpers used on the logged-in pages */

document.addEventListener("DOMContentLoaded", function () {

    /* Ask for confirmation before delete buttons: <form data-confirm="Are you sure?"> */
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            if (!confirm(form.getAttribute("data-confirm"))) {
                e.preventDefault();
            }
        });
    });

    /* Licence form: fill in the expiry date from the issue date + licence validity */
    const issue = document.getElementById("issue_date");
    const type = document.getElementById("type_id");
    const expiry = document.getElementById("expiry_date");

    if (issue && type && expiry) {
        let touched = expiry.value !== "";

        expiry.addEventListener("input", function () { touched = true; });

        function autoExpiry() {
            if (touched && expiry.value !== "" && expiry.dataset.auto !== "1") { return; }
            const opt = type.options[type.selectedIndex];
            const months = opt ? parseInt(opt.getAttribute("data-months") || "0", 10) : 0;
            if (!issue.value || !months) { return; }

            const d = new Date(issue.value + "T00:00:00");
            d.setMonth(d.getMonth() + months);
            expiry.value = d.getFullYear() + "-" +
                String(d.getMonth() + 1).padStart(2, "0") + "-" +
                String(d.getDate()).padStart(2, "0");
            expiry.dataset.auto = "1";
        }

        issue.addEventListener("change", autoExpiry);
        type.addEventListener("change", autoExpiry);
        expiry.addEventListener("input", function () { expiry.dataset.auto = "0"; });
    }

    /* Licence select in the issue form: only show licences of the chosen business */
    const issueBusiness = document.getElementById("issue_business");
    const issueLicense = document.getElementById("issue_license");

    if (issueBusiness && issueLicense) {
        function filterLicenses() {
            const b = issueBusiness.value;
            Array.from(issueLicense.options).forEach(function (o) {
                const show = o.value === "" || o.getAttribute("data-business") === b;
                o.hidden = !show;
                o.disabled = !show;
            });
            if (issueLicense.selectedOptions.length && issueLicense.selectedOptions[0].disabled) {
                issueLicense.value = "";
            }
        }
        issueBusiness.addEventListener("change", filterLicenses);
        filterLicenses();
    }
});
