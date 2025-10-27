window.initMembersEvents = function() {
    const searchInput = document.getElementById('member-search');
    const statusSelect = document.getElementById('member-status');
    let debounceTimer = null;

    function reloadMembers() {
        const searchValue = searchInput.value;
        const status = encodeURIComponent(statusSelect.value);
        let url = '/api/members_table.php?';
        if (searchValue.trim()) url += 'search=' + encodeURIComponent(searchValue.trim()) + '&';
        if (status) url += 'status=' + status;

        fetch(url)
            .then(res => res.text())
            .then(html => {
                document.getElementById('members-tbody').innerHTML = html;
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