window.initMembersEvents = function() {
    const searchInput = document.getElementById('member-search');
    const statusSelect = document.getElementById('member-status');
    let debounceTimer = null;

    function reloadMembers() {
        const searchValue = searchInput.value;
        const status = encodeURIComponent(statusSelect.value);
        let url = '../api/members_table.php?';
        if (searchValue.trim()) url += 'search=' + encodeURIComponent(searchValue.trim()) + '&';
        if (status) url += 'status=' + status;

        console.log("Fetching members from:", url); // Debug log

        fetch(url)
            .then(res => {
                if (!res.ok) {
                    console.error("Network response was not ok:", res.status, res.statusText);
                    throw new Error("Network response was not ok");
                }
                return res.text();
            })
            .then(html => {
                document.getElementById('members-tbody').innerHTML = html;
                console.log("Table updated successfully.");
            })
            .catch(err => {
                document.getElementById('members-tbody').innerHTML = `<tr><td colspan="8" class="text-danger">Error loading members: ${err.message}</td></tr>`;
                console.error("AJAX error:", err);
            });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(reloadMembers, 250);
        });
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', reloadMembers);
    }

    // Initial load
    reloadMembers();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initMembersEvents);
} else {
    window.initMembersEvents();
}