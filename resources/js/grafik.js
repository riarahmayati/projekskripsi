import Chart from 'chart.js/auto';

/**
 * Menggambar semua grafik di halaman.
 * Setiap grafik adalah <canvas data-grafik="..."> yang berisi data JSON dari GrafikDashboard (PHP).
 */
const angka = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

const WARNA_TEKS = '#57534e';
const WARNA_SUMBU = '#d6d3d1';
const WARNA_GARIS_BANTU = '#f0efec';

function gambar(kanvas) {
    const grafik = JSON.parse(kanvas.dataset.grafik);
    // Batang mendatar: kategori di sumbu y, nilai di sumbu x.
    const sumbuKategori = grafik.mendatar ? 'y' : 'x';
    const sumbuNilai = grafik.mendatar ? 'x' : 'y';

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

    new Chart(kanvas, {
        type: 'bar',
        data: {
            labels: grafik.label,
            datasets: grafik.seri.map((seri) => ({
                label: seri.nama,
                data: seri.data,
                backgroundColor: seri.warna,
                hoverBackgroundColor: seri.warna,
                // ujung batang membulat 4px, pangkalnya rata di garis nol
                borderRadius: 4,
                borderSkipped: 'start',
                maxBarThickness: 32,
                categoryPercentage: 0.7,
                barPercentage: 0.85,
            })),
        },
        options: {
            indexAxis: sumbuKategori,
            responsive: true,
            maintainAspectRatio: false,
            // arahkan kursor ke satu kelompok batang: semua nilainya tampil di satu tooltip
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    display: grafik.seri.length > 1,
                    position: 'top',
                    align: 'start',
                    labels: { color: WARNA_TEKS, boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 2 },
                },
                tooltip: {
                    callbacks: {
                        label: (konteks) => ` ${konteks.dataset.label}: ${angka.format(konteks.parsed[sumbuNilai])} ${grafik.satuan}`,
                    },
                },
            },
            scales: {
                [sumbuKategori]: {
                    grid: { display: false },
                    border: { color: WARNA_SUMBU },
                    ticks: { color: WARNA_TEKS },
                },
                [sumbuNilai]: {
                    beginAtZero: true,
                    grid: { color: WARNA_GARIS_BANTU },
                    border: { display: false },
                    ticks: { color: WARNA_TEKS, callback: (nilai) => angka.format(nilai) },
                    title: { display: true, text: grafik.satuan, color: WARNA_TEKS },
                },
            },
        },
    });
}

document.querySelectorAll('canvas[data-grafik]').forEach(gambar);