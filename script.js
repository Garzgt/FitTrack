document.addEventListener('DOMContentLoaded', function() {
    const links = document.querySelectorAll('.nav-links .nav-link');
    const mainContent = document.getElementById('main-content');

    function loadSection(page, pushState = true) {
        mainContent.classList.add('fade');
        mainContent.innerHTML = '<div class="loading">Loading...</div>';
        fetch('section/' + page + '.php')
            .then(response => {
                if (!response.ok) throw new Error('Section not found');
                return response.text();
            })
            .then(html => {
                mainContent.innerHTML = html;
                mainContent.classList.remove('fade');
                mainContent.setAttribute('tabindex', '-1');
                mainContent.focus();
                // Update active link
                links.forEach(link => link.classList.remove('active'));
                const activeLink = document.querySelector(`[data-page="${page}"]`);
                if (activeLink) activeLink.classList.add('active');
                // Update browser history
                if (pushState) {
                    history.pushState({page: page}, '', `#${page}`);
                }
            })
            .catch(error => {
                mainContent.innerHTML = `<div class="section"><h2>Not Found</h2><p>The section "${page}" could not be loaded.</p></div>`;
                mainContent.classList.remove('fade');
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