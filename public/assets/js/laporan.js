/* ==========================================================
   SANTRISEHAT — Modul Laporan & Analitik Kesehatan
   Chart.js Initialization & Interactive Reporting JS
   ========================================================== */

var chartPenyakitInstance   = null;
var chartAsramaInstance     = null;
var chartTrenInstance       = null;
var chartDistribusiInstance = null;

function loadChartAnalytics() {
    var bulan  = $('#filterBulanChart').val() || '';
    var tahun  = $('#filterTahunChart').val() || '';
    var asrama = $('#filterAsramaChart').val() || '';

    // Update link download PDF grafik secara dinamis
    if ($('#btnDownloadPdfGrafik').length) {
        $('#btnDownloadPdfGrafik').attr('href', 'cetak_grafik.php?bulan=' + encodeURIComponent(bulan) + '&tahun=' + encodeURIComponent(tahun) + '&asrama=' + encodeURIComponent(asrama));
    }

    $.ajax({
        url: 'data_chart.php',
        type: 'GET',
        data: { bulan: bulan, tahun: tahun, asrama: asrama },
        dataType: 'json',
        success: function (res) {
            if (!res) return;

            // Palet Warna Elegan Modern
            var paletteColors = [
                '#10b981', '#06b6d4', '#3b82f6', '#6366f1', '#8b5cf6',
                '#ec4899', '#f43f5e', '#f97316', '#eab308', '#14b8a6'
            ];

            // 1. Top 10 Penyakit / Diagnosa (Horizontal Bar Chart Modern & Sleek)
            if ($('#chartPenyakit').length) {
                var ctx1 = document.getElementById('chartPenyakit').getContext('2d');
                if (chartPenyakitInstance) chartPenyakitInstance.destroy();
                
                var labelsPenyakit = (res.top_penyakit.labels && res.top_penyakit.labels.length) ? res.top_penyakit.labels : ['Tidak Ada Data'];
                var valuesPenyakit = (res.top_penyakit.values && res.top_penyakit.values.length) ? res.top_penyakit.values : [0];

                chartPenyakitInstance = new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: labelsPenyakit,
                        datasets: [{
                            label: 'Jumlah Kasus',
                            data: valuesPenyakit,
                            backgroundColor: paletteColors.slice(0, labelsPenyakit.length),
                            borderRadius: 8,
                            barThickness: 20,
                            maxBarThickness: 26
                        }]
                    },
                    options: {
                        indexAxis: 'y', // Horizontal bar chart agar teks diagnosa terbaca rapi
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#1e293b',
                                titleFont: { size: 13, weight: '700' },
                                bodyFont: { size: 12.5 },
                                padding: 10,
                                cornerRadius: 8,
                                callbacks: {
                                    label: function (ctx) {
                                        return ' ' + ctx.parsed.x + ' Kasus Terdata';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: { color: '#f1f5f9', drawBorder: false },
                                ticks: { stepSize: 1, precision: 0, font: { size: 11, weight: '600' }, color: '#64748b' }
                            },
                            y: {
                                grid: { display: false, drawBorder: false },
                                ticks: { 
                                    font: { size: 12, weight: '600' }, 
                                    color: '#1e293b',
                                    callback: function(val, index) {
                                        var text = this.getLabelForValue(val);
                                        return (text.length > 25) ? text.substr(0, 25) + '...' : text;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 2. Top 10 Asrama (Donut Chart dengan Legend Bullet)
            if ($('#chartAsrama').length) {
                var ctx2 = document.getElementById('chartAsrama').getContext('2d');
                if (chartAsramaInstance) chartAsramaInstance.destroy();
                
                var labelsAsrama = (res.top_asrama.labels && res.top_asrama.labels.length) ? res.top_asrama.labels : ['Tidak Ada Data'];
                var valuesAsrama = (res.top_asrama.values && res.top_asrama.values.length) ? res.top_asrama.values : [0];

                chartAsramaInstance = new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: labelsAsrama,
                        datasets: [{
                            data: valuesAsrama,
                            backgroundColor: paletteColors.slice(0, labelsAsrama.length),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    pointStyle: 'circle', // Keterangan warna menjadi BULLET
                                    boxWidth: 8,
                                    boxHeight: 8,
                                    padding: 14,
                                    font: { size: 11.5, weight: '600' }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        return ' ' + ctx.label + ': ' + ctx.raw + ' Pasien';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 3. Tren Kunjungan Pasien 12 Bulan (Line Chart dengan Keterangan Jumlah Pasien)
            if ($('#chartTren').length) {
                var ctx3 = document.getElementById('chartTren').getContext('2d');
                if (chartTrenInstance) chartTrenInstance.destroy();

                var totalTahunan = res.tren_12_bulan.total_tahunan || 0;
                $('#badgeTotalTren').text('Total: ' + totalTahunan + ' Pasien');

                chartTrenInstance = new Chart(ctx3, {
                    type: 'line',
                    data: {
                        labels: res.tren_12_bulan.labels,
                        datasets: [{
                            label: 'Kunjungan Pasien',
                            data: res.tren_12_bulan.values,
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.12)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#198754',
                            pointBorderWidth: 2.5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        return ' ' + ctx.parsed.y + ' Pasien';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f1f5f9' },
                                ticks: {
                                    stepSize: 1,
                                    precision: 0,
                                    callback: function (val) {
                                        return val + ' Pasien';
                                    }
                                }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            // 4. Total Santri Pulang / Rawat Inap / Rawat Jalan / Rujuk (Doughnut Chart dengan Legend Bullet)
            if ($('#chartDistribusi').length) {
                var ctx4 = document.getElementById('chartDistribusi').getContext('2d');
                if (chartDistribusiInstance) chartDistribusiInstance.destroy();
                chartDistribusiInstance = new Chart(ctx4, {
                    type: 'doughnut',
                    data: {
                        labels: res.distribusi_pelayanan.labels,
                        datasets: [{
                            data: res.distribusi_pelayanan.values,
                            backgroundColor: ['#198754', '#f59e0b', '#0d6efd', '#dc3545'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    pointStyle: 'circle', // Keterangan warna menjadi BULLET
                                    boxWidth: 8,
                                    boxHeight: 8,
                                    padding: 14,
                                    font: { size: 11.5, weight: '600' }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) {
                                        return ' ' + ctx.label + ': ' + ctx.raw + ' Pasien';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }
    });
}

$(function () {
    // DataTables for Table Laporan Kunjungan
    if ($('#tableLaporanKunjungan').length) {
        $('#tableLaporanKunjungan').DataTable({
            responsive: true,
            autoWidth: false,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Semua']],
            order: [[0, 'asc']],
            language: {
                search: 'Filter Tabel:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: '<div class="text-center py-3 text-muted">Data pelayanan tidak ditemukan</div>',
                paginate: { first: '«', last: '»', next: '›', previous: '‹' }
            }
        });
    }

    // Load Charts when Grafik Tab is clicked or filters change
    $(document).on('shown.bs.tab', '#tab-grafik-tab', function () {
        loadChartAnalytics();
    });

    $('#formFilterChart').on('submit', function (e) {
        e.preventDefault();
        loadChartAnalytics();
    });
});
