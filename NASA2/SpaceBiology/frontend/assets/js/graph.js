// graph.js — Very simple knowledge graph visualization using Chart.js bubble as fallback

let graphChart = null;

function buildRelatedGraph(publications) {
  const canvas = document.getElementById('graphCanvas');
  if (!canvas) return;
  const nodes = publications.map((p, idx) => ({
    label: p.title.slice(0, 20) + (p.title.length > 20 ? '…' : ''),
    year: p.year,
    x: Math.random() * 10 + idx,
    y: Math.random() * 10 + (publications.length - idx),
    r: 6 + Math.random() * 6,
  }));

  const data = nodes.map(n => ({ x: n.x, y: n.y, r: n.r }));
  const labels = nodes.map(n => n.label);

  if (graphChart) graphChart.destroy();
  graphChart = new Chart(canvas, {
    type: 'bubble',
    data: { datasets: [{ label: 'Related Nodes', data, backgroundColor: 'rgba(13, 110, 253, 0.6)' }] },
    options: {
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => labels[ctx.dataIndex] } } },
      scales: { x: { display: false }, y: { display: false } },
    }
  });
}

window.buildRelatedGraph = buildRelatedGraph;










