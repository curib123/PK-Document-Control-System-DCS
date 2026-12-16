/* The server-rendered counts are available independently of the charts. */
(function () {
  "use strict";

  function applyTheme(type, data) {
    var palette = getComputedStyle(document.documentElement);
    var color = function (name) {
      return palette.getPropertyValue(name).trim();
    };
    var pie = type === "doughnut";
    var dataset = data.datasets[0];
    var documentColors = {
      Hardcopy: ["--ui-blue-700", "--ui-blue-900"],
      Softcopy: ["--ui-brand-600", "--ui-brand-800"],
      External: ["--ui-purple-700", "--ui-purple-700"],
      Scanned: ["--ui-green-700", "--ui-green-900"]
    };
    var statusColors = {
      Draft: "--ui-ink-400", "In Progress": "--ui-blue-700", Pending: "--ui-amber-700",
      Approved: "--ui-green-700", Completed: "--ui-green-700", Returned: "--ui-amber-700",
      Rejected: "--ui-brand-600", Cancelled: "--ui-ink-500"
    };
    dataset.backgroundColor = data.labels.map(function (label) {
      return color(pie ? documentColors[label][0] : statusColors[label] || "--ui-blue-700");
    });
    dataset.hoverBackgroundColor = pie ? data.labels.map(function (label) {
      return color(documentColors[label][1]);
    }) : dataset.backgroundColor;
    dataset.borderColor = color("--surface");
  }

  document.addEventListener("DOMContentLoaded", function () {
    if (!window.Chart) return;

    var charts = [];
    var reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    var animation = { duration: 320 };
    var chartTypeNodes = document.querySelectorAll(".dashboard-page canvas[data-chart-type]");
    chartTypeNodes.forEach(function (canvas) {
      var box = canvas.closest(".dashboard-chart-box");
      if (!box) return;

      try {
        var type = canvas.dataset.chartType;
        var labels = JSON.parse(canvas.dataset.chartLabels);
        var values = JSON.parse(canvas.dataset.chartCounts).map(Number);
        var total = values.reduce(function (sum, value) {
          return sum + value;
        }, 0);
        var pie = type === "doughnut";
        var fonts = { family: "'Poppins', sans-serif", size: 11 };
        var dataset = {
          label: pie ? "Records" : "Requests",
          data: values,
          borderWidth: pie ? 3 : 0,
          borderRadius: pie ? 4 : 6,
          borderSkipped: false,
          maxBarThickness: 9,
          categoryPercentage: 0.66,
          barPercentage: 0.76,
        };
        var data = { labels: labels, datasets: [dataset] };
        var options = {
          responsive: true,
          maintainAspectRatio: false,
          indexAxis: pie ? "x" : "y",
          animation: reducedMotion.matches ? false : animation,
          ...(pie
            ? { cutout: "73%", layout: { padding: 5 } }
            : {
                scales: {
                  x: { display: false, min: 0, max: total },
                  y: { display: false, offset: true },
                },
              }),
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: "#1c2c43",
              titleColor: "#ffffff",
              bodyColor: "#f3f6fb",
              padding: 12,
              cornerRadius: 10,
              displayColors: pie,
              titleFont: { family: fonts.family, size: 11, weight: "700" },
              bodyFont: { family: fonts.family, size: 11 },
              callbacks: {
                label: function (item) {
                  var count = values[item.dataIndex];
                  var share = total ? ((100 * count) / total).toFixed(1) : "0";
                  return count.toLocaleString("en-PH") + " (" + share + "%)";
                },
              },
            },
          },
        };
        applyTheme(type, data);
        box.hidden = false;
        var chart = new window.Chart(canvas, { type: type, data: data, options: options });
        if (chart.ctx) {
          charts.push(chart);
        } else {
          box.hidden = true;
          chart.destroy();
        }
      } catch (error) {
        box.hidden = true;
        var failedChart = window.Chart.getChart(canvas);
        if (failedChart) failedChart.destroy();
      }
    });

    if (!charts.length) return;
    window.addEventListener("pk-theme-change", function () {
      charts.forEach(function (chart) {
        applyTheme(chart.config.type, chart.data);
        chart.update("none");
      });
    });
    reducedMotion.addEventListener("change", function () {
      charts.forEach(function (chart) {
        chart.stop();
        chart.options.animation = reducedMotion.matches ? false : animation;
        chart.update("none");
      });
    });
  });
})();
