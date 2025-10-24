window.initMembersEvents = function() {
    const searchInput = document.getElementById('member-search');
    const statusSelect = document.getElementById('member-status');
    let debounceTimer = null;

    function reloadMembers() {
        // Save cursor position and value
        const searchValue = searchInput.value;
        const cursorPos = searchInput.selectionStart;

        const status = encodeURIComponent(statusSelect.value);
        let url = 'section/members.php?';
        if (searchValue.trim()) url += 'search=' + encodeURIComponent(searchValue.trim()) + '&';
        if (status) url += 'status=' + status;

        fetch(url)
            .then(res => res.text())
            .then(html => {
                document.getElementById('admin-main-content').innerHTML = html;
                // Remove animation on AJAX reload
                const container = document.querySelector('.members-container');
                if (container) container.style.animation = 'none';
                // Re-initialize after reload
                if (typeof window.initMembersEvents === 'function') {
                    window.initMembersEvents();
                }
                // Restore focus and cursor position
                const newSearchInput = document.getElementById('member-search');
                if (newSearchInput) {
                    newSearchInput.focus();
                    newSearchInput.setSelectionRange(cursorPos, cursorPos);
                }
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
};

// If loaded directly (not via AJAX), run on DOMContentLoaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', window.initMembersEvents);
} else {
    window.initMembersEvents();
}