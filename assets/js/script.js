document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('tableSearch');
    if (search) {
        search.addEventListener('input', () => {
            const q = search.value.toLowerCase();
            document.querySelectorAll('.searchable-table tbody tr').forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    const product = document.getElementById('productSelect');
    const quantity = document.getElementById('quantityInput');
    const total = document.getElementById('totalPreview');
    const updateTotal = () => {
        if (!product || !quantity || !total) return;
        const option = product.options[product.selectedIndex];
        const price = Number(option?.dataset.price || 0);
        const stock = Number(option?.dataset.stock || 0);
        quantity.max = stock || '';
        if (Number(quantity.value) > stock && stock > 0) quantity.value = stock;
        total.textContent = new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', maximumFractionDigits: 0
        }).format(price * Number(quantity.value || 0));
    };
    product?.addEventListener('change', updateTotal);
    quantity?.addEventListener('input', updateTotal);
    updateTotal();

    const canvas = document.getElementById('salesChart');
    if (canvas && window.Chart) {
        new Chart(canvas, {
            type: 'line',
            data: {
                labels: window.salesLabels?.length ? window.salesLabels : ['Belum ada data'],
                datasets: [{
                    label: 'Penjualan',
                    data: window.salesValues?.length ? window.salesValues : [0],
                    borderColor: '#6658e8',
                    backgroundColor: 'rgba(102,88,232,.12)',
                    fill: true,
                    tension: .4,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#6658e8'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f0f1f6' }, ticks: { callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});
