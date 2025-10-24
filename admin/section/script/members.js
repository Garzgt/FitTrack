// Handle search and filter
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('member-search');
    const statusSelect = document.getElementById('member-status');

    function reloadMembers() {
        const search = encodeURIComponent(searchInput.value.trim());
        const status = encodeURIComponent(statusSelect.value);
        let url = 'section/members.php?';
        if (search) url += 'search=' + search + '&';
        if (status) url += 'status=' + status;
        fetch(url)
            .then(res => res.text())
            .then(html => {
                document.getElementById('admin-main-content').innerHTML = html;
            });
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') reloadMembers();
        });
    }
    if (statusSelect) {
        statusSelect.addEventListener('change', reloadMembers);
    }
});