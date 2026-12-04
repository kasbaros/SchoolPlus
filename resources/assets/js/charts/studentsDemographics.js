document.addEventListener('DOMContentLoaded', function () {
  fetch('/api/student-stats/gender-level-ratio')
    .then(response => response.json())
    .then(data => {

      const levelMapping = {
        1: 'Baby',
        2: 'Middle',
        3: 'Top',
        4: 'P1',
        5: 'P2',
        6: 'P3',
        7: 'P4',
        8: 'P5',
        9: 'P6',
        10: 'P7',
        11: 'S1',
        12: 'S2',
        13: 'S3',
        14: 'S4',
        15: 'S5',
        16: 'S6',
        17: 'First Year',
        18: 'Second Year',
        19: 'Third Year',
        20: 'Fourth Year'
      };


      const reverseLevelMapping = Object.fromEntries(
        Object.entries(levelMapping).map(([key, value]) => [value, parseInt(key)])
      );

      const genderCountsPerLevel = {};


      data.forEach(item => {
        const readableLevel = levelMapping[item.level];
        if (!genderCountsPerLevel[readableLevel]) {
          genderCountsPerLevel[readableLevel] = { Male: 0, Female: 0 };
        }
        genderCountsPerLevel[readableLevel][item.gender] += item.total;
      });


      const sortedLevels = Object.keys(genderCountsPerLevel).sort(
        (a, b) => reverseLevelMapping[a] - reverseLevelMapping[b]
      );

      const seriesData = [
        {
          name: 'Male',
          type: 'bar',
          data: sortedLevels.map(level => genderCountsPerLevel[level].Male || 0),
          itemStyle: {
            color: '#3498db',
            borderRadius: [5, 5, 0, 0]
          },
          tooltip: {
            valueFormatter: function (value) {
              return value + ' male students';
            }
          }
        },
        {
          name: 'Female',
          type: 'bar',
          data: sortedLevels.map(level => genderCountsPerLevel[level].Female || 0),
          itemStyle: {
            color: '#e74c3c',
            borderRadius: [5, 5, 0, 0]
          },
          tooltip: {
            valueFormatter: function (value) {
              return value + ' female students';
            }
          }
        }
      ];

      var chartDom = document.getElementById('myChart');
      var myChart = echarts.init(chartDom);
      var option = {
        title: {


          textStyle: {
            fontSize: 16,
            fontWeight: 'bold'
          }
        },
        tooltip: {
          trigger: 'axis',
          axisPointer: {
            type: 'shadow'
          }
        },
        toolbox: {
          feature: {
            dataView: { show: true, readOnly: false },
            magicType: { show: true, type: ['line', 'bar'] },
            restore: { show: true },
            saveAsImage: { show: true }
          }
        },
        legend: {
          data: ['Male', 'Female'],
          top: 10
        },
        grid: {
          left: '5%',
          right: '4%',
          bottom: '3%',
          containLabel: true
        },
        xAxis: [
          {
            type: 'category',
            data: sortedLevels,
            axisLabel: {
              rotate: 45,
              interval: 0
            },
            axisPointer: {
              type: 'shadow'
            }
          }
        ],
        yAxis: [
          {
            type: 'value',
            name: 'No. of Students',
            min: 0,
            axisLabel: {
              formatter: '{value}'
            }
          }
        ],
        series: seriesData,
        animationType: 'scale',
        animationEasing: 'elasticOut'
      };

      myChart.setOption(option);
    });
});
