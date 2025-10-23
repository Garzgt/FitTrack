document.addEventListener('DOMContentLoaded', function() {
    const links = document.querySelectorAll('.nav-links a');
    const mainContent = document.getElementById('main-content');

    function loadSection(page, pushState = true) {
        fetch('sections/' + page + '.php')
            .then(response => response.text())
            .then(html => {
                mainContent.innerHTML = html;
                // Update active link
                links.forEach(link => link.classList.remove('active'));
                document.querySelector(`[data-page="${page}"]`).classList.add('active');
                // Update browser history
                if (pushState) {
                    history.pushState({page: page}, '', `#${page}`);
                }
            });
    }

    // Handle menu clicks
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.getAttribute('data-page');
            loadSection(page);
        });
    });

    // Handle browser back/forward
    window.addEventListener('popstate', function(e) {
        const page = (e.state && e.state.page) ? e.state.page : 'features';
        loadSection(page, false);
    });

    // Load default or hash section on page load
    const initialPage = window.location.hash ? window.location.hash.substring(1) : 'features';
    loadSection(initialPage, false);
});