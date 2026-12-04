






























































document.addEventListener('DOMContentLoaded', function () {

  const chartDom = document.getElementById('gender-demographics-chart');
  if (!chartDom) {
    console.error('Chart container not found');
    return;
  }


  const myChart = echarts.init(chartDom, null, { renderer: 'svg' });


  const maleStudents = parseInt(chartDom.dataset.maleStudents) || 0;
  const femaleStudents = parseInt(chartDom.dataset.femaleStudents) || 0;
  const totalStudents = maleStudents + femaleStudents;


  const option = {
    title: {
      text: 'Males Vs Females',
      left: 'center',
      top: 20,
      textStyle: {
        fontSize: 20,
        fontWeight: '600',
        color: '#333',
        fontFamily: 'Inter, sans-serif'
      }
    },
    tooltip: {
      trigger: 'item',
      backgroundColor: 'rgba(255, 255, 255, 0.95)',
      borderColor: '#e0e0e0',
      borderWidth: 1,
      padding: [10, 15],
      textStyle: {
        color: '#333',
        fontSize: 14
      },
      formatter: params => {
        return `${params.seriesName}<br/>${params.name}: ${params.value} (${params.percent.toFixed(1)}%)`;
      }
    },
    legend: {
      orient: 'horizontal',
      bottom: 10,
      itemWidth: 14,
      itemHeight: 14,
      textStyle: {
        fontSize: 12,
        color: '#666',
        fontFamily: 'Inter, sans-serif'
      },
      selectedMode: true
    },
    series: [
      {
        name: 'Gender Distribution',
        type: 'pie',
        radius: ['40%', '70%'],
        center: ['50%', '50%'],
        data: [
          {
            value: maleStudents,
            name: 'Male Students',
            itemStyle: {
              color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                { offset: 0, color: '#5470c6' },
                { offset: 1, color: '#3b5ba9' }
              ])
            }
          },
          {
            value: femaleStudents,
            name: 'Female Students',
            itemStyle: {
              color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                { offset: 0, color: '#91cc75' },
                { offset: 1, color: '#73a55e' }
              ])
            }
          }
        ],
        label: {
          show: false
        },
        emphasis: {
          itemStyle: {
            shadowBlur: 20,
            shadowColor: 'rgba(0, 0, 0, 0.3)',
            opacity: 1
          },
          label: {
            show: true,
            fontSize: 14,
            fontWeight: 'bold',
            formatter: '{b}: {d}%'
          }
        },
        animationEasing: 'elasticOut',
        animationDuration: 1000,

        labelLine: {
          show: false
        }
      }
    ],
    graphic: {
      type: 'text',
      left: 'center',
      top: 'center',
      style: {
        text: `Total\n${totalStudents}`,
        textAlign: 'center',
        fill: '#333',
        fontSize: 24,
        fontWeight: 'bold',
        fontFamily: 'Inter, sans-serif'
      }
    }
  };


  myChart.setOption(option);


  myChart.on('click', params => {
    console.log(`Clicked on ${params.name}: ${params.value}`);

  });


  window.addEventListener('resize', () => myChart.resize());


  window.addEventListener('unload', () => myChart.dispose());
});
