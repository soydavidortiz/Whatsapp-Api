document.addEventListener('DOMContentLoaded', function () {
    const data = window.dashboardData || {
        dailyLabels: [],
        dailyValues: [],
        typeLabels: [],
        typeValues: [],
        statusLabels: [],
        statusValues: []
    };

    const gridColor = 'rgba(148, 163, 184, 0.15)';
    const textColor = '#475569';

    function createLineChart() {
        const el = document.getElementById('dailyMessagesChart');
        if (!el) return;

        new Chart(el, {
            type: 'line',
            data: {
                labels: data.dailyLabels || [],
                datasets: [{
                    label: 'Mensajes',
                    data: data.dailyValues || [],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.15)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#10b981',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12
                    }
                },
                scales: {
                    x: {
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    }
                }
            }
        });
    }

    function createDoughnutChart() {
        const el = document.getElementById('typeChart');
        if (!el) return;

        const labels = (data.typeLabels && data.typeLabels.length) ? data.typeLabels : ['Sin datos'];
        const values = (data.typeValues && data.typeValues.length) ? data.typeValues : [1];

        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        '#10b981',
                        '#3b82f6',
                        '#f59e0b',
                        '#8b5cf6',
                        '#ef4444',
                        '#14b8a6',
                        '#f97316',
                        '#6366f1',
                        '#84cc16',
                        '#ec4899'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: textColor,
                            boxWidth: 12,
                            padding: 16
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12
                    }
                }
            }
        });
    }

    function createBarChart() {
        const el = document.getElementById('statusChart');
        if (!el) return;

        const labels = (data.statusLabels && data.statusLabels.length) ? data.statusLabels : ['Sin datos'];
        const values = (data.statusValues && data.statusValues.length) ? data.statusValues : [0];

        new Chart(el, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Total',
                    data: values,
                    backgroundColor: [
                        '#22c55e',
                        '#eab308',
                        '#ef4444',
                        '#3b82f6',
                        '#8b5cf6',
                        '#14b8a6',
                        '#f97316'
                    ],
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        padding: 12
                    }
                },
                scales: {
                    x: {
                        ticks: { color: textColor },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    }
                }
            }
        });
    }

    function setupTable(tableId, searchId, infoId, paginationId, rowsPerPage = 10) {
        const table = document.getElementById(tableId);
        const searchInput = document.getElementById(searchId);
        const info = document.getElementById(infoId);
        const pagination = document.getElementById(paginationId);

        if (!table || !table.tBodies.length || !pagination || !info) return;

        const tbody = table.tBodies[0];
        const allRows = Array.from(tbody.querySelectorAll('tr')).filter(row => {
            const cells = row.querySelectorAll('td');
            return cells.length > 1;
        });

        if (!allRows.length) return;

        let filteredRows = [...allRows];
        let currentPage = 1;

        function normalize(text) {
            return (text || '')
                .toString()
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function renderTable() {
            const totalRows = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const start = (currentPage - 1) * rowsPerPage;
            const end = start + rowsPerPage;

            allRows.forEach(row => row.classList.add('hidden'));
            filteredRows.slice(start, end).forEach(row => row.classList.remove('hidden'));

            const showingStart = totalRows === 0 ? 0 : start + 1;
            const showingEnd = Math.min(end, totalRows);

            info.textContent = `Mostrando ${showingStart} a ${showingEnd} de ${totalRows} registros`;

            renderPagination(totalPages);
        }

        function createButton(label, onClick, isActive = false, isDisabled = false) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label;
            button.className = [
                'min-w-10',
                'rounded-lg',
                'border',
                'px-3',
                'py-2',
                'text-sm',
                'transition',
                isActive
                    ? 'border-emerald-600 bg-emerald-600 text-white'
                    : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                isDisabled
                    ? 'cursor-not-allowed opacity-50'
                    : ''
            ].join(' ');

            if (!isDisabled) {
                button.addEventListener('click', onClick);
            } else {
                button.disabled = true;
            }

            return button;
        }

        function renderPagination(totalPages) {
            pagination.innerHTML = '';

            const prevBtn = createButton('‹', () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderTable();
                }
            }, false, currentPage === 1);

            pagination.appendChild(prevBtn);

            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);

            if (currentPage <= 3) {
                endPage = Math.min(totalPages, 5);
            }
            if (currentPage > totalPages - 3) {
                startPage = Math.max(1, totalPages - 4);
            }

            for (let i = startPage; i <= endPage; i++) {
                const pageBtn = createButton(String(i), () => {
                    currentPage = i;
                    renderTable();
                }, i === currentPage);

                pagination.appendChild(pageBtn);
            }

            const nextBtn = createButton('›', () => {
                if (currentPage < totalPages) {
                    currentPage++;
                    renderTable();
                }
            }, false, currentPage === totalPages);

            pagination.appendChild(nextBtn);
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const term = normalize(this.value);

                filteredRows = allRows.filter(row => normalize(row.innerText).includes(term));
                currentPage = 1;
                renderTable();
            });
        }

        renderTable();
    }

    createLineChart();
    createDoughnutChart();
    createBarChart();

    setupTable('topContactsTable', 'searchTopContacts', 'topContactsInfo', 'topContactsPagination', 10);
    setupTable('recentMessagesTable', 'searchRecentMessages', 'recentMessagesInfo', 'recentMessagesPagination', 10);
});
