document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchInput');
    const filterPills = document.querySelectorAll('.filter-pill');
    const requestRows = document.querySelectorAll('.request-row');
    const visibleCountEl = document.getElementById('visibleCount');
    const noResultsEl = document.getElementById('noResultsMessage');
    const resetBtn = document.getElementById('resetFiltersBtn');

    if (searchInput && requestRows.length > 0) {
        let activeStatus = 'ALL';
        const totalRows = requestRows.length;

        function filterRequests() {
            const query = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            requestRows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const rowSearchText = row.getAttribute('data-search') || '';

                const matchesStatus = (activeStatus === 'ALL' || rowStatus === activeStatus);
                const matchesSearch = (query === '' || rowSearchText.includes(query));

                if (matchesStatus && matchesSearch) {
                    row.classList.remove('hidden');
                    visibleCount++;
                } else {
                    row.classList.add('hidden');
                }
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = `Showing ${visibleCount} of ${totalRows} requests`;
            }

            if (noResultsEl) {
                noResultsEl.classList.toggle('hidden', visibleCount > 0);
            }

            if (resetBtn) {
                const isFiltered = activeStatus !== 'ALL' || query !== '';
                resetBtn.classList.toggle('hidden', !isFiltered);
            }
        }

        searchInput.addEventListener('input', filterRequests);

        filterPills.forEach(pill => {
            pill.addEventListener('click', () => {
                filterPills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                activeStatus = pill.getAttribute('data-status');
                filterRequests();
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                searchInput.value = '';
                activeStatus = 'ALL';
                filterPills.forEach(p => {
                    p.classList.toggle('active', p.getAttribute('data-status') === 'ALL');
                });
                filterRequests();
            });
        }
    }

    const requestForm = document.getElementById('requestForm');
    if (requestForm) {
        requestForm.addEventListener('submit', (e) => {
            if (!requestForm.checkValidity()) {
                e.preventDefault();
                requestForm.reportValidity();
            }
        });
    }
});
