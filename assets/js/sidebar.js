(function () {
    var COLLAPSE_KEY = 'sikad-sidebar-collapsed';
    var GROUPS_KEY = 'sikad-sidebar-groups';

    document.addEventListener('DOMContentLoaded', function () {
        var sidebar = document.querySelector('.sidebar');
        var toggleBtn = document.getElementById('sidebarToggle');

        if (sidebar && toggleBtn) {
            if (localStorage.getItem(COLLAPSE_KEY) === '1') {
                sidebar.classList.add('collapsed');
            }
            toggleBtn.addEventListener('click', function () {
                sidebar.classList.toggle('collapsed');
                localStorage.setItem(COLLAPSE_KEY, sidebar.classList.contains('collapsed') ? '1' : '0');
            });
        }

        var collapsedGroups = {};
        try {
            collapsedGroups = JSON.parse(localStorage.getItem(GROUPS_KEY) || '{}');
        } catch (e) {
            collapsedGroups = {};
        }

        document.querySelectorAll('.nav-section').forEach(function (section) {
            var group = section.dataset.group;
            var label = section.querySelector('.nav-label');
            if (!label) {
                return;
            }
            if (collapsedGroups[group]) {
                section.classList.add('collapsed');
                label.setAttribute('aria-expanded', 'false');
            }
            label.addEventListener('click', function () {
                var isCollapsed = section.classList.toggle('collapsed');
                label.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                collapsedGroups[group] = isCollapsed;
                localStorage.setItem(GROUPS_KEY, JSON.stringify(collapsedGroups));
            });
        });
    });
})();
