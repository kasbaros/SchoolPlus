// document.addEventListener('DOMContentLoaded', function () {
//   class ModernFeesChart {
//     constructor(options) {
//       this.chartContainer = document.getElementById(options.chartId);
//       this.summaryContainer = document.getElementById(options.summaryContainerId);
//       this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
//       this.chart = null;
//       this.currentData = null;
//       this.theme = this.getStoredTheme();
//       this.config = this.initializeConfig();
//       this.lastUpdated = null;
//       this.isRefreshing = false;
//       this.autoRefreshInterval = options.autoRefreshInterval || null;
//       this.autoRefreshTimer = null;
//       this.selectedClasses = new Set();
//       this.currentView = 'all'; // all, filtered, comparative
//
//       // Class level mappings to match backend
//       this.classLevelMap = {
//         1: 'Baby',
//         2: 'Middle',
//         3: 'Top',
//         4: 'P1',
//         5: 'P2',
//         6: 'P3',
//         7: 'P4',
//         8: 'P5',
//         9: 'P6',
//         10: 'P7',
//         11: 'S1',
//         12: 'S2',
//         13: 'S3',
//         14: 'S4',
//         15: 'S5',
//         16: 'S6',
//         17: 'First Year',
//         18: 'Second Year',
//         19: 'Third Year',
//         20: 'Fourth Year'
//       };
//
//       this.initialize();
//     }
//
//     initializeConfig() {
//       return {
//         animationDuration: 800,
//         animationEasing: 'cubicOut',
//         colors: {
//           expected: '#0d6efd', // Bootstrap primary
//           collected: '#198754', // Bootstrap success
//           outstanding: '#dc3545', // Bootstrap danger
//           neutral: '#6c757d', // Bootstrap secondary
//           light: '#f8f9fa', // Bootstrap light
//           dark: '#212529' // Bootstrap dark
//         },
//         breakpoints: {
//           mobile: 576,
//           tablet: 768,
//           desktop: 992
//         }
//       };
//     }
//
//     getStoredTheme() {
//       const stored = localStorage.getItem('fees-chart-theme');
//       if (stored) return stored;
//
//       // Auto-detect theme from Bootstrap or system preference
//       if (document.documentElement.getAttribute('data-bs-theme') === 'dark') return 'dark';
//       if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) return 'dark';
//       return 'light';
//     }
//
//     initialize() {
//       if (!this.validateEnvironment()) return;
//
//       this.createModernLayout();
//       this.initChart();
//       this.setupEventListeners();
//       this.loadInitialData();
//       this.setupAutoRefresh();
//       this.setupKeyboardShortcuts();
//     }
//
//     validateEnvironment() {
//       if (!this.chartContainer) {
//         this.showToast('Chart container not found', 'danger');
//         return false;
//       }
//       if (!this.csrfToken) {
//         this.showToast('Security token missing', 'danger');
//         return false;
//       }
//       if (!window.echarts) {
//         this.showToast('Chart library not loaded', 'danger');
//         return false;
//       }
//       return true;
//     }
//
//     createModernLayout() {
//       // Create main wrapper with Bootstrap classes
//       const wrapper = document.createElement('div');
//       wrapper.className = 'fees-chart-wrapper';
//       wrapper.innerHTML = `
//         <!-- Header Section -->
//         <div class="row mb-3">
//           <div class="col">
//             <div class="d-flex justify-content-between align-items-center">
//               <div>
//                 <p class="text-muted mb-0">Track and analyze fee collections across all classes</p>
//               </div>
//               <div class="d-flex gap-2">
//                 <button class="btn btn-outline-secondary btn-sm" id="export-btn" title="Export Data">
//                   <i class="bx bx-download"></i>
//                 </button>
//                 <button class="btn btn-outline-primary btn-sm" id="refresh-btn" title="Refresh Data">
//                   <i class="bx bx-refresh"></i>
//                 </button>
//                 <div class="btn-group" role="group">
//                   <input type="checkbox" class="btn-check" id="theme-toggle" autocomplete="off">
//                   <label class="btn btn-outline-secondary btn-sm" for="theme-toggle" title="Toggle Dark Mode">
//                     <i class="bx bx-moon"></i>
//                   </label>
//                 </div>
//               </div>
//             </div>
//           </div>
//         </div>
//
//         <!-- Controls Section -->
//         <div class="row mb-4">
//           <div class="col-md-8">
//             <div class="btn-group" role="group" aria-label="View options">
//               <input type="radio" class="btn-check" name="view-options" id="view-all" value="all" autocomplete="off" checked>
//               <label class="btn btn-outline-primary" for="view-all">All Classes</label>
//
//               <input type="radio" class="btn-check" name="view-options" id="view-outstanding" value="outstanding" autocomplete="off">
//               <label class="btn btn-outline-primary" for="view-outstanding">Outstanding Only</label>
//
//               <input type="radio" class="btn-check" name="view-options" id="view-comparative" value="comparative" autocomplete="off">
//               <label class="btn btn-outline-primary" for="view-comparative">Comparative View</label>
//             </div>
//           </div>
//           <div class="col-md-4">
//             <div class="input-group">
//               <span class="input-group-text"><i class="bx bx-search"></i></span>
//               <input type="text" class="form-control" id="class-search" placeholder="Search classes...">
//             </div>
//           </div>
//         </div>
//
//         <!-- Status Bar -->
//         <div class="row mb-3">
//           <div class="col">
//             <div class="d-flex justify-content-between align-items-center">
//               <div id="status-info" class="d-flex align-items-center text-muted small">
//                 <div class="spinner-border spinner-border-sm me-2 d-none" id="loading-spinner"></div>
//                 <span id="status-text">Loading...</span>
//               </div>
//               <div id="data-freshness" class="text-muted small"></div>
//             </div>
//           </div>
//         </div>
//
//         <!-- Chart Section -->
//         <div class="row mb-5">
//           <div class="col">
//             <div class="card border-0 shadow-sm">
//               <div class="card-body p-4">
//                 <div id="chart-container-inner" style="height: 500px;"></div>
//               </div>
//             </div>
//           </div>
//         </div>
//
//         <!-- Summary Section -->
//         <div class="row">
//           <div class="col">
//             <div id="summary-container-inner"></div>
//           </div>
//         </div>
//
//         <!-- Toast Container -->
//         <div class="toast-container position-fixed top-0 end-0 p-3" id="toast-container"></div>
//       `;
//
//       // Insert wrapper before chart container
//       this.chartContainer.parentNode.insertBefore(wrapper, this.chartContainer);
//
//       // Move chart container inside the new structure
//       const chartInner = wrapper.querySelector('#chart-container-inner');
//       chartInner.appendChild(this.chartContainer);
//
//       // Update references
//       this.summaryContainer = wrapper.querySelector('#summary-container-inner');
//
//       this.setupControlEvents();
//     }
//
//     setupControlEvents() {
//       // Refresh button
//       document.getElementById('refresh-btn')?.addEventListener('click', () => {
//         this.refreshData();
//       });
//
//       // Export button
//       document.getElementById('export-btn')?.addEventListener('click', () => {
//         this.exportData();
//       });
//
//       // Theme toggle
//       const themeToggle = document.getElementById('theme-toggle');
//       if (themeToggle) {
//         themeToggle.checked = this.theme === 'dark';
//         themeToggle.addEventListener('change', () => {
//           this.toggleTheme();
//         });
//       }
//
//       // View options
//       document.querySelectorAll('input[name="view-options"]').forEach(radio => {
//         radio.addEventListener('change', e => {
//           if (e.target.checked) {
//             this.currentView = e.target.value;
//             this.updateChartView();
//           }
//         });
//       });
//
//       // Search functionality
//       const searchInput = document.getElementById('class-search');
//       if (searchInput) {
//         let searchTimeout;
//         searchInput.addEventListener('input', e => {
//           clearTimeout(searchTimeout);
//           searchTimeout = setTimeout(() => {
//             this.filterBySearch(e.target.value);
//           }, 300);
//         });
//       }
//     }
//
//     initChart() {
//       this.chart = echarts.init(this.chartContainer, this.theme, {
//         renderer: 'canvas',
//         useDirtyRect: true,
//         width: 'auto',
//         height: 'auto'
//       });
//
//       this.showLoadingState('Initializing chart...');
//
//       // Setup resize observer for better responsiveness
//       if (window.ResizeObserver) {
//         this.resizeObserver = new ResizeObserver(() => {
//           if (this.chart) {
//             this.chart.resize();
//           }
//         });
//         this.resizeObserver.observe(this.chartContainer);
//       }
//     }
//
//     setupEventListeners() {
//       // Window resize fallback
//       let resizeTimeout;
//       window.addEventListener('resize', () => {
//         clearTimeout(resizeTimeout);
//         resizeTimeout = setTimeout(() => {
//           if (this.chart) this.chart.resize();
//         }, 100);
//       });
//
//       // System theme change detection
//       if (window.matchMedia) {
//         const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
//         mediaQuery.addListener(e => {
//           if (!localStorage.getItem('fees-chart-theme')) {
//             this.theme = e.matches ? 'dark' : 'light';
//             this.applyTheme();
//           }
//         });
//       }
//
//       // Visibility change for auto-refresh
//       document.addEventListener('visibilitychange', () => {
//         if (!document.hidden && this.lastUpdated) {
//           const fiveMinutes = 5 * 60 * 1000;
//           if (Date.now() - this.lastUpdated > fiveMinutes) {
//             this.refreshData();
//           }
//         }
//       });
//     }
//
//     setupKeyboardShortcuts() {
//       document.addEventListener('keydown', e => {
//         // Ctrl/Cmd + R for refresh
//         if ((e.ctrlKey || e.metaKey) && e.key === 'r' && e.target.closest('.fees-chart-wrapper')) {
//           e.preventDefault();
//           this.refreshData();
//         }
//
//         // Ctrl/Cmd + D for dark mode toggle
//         if ((e.ctrlKey || e.metaKey) && e.key === 'd' && e.target.closest('.fees-chart-wrapper')) {
//           e.preventDefault();
//           this.toggleTheme();
//         }
//       });
//     }
//
//     async loadInitialData() {
//       try {
//         // Try to get data from attributes first
//         const attributeData = this.getDataFromAttributes();
//         if (attributeData && this.isValidData(attributeData)) {
//           this.currentData = attributeData;
//           this.lastUpdated = new Date();
//           this.renderChart(attributeData);
//           this.updateStatus('Data loaded from cache');
//         }
//
//         // Always fetch fresh data in background
//         await this.fetchFreshData();
//       } catch (error) {
//         console.error('Error loading initial data:', error);
//         this.showToast('Failed to load chart data', 'danger');
//         this.updateStatus('Error loading data');
//       }
//     }
//
//     async fetchFreshData() {
//       try {
//         this.showLoadingState('Fetching latest data...');
//
//         const response = await fetch(
//           '/partials/school-partials/fees-comparison?' +
//             new URLSearchParams({
//               t: Date.now(),
//               force: 1
//             }),
//           {
//             method: 'GET',
//             headers: {
//               Accept: 'application/json',
//               'Content-Type': 'application/json',
//               'X-CSRF-TOKEN': this.csrfToken,
//               'X-Requested-With': 'XMLHttpRequest',
//               'Cache-Control': 'no-cache'
//             },
//             credentials: 'same-origin'
//           }
//         );
//
//         if (!response.ok) {
//           throw new Error(`HTTP ${response.status}: ${response.statusText}`);
//         }
//
//         const result = await response.json();
//
//         if (result.success && result.data && this.isValidData(result.data)) {
//           const hasChanged = JSON.stringify(result.data) !== JSON.stringify(this.currentData);
//
//           this.currentData = result.data;
//           this.lastUpdated = new Date();
//
//           this.renderChart(result.data);
//           this.updateDataFreshness();
//
//           if (hasChanged) {
//             this.showToast('Data updated successfully', 'success');
//             this.updateStatus(`Loaded ${result.data.classes.length} classes`);
//           } else {
//             this.updateStatus('Data is up to date');
//           }
//         } else {
//           throw new Error('Invalid data format received');
//         }
//       } catch (error) {
//         console.error('Error fetching data:', error);
//         this.showToast('Failed to fetch fresh data', 'warning');
//         this.updateStatus('Using cached data');
//       } finally {
//         this.hideLoadingState();
//       }
//     }
//
//     async refreshData() {
//       if (this.isRefreshing) return;
//
//       this.isRefreshing = true;
//       const refreshBtn = document.getElementById('refresh-btn');
//
//       if (refreshBtn) {
//         const icon = refreshBtn.querySelector('i');
//         icon.className = 'bx bx-loader-alt bx-spin';
//         refreshBtn.disabled = true;
//       }
//
//       try {
//         await this.fetchFreshData();
//       } finally {
//         this.isRefreshing = false;
//         if (refreshBtn) {
//           const icon = refreshBtn.querySelector('i');
//           icon.className = 'bx bx-refresh';
//           refreshBtn.disabled = false;
//         }
//       }
//     }
//
//     renderChart(data) {
//       if (!this.chart || !this.isValidData(data)) {
//         this.showNoDataState();
//         return;
//       }
//
//       const processedData = this.processChartData(data);
//       const option = this.createChartOption(processedData);
//
//       this.chart.hideLoading();
//       this.chart.setOption(option, true);
//
//       this.updateSummary(processedData);
//       this.updateDataFreshness();
//
//       // Setup chart interactions
//       this.setupChartInteractions();
//     }
//
//     processChartData(data) {
//       // Process class names to ensure they show both level and name properly
//       const processedClasses = data.classes.map((className, index) => {
//         // If the className is just a level mapping (like "P1", "S3"), keep it as is
//         // If it's a more complex name, extract the level information
//         if (this.isSimpleClassLevel(className)) {
//           return className;
//         }
//
//         // For more complex class names, try to extract the level
//         const levelMatch = className.match(/(\w+\d*)/);
//         return levelMatch ? levelMatch[1] : className;
//       });
//
//       const processed = {
//         classes: processedClasses,
//         classDetails: data.classes.map((className, index) => ({
//           originalName: className,
//           displayName: processedClasses[index],
//           level: this.extractClassLevel(className),
//           index: index
//         })),
//         expected: [...data.expected],
//         collected: [...data.collected],
//         outstanding: data.balance ? [...data.balance] : data.expected.map((exp, i) => exp - (data.collected[i] || 0))
//       };
//
//       // Apply current view filter
//       if (this.currentView === 'outstanding') {
//         const indices = processed.outstanding.map((val, i) => (val > 0 ? i : -1)).filter(i => i !== -1);
//
//         processed.classes = indices.map(i => processed.classes[i]);
//         processed.classDetails = indices.map(i => processed.classDetails[i]);
//         processed.expected = indices.map(i => processed.expected[i]);
//         processed.collected = indices.map(i => processed.collected[i]);
//         processed.outstanding = indices.map(i => processed.outstanding[i]);
//       } else if (this.currentView === 'comparative') {
//         // For comparative view, show classes sorted by collection rate
//         const classRates = processed.classes.map((className, i) => ({
//           index: i,
//           rate: processed.expected[i] ? ((processed.collected[i] || 0) / processed.expected[i]) * 100 : 0,
//           className: className,
//           classDetail: processed.classDetails[i],
//           expected: processed.expected[i],
//           collected: processed.collected[i],
//           outstanding: processed.outstanding[i]
//         }));
//
//         // Sort by collection rate (ascending) to highlight performance differences
//         classRates.sort((a, b) => a.rate - b.rate);
//
//         processed.classes = classRates.map(item => item.className);
//         processed.classDetails = classRates.map(item => item.classDetail);
//         processed.expected = classRates.map(item => item.expected);
//         processed.collected = classRates.map(item => item.collected);
//         processed.outstanding = classRates.map(item => item.outstanding);
//       }
//       // For 'all' view, no filtering is applied - show all classes as is
//
//       return processed;
//     }
//
//     isSimpleClassLevel(className) {
//       // Check if the className matches our standard level patterns
//       const standardLevels = Object.values(this.classLevelMap);
//       return (
//         standardLevels.includes(className) ||
//         /^[PS]\d+$/.test(className) ||
//         /^(Baby|Middle|Top|First Year|Second Year|Third Year|Fourth Year)$/.test(className)
//       );
//     }
//
//     extractClassLevel(className) {
//       // Try to extract meaningful level information from class name
//       if (this.isSimpleClassLevel(className)) {
//         return className;
//       }
//
//       // Extract patterns like "P1 - Stream A" -> "P1"
//       const levelMatch = className.match(/^([PS]\d+|Baby|Middle|Top|First Year|Second Year|Third Year|Fourth Year)/i);
//       if (levelMatch) {
//         return levelMatch[1];
//       }
//
//       // For other patterns, try to extract the first word/level
//       const firstWord = className.split(/[\s-_]/)[0];
//       return firstWord || className;
//     }
//
//     createChartOption(data) {
//       const isDark = this.theme === 'dark';
//       const textColor = isDark ? '#dee2e6' : '#495057';
//       const backgroundColor = isDark ? '#212529' : '#ffffff';
//
//       return {
//         backgroundColor: backgroundColor,
//         animation: true,
//         animationDuration: this.config.animationDuration,
//         animationEasing: this.config.animationEasing,
//
//         tooltip: {
//           trigger: 'axis',
//           axisPointer: {
//             type: 'shadow',
//             shadowStyle: {
//               color: isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)'
//             }
//           },
//           backgroundColor: isDark ? '#343a40' : '#ffffff',
//           borderColor: isDark ? '#495057' : '#dee2e6',
//           borderWidth: 1,
//           borderRadius: 8,
//           padding: 12,
//           textStyle: {
//             color: textColor,
//             fontSize: 13
//           },
//           formatter: this.createTooltipFormatter(data)
//         },
//
//         legend: {
//           data: ['Expected', 'Collected', 'Outstanding'],
//           top: 'top',
//           textStyle: {
//             color: textColor,
//             fontSize: 12
//           },
//           itemGap: 20,
//           selectedMode: true
//         },
//
//         grid: {
//           left: '3%',
//           right: '4%',
//           bottom: '15%',
//           top: '12%',
//           containLabel: true
//         },
//
//         toolbox: {
//           show: true,
//           feature: {
//             saveAsImage: {
//               title: 'Download Image',
//               type: 'png',
//               pixelRatio: 2,
//               backgroundColor: backgroundColor
//             },
//             dataView: {
//               title: 'View Data',
//               readOnly: false,
//               lang: ['Data View', 'Close', 'Refresh']
//             },
//             magicType: {
//               type: ['line', 'bar'],
//               title: {
//                 line: 'Line Chart',
//                 bar: 'Bar Chart'
//               }
//             },
//             restore: { title: 'Reset' }
//           },
//           iconStyle: {
//             borderColor: textColor
//           },
//           right: 15,
//           top: 15
//         },
//
//         xAxis: {
//           type: 'category',
//           data: data.classes,
//           axisLabel: {
//             interval: 0,
//             rotate: data.classes.length > 8 ? 45 : 0,
//             color: textColor,
//             fontSize: 11,
//             formatter: (value, index) => {
//               // Use class details if available to show better names
//               const classDetail = data.classDetails?.[index];
//               if (classDetail) {
//                 const displayName = classDetail.displayName;
//                 return displayName.length > 15 ? displayName.substring(0, 13) + '...' : displayName;
//               }
//               return value.length > 15 ? value.substring(0, 13) + '...' : value;
//             }
//           },
//           axisLine: {
//             lineStyle: {
//               color: isDark ? '#495057' : '#dee2e6'
//             }
//           },
//           axisTick: {
//             show: false
//           }
//         },
//
//         yAxis: {
//           type: 'value',
//           name: 'Amount (UGX)',
//           nameTextStyle: {
//             color: textColor,
//             fontSize: 12
//           },
//           axisLabel: {
//             formatter: value => this.formatCurrency(value, true),
//             color: textColor,
//             fontSize: 11
//           },
//           axisLine: {
//             show: false
//           },
//           axisTick: {
//             show: false
//           },
//           splitLine: {
//             lineStyle: {
//               color: isDark ? '#495057' : '#e9ecef',
//               type: 'dashed'
//             }
//           }
//         },
//
//         series: [
//           {
//             name: 'Expected',
//             type: 'bar',
//             data: data.expected,
//             itemStyle: {
//               color: this.config.colors.expected,
//               borderRadius: [4, 4, 0, 0]
//             },
//             emphasis: {
//               focus: 'series',
//               itemStyle: {
//                 shadowBlur: 8,
//                 shadowOffsetY: 2,
//                 shadowColor: 'rgba(0, 0, 0, 0.2)'
//               }
//             },
//             animationDelay: idx => idx * 30
//           },
//           {
//             name: 'Collected',
//             type: 'bar',
//             data: data.collected,
//             itemStyle: {
//               color: this.config.colors.collected,
//               borderRadius: [4, 4, 0, 0]
//             },
//             emphasis: {
//               focus: 'series',
//               itemStyle: {
//                 shadowBlur: 8,
//                 shadowOffsetY: 2,
//                 shadowColor: 'rgba(0, 0, 0, 0.2)'
//               }
//             },
//             animationDelay: idx => idx * 30 + 100
//           },
//           {
//             name: 'Outstanding',
//             type: 'bar',
//             data: data.outstanding,
//             itemStyle: {
//               color: this.config.colors.outstanding,
//               borderRadius: [4, 4, 0, 0]
//             },
//             emphasis: {
//               focus: 'series',
//               itemStyle: {
//                 shadowBlur: 8,
//                 shadowOffsetY: 2,
//                 shadowColor: 'rgba(0, 0, 0, 0.2)'
//               }
//             },
//             animationDelay: idx => idx * 30 + 200
//           }
//         ],
//
//         // Responsive configuration
//         media: [
//           {
//             query: { maxWidth: this.config.breakpoints.mobile },
//             option: {
//               grid: { bottom: '25%', left: '5%', right: '5%' },
//               xAxis: { axisLabel: { rotate: 60, fontSize: 10 } },
//               yAxis: { axisLabel: { fontSize: 10 } },
//               legend: { orient: 'horizontal', bottom: 'bottom' }
//             }
//           }
//         ]
//       };
//     }
//
//     createTooltipFormatter(data) {
//       return params => {
//         const dataIndex = params[0].dataIndex;
//         const classDetail = data.classDetails?.[dataIndex];
//         const className = classDetail ? classDetail.originalName : params[0].name;
//         const displayName = classDetail ? classDetail.displayName : params[0].name;
//
//         let content = `<div class="fw-bold mb-2">${className}</div>`;
//
//         // Add class level information if different from display name
//         if (classDetail && classDetail.level !== className) {
//           content += `<div class="text-muted small mb-2">Level: ${classDetail.level}</div>`;
//         }
//
//         params.forEach(param => {
//           const value = param.value || 0;
//           content += `
//             <div class="d-flex justify-content-between align-items-center mb-1">
//               <div class="d-flex align-items-center">
//                 <span class="d-inline-block rounded me-2" style="width: 12px; height: 12px; background-color: ${
//                   param.color
//                 };"></span>
//                 <span>${param.seriesName}</span>
//               </div>
//               <span class="fw-bold">${this.formatCurrency(value)}</span>
//             </div>
//           `;
//         });
//
//         // Add collection rate
//         const expected = params.find(p => p.seriesName === 'Expected')?.value || 0;
//         const collected = params.find(p => p.seriesName === 'Collected')?.value || 0;
//         const rate = expected ? ((collected / expected) * 100).toFixed(1) : 0;
//
//         content += `
//           <div class="border-top mt-2 pt-2">
//             <div class="d-flex justify-content-between">
//               <span>Collection Rate</span>
//               <span class="fw-bold text-${this.getProgressVariant(rate)}">${rate}%</span>
//             </div>
//           </div>
//         `;
//
//         return content;
//       };
//     }
//
//     setupChartInteractions() {
//       if (!this.chart) return;
//
//       // Click to filter/highlight
//       this.chart.on('click', params => {
//         if (params.componentType === 'series') {
//           this.toggleClassSelection(params.dataIndex, params.name);
//         }
//       });
//
//       // Hover effects
//       this.chart.on('mouseover', params => {
//         if (params.componentType === 'series') {
//           this.highlightRelatedData(params.dataIndex);
//         }
//       });
//
//       this.chart.on('mouseout', () => {
//         this.clearHighlights();
//       });
//     }
//
//     updateSummary(data) {
//       if (!this.summaryContainer || !data) return;
//
//       const totals = this.calculateTotals(data);
//       const insights = this.generateInsights(data, totals);
//
//       this.summaryContainer.innerHTML = `
//         <!-- Large Summary Cards -->
//         <div class="row mb-3">
//           ${this.createLargeSummaryCard(
//             'Expected Fees',
//             totals.expected,
//             'primary',
//             'bx-money',
//             'Total fees expected for all classes this term'
//           )}
//           ${this.createLargeSummaryCard(
//             'Collected Fees',
//             totals.collected,
//             'success',
//             'bx-check-circle',
//             'Amount successfully collected from students'
//           )}
//           ${this.createLargeSummaryCard(
//             'Outstanding Fees',
//             totals.outstanding,
//             'danger',
//             'bx-time',
//             'Remaining amount to be collected'
//           )}
//           ${this.createLargeSummaryCard(
//             'Collection Rate',
//             totals.collectionRate + '%',
//             this.getProgressVariant(totals.collectionRate),
//             'bx-trending-up',
//             'Overall collection performance rate'
//           )}
//         </div>
//
//         <!-- Performance Insights -->
//         <div class="row g-4 mt-2">
//           <div class="col-lg-6">
//             <div class="card border-0 shadow-sm h-100">
//               <div class="card-header bg-transparent border-0 pb-2">
//                 <h5 class="card-title mb-0 d-flex align-items-center">
//                   <i class="bx bx-trending-up text-primary me-2 fs-4"></i>
//                   Performance Insights
//                 </h5>
//               </div>
//               <div class="card-body pt-3">
//                 ${insights
//                   .map(
//                     insight => `
//                   <div class="d-flex align-items-start mb-4">
//                     <div class="flex-shrink-0 me-3">
//                       <div class="rounded-circle d-flex align-items-center justify-content-center bg-${insight.variant} bg-opacity-10" style="width: 50px; height: 50px;">
//                         <i class="bx ${insight.icon} text-${insight.variant} fs-4"></i>
//                       </div>
//                     </div>
//                     <div class="flex-grow-1">
//                       <h6 class="fw-semibold mb-1">${insight.title}</h6>
//                       <p class="text-muted mb-0">${insight.description}</p>
//                     </div>
//                   </div>
//                 `
//                   )
//                   .join('')}
//               </div>
//             </div>
//           </div>
//
//           <div class="col-lg-6">
//             <div class="card border-0 shadow-sm h-100">
//               <div class="card-header bg-transparent border-0 pb-2">
//                 <h5 class="card-title mb-0 d-flex align-items-center">
//                   <i class="bx bx-trophy text-warning me-2 fs-4"></i>
//                   Top Performing Classes
//                 </h5>
//               </div>
//               <div class="card-body pt-3" style="max-height: 300px; overflow: auto;">
//                 ${this.createClassRankings(data)}
//               </div>
//             </div>
//           </div>
//         </div>
//       `;
//     }
//
//     createLargeSummaryCard(title, value, variant, icon, description) {
//       return `
//         <div class="col-md-6 col-xl-3">
//           <div class="card border-0 shadow-sm h-100 hover-shadow-lg transition-all">
//             <div class="card-body p-4">
//               <div class="d-flex align-items-start justify-content-between mb-3">
//                 <div class="flex-shrink-0">
//                   <div class="rounded-lg d-flex align-items-center justify-content-center bg-${variant} bg-opacity-10" style="width: 64px; height: 64px;">
//                     <i class="bx ${icon} text-${variant}" style="font-size: 1.75rem;"></i>
//                   </div>
//                 </div>
//               </div>
//
//               <div class="mb-3">
//                 <h6 class="text-muted text-uppercase fw-semibold mb-2 small">${title}</h6>
//                 <h2 class="mb-0 fw-bold text-${variant}" style="font-size: 1.25rem; line-height: 1.2;">${typeof value === 'string' && value.includes('UGX') ? value : typeof value === 'string' && value.includes('%') ? value : this.formatCurrency(value)}</h2>
//               </div>
//
//               <p class="text-muted mb-0 small">${description}</p>
//
//               <!-- Progress indicator for collection rate -->
//               ${
//                 title.includes('Rate')
//                   ? `
//                 <div class="mt-3">
//                   <div class="progress" style="height: 8px;">
//                     <div class="progress-bar bg-${variant}" style="width: ${parseFloat(value)}%;"></div>
//                   </div>
//                 </div>
//               `
//                   : ''
//               }
//             </div>
//           </div>
//         </div>
//       `;
//     }
//
//     calculateTotals(data) {
//       const expected = data.expected.reduce((sum, val) => sum + (val || 0), 0);
//       const collected = data.collected.reduce((sum, val) => sum + (val || 0), 0);
//       const outstanding = data.outstanding.reduce((sum, val) => sum + (val || 0), 0);
//       const collectionRate = expected ? ((collected / expected) * 100).toFixed(1) : 0;
//
//       return { expected, collected, outstanding, collectionRate };
//     }
//
//     generateInsights(data, totals) {
//       const insights = [];
//
//       // Collection rate insight
//       if (totals.collectionRate >= 90) {
//         insights.push({
//           title: 'Excellent Collection Performance',
//           description: `${totals.collectionRate}% collection rate exceeds the target benchmark. Keep up the excellent work!`,
//           variant: 'success',
//           icon: 'bx-trophy'
//         });
//       } else if (totals.collectionRate < 70) {
//         insights.push({
//           title: 'Collection Rate Below Target',
//           description: `${totals.collectionRate}% collection rate needs improvement. Consider targeted follow-ups.`,
//           variant: 'warning',
//           icon: 'bx-error'
//         });
//       } else {
//         insights.push({
//           title: 'Good Collection Progress',
//           description: `${totals.collectionRate}% collection rate is within acceptable range but can be improved.`,
//           variant: 'info',
//           icon: 'bx-info-circle'
//         });
//       }
//
//       // Outstanding amount insight
//       const outstandingPercent = totals.expected ? ((totals.outstanding / totals.expected) * 100).toFixed(1) : 0;
//       if (outstandingPercent > 40) {
//         insights.push({
//           title: 'High Outstanding Amount Alert',
//           description: `${outstandingPercent}% of expected fees remain outstanding. Immediate action recommended.`,
//           variant: 'danger',
//           icon: 'bx-error-circle'
//         });
//       } else if (outstandingPercent > 25) {
//         insights.push({
//           title: 'Moderate Outstanding Balance',
//           description: `${outstandingPercent}% of expected fees are still outstanding. Monitor closely.`,
//           variant: 'warning',
//           icon: 'bx-time-five'
//         });
//       }
//
//       // Class performance insight
//       const classRates = data.classes.map((className, i) => ({
//         name: data.classDetails?.[i]?.originalName || className,
//         displayName: data.classDetails?.[i]?.displayName || className,
//         level: data.classDetails?.[i]?.level || className,
//         rate: data.expected[i] ? ((data.collected[i] || 0) / data.expected[i]) * 100 : 0
//       }));
//
//       const topClass = classRates.reduce((max, curr) => (curr.rate > max.rate ? curr : max), { rate: 0 });
//       if (topClass.rate > 0) {
//         insights.push({
//           title: 'Top Performing Class',
//           description: `${topClass.displayName} leads with ${topClass.rate.toFixed(
//             1
//           )}% collection rate. Great example for others!`,
//           variant: 'primary',
//           icon: 'bx-medal'
//         });
//       }
//
//       // Low performing class insight
//       const lowClass = classRates.reduce((min, curr) => (curr.rate > 0 && curr.rate < min.rate ? curr : min), {
//         rate: 100
//       });
//       if (lowClass.rate < 50 && lowClass.rate > 0) {
//         insights.push({
//           title: 'Class Needs Support',
//           description: `${lowClass.displayName} has ${lowClass.rate.toFixed(
//             1
//           )}% collection rate and may need additional support.`,
//           variant: 'warning',
//           icon: 'bx-support'
//         });
//       }
//
//       return insights.slice(0, 4); // Limit to 4 insights
//     }
//
//     createClassRankings(data) {
//       const rankings = data.classes
//         .map((className, i) => ({
//           name: data.classDetails?.[i]?.originalName || className,
//           displayName: data.classDetails?.[i]?.displayName || className,
//           level: data.classDetails?.[i]?.level || className,
//           expected: data.expected[i] || 0,
//           collected: data.collected[i] || 0,
//           outstanding: data.outstanding[i] || 0,
//           rate: data.expected[i] ? ((data.collected[i] || 0) / data.expected[i]) * 100 : 0
//         }))
//         .sort((a, b) => b.rate - a.rate);
//
//       return rankings
//         .slice(0, 5)
//         .map(
//           (item, index) => `
//         <div class="d-flex align-items-center mb-4 p-3 rounded-3 ${index < 3 ? 'bg-light bg-opacity-50' : ''}">
//           <div class="flex-shrink-0 me-3">
//             <div class="rounded-circle d-flex align-items-center justify-content-center ${
//               index === 0 ? 'bg-warning' : index === 1 ? 'bg-secondary' : index === 2 ? 'bg-info' : 'bg-light'
//             }" style="width: 40px; height: 40px;">
//               <span class="fw-bold ${index < 3 ? 'text-white' : 'text-dark'}">${index + 1}</span>
//             </div>
//           </div>
//           <div class="flex-grow-1">
//             <div class="d-flex justify-content-between align-items-start mb-2">
//               <h6 class="fw-semibold mb-0">${item.displayName}</h6>
//               <span class="badge bg-${this.getProgressVariant(item.rate)}">${item.rate.toFixed(1)}%</span>
//             </div>
//             <div class="progress mb-2" style="height: 8px;">
//               <div class="progress-bar bg-${this.getProgressVariant(item.rate)}"
//                    style="width: ${Math.min(item.rate, 100)}%;"></div>
//             </div>
//             <div class="d-flex justify-content-between align-items-center">
//               <small class="text-muted">
//                 <span class="fw-semibold text-success">${this.formatCurrency(item.collected, true)}</span> /
//                 <span class="text-muted">${this.formatCurrency(item.expected, true)}</span>
//               </small>
//               ${
//                 item.outstanding > 0
//                   ? `
//                 <small class="text-danger">
//                   <i class="bx bx-time me-1"></i>${this.formatCurrency(item.outstanding, true)} pending
//                 </small>
//               `
//                   : '<small class="text-success"><i class="bx bx-check me-1"></i>Complete</small>'
//               }
//             </div>
//           </div>
//         </div>
//       `
//         )
//         .join('');
//     }
//
//     // Utility methods
//     formatCurrency(value, short = false) {
//       if (!value) return 'UGX 0';
//
//       if (short && value >= 1000000) {
//         return `UGX ${(value / 1000000).toFixed(1)}M`;
//       } else if (short && value >= 1000) {
//         return `UGX ${(value / 1000).toFixed(1)}K`;
//       }
//
//       return new Intl.NumberFormat('en-UG', {
//         style: 'currency',
//         currency: 'UGX',
//         minimumFractionDigits: 0,
//         maximumFractionDigits: 0
//       }).format(value);
//     }
//
//     getProgressVariant(rate) {
//       if (rate >= 90) return 'success';
//       if (rate >= 70) return 'primary';
//       if (rate >= 50) return 'warning';
//       return 'danger';
//     }
//
//     showLoadingState(message = 'Loading...') {
//       const spinner = document.getElementById('loading-spinner');
//       const statusText = document.getElementById('status-text');
//
//       if (spinner) spinner.classList.remove('d-none');
//       if (statusText) statusText.textContent = message;
//     }
//
//     hideLoadingState() {
//       const spinner = document.getElementById('loading-spinner');
//       if (spinner) spinner.classList.add('d-none');
//     }
//
//     updateStatus(message) {
//       const statusText = document.getElementById('status-text');
//       if (statusText) statusText.textContent = message;
//     }
//
//     updateDataFreshness() {
//       const freshnessElement = document.getElementById('data-freshness');
//       if (freshnessElement && this.lastUpdated) {
//         const timeAgo = this.getTimeAgo(this.lastUpdated);
//         freshnessElement.textContent = `Updated ${timeAgo}`;
//       }
//     }
//
//     getTimeAgo(date) {
//       const now = new Date();
//       const diff = Math.floor((now - date) / 1000);
//
//       if (diff < 60) return 'just now';
//       if (diff < 3600) return `${Math.floor(diff / 60)} minutes ago`;
//       if (diff < 86400) return `${Math.floor(diff / 3600)} hours ago`;
//       return `${Math.floor(diff / 86400)} days ago`;
//     }
//
//     showToast(message, type = 'primary') {
//       const toastContainer = document.getElementById('toast-container');
//       if (!toastContainer) return;
//
//       const toastId = 'toast-' + Date.now();
//       const toast = document.createElement('div');
//       toast.id = toastId;
//       toast.className = 'toast align-items-center border-0';
//       toast.setAttribute('role', 'alert');
//       toast.innerHTML = `
//         <div class="d-flex">
//           <div class="toast-body d-flex align-items-center">
//             <i class="bx ${this.getToastIcon(type)} me-2"></i>
//             ${message}
//           </div>
//           <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
//         </div>
//       `;
//
//       // Apply Bootstrap color classes
//       toast.classList.add(`text-bg-${type}`);
//
//       toastContainer.appendChild(toast);
//
//       // Initialize Bootstrap toast
//       const bsToast = new bootstrap.Toast(toast, {
//         autohide: true,
//         delay: type === 'danger' ? 5000 : 3000
//       });
//
//       bsToast.show();
//
//       // Clean up after toast is hidden
//       toast.addEventListener('hidden.bs.toast', () => {
//         toast.remove();
//       });
//     }
//
//     getToastIcon(type) {
//       const icons = {
//         success: 'bx-check-circle',
//         danger: 'bx-error-circle',
//         warning: 'bx-error',
//         primary: 'bx-info-circle',
//         info: 'bx-info-circle'
//       };
//       return icons[type] || 'bx-info-circle';
//     }
//
//     showNoDataState() {
//       if (this.chart) {
//         this.chart.clear();
//         this.chart.setOption({
//           graphic: {
//             elements: [
//               {
//                 type: 'group',
//                 left: 'center',
//                 top: 'middle',
//                 children: [
//                   {
//                     type: 'text',
//                     style: {
//                       text: 'No Data Available',
//                       fontSize: 20,
//                       fontWeight: 'bold',
//                       fill: this.theme === 'dark' ? '#dee2e6' : '#6c757d'
//                     }
//                   },
//                   {
//                     type: 'text',
//                     style: {
//                       text: 'No fees data available for the current period',
//                       fontSize: 14,
//                       fill: this.theme === 'dark' ? '#adb5bd' : '#6c757d'
//                     },
//                     top: 30
//                   }
//                 ]
//               }
//             ]
//           }
//         });
//       }
//
//       if (this.summaryContainer) {
//         this.summaryContainer.innerHTML = `
//           <div class="text-center py-5">
//             <i class="bx bx-chart display-1 text-muted mb-3"></i>
//             <h5 class="text-muted">No Data Available</h5>
//             <p class="text-muted">Please check back later or contact your administrator.</p>
//           </div>
//         `;
//       }
//     }
//
//     toggleTheme() {
//       this.theme = this.theme === 'light' ? 'dark' : 'light';
//       localStorage.setItem('fees-chart-theme', this.theme);
//       this.applyTheme();
//
//       if (this.currentData) {
//         this.renderChart(this.currentData);
//       }
//
//       this.showToast(`Switched to ${this.theme} theme`, 'info');
//     }
//
//     applyTheme() {
//       // Dispose and recreate chart with new theme
//       if (this.chart) {
//         this.chart.dispose();
//         this.initChart();
//         if (this.currentData) {
//           this.renderChart(this.currentData);
//         }
//       }
//
//       // Update theme toggle state
//       const themeToggle = document.getElementById('theme-toggle');
//       if (themeToggle) {
//         themeToggle.checked = this.theme === 'dark';
//       }
//     }
//
//     updateChartView() {
//       if (this.currentData) {
//         this.renderChart(this.currentData);
//
//         // Provide specific feedback for each view
//         let message = '';
//         switch (this.currentView) {
//           case 'all':
//             message = 'Showing all classes with complete fee information';
//             break;
//           case 'outstanding':
//             message = 'Showing only classes with outstanding fees';
//             break;
//           case 'comparative':
//             message = 'Showing classes sorted by collection performance';
//             break;
//           default:
//             message = `Switched to ${this.currentView} view`;
//         }
//
//         this.showToast(message, 'info');
//         this.updateStatus(`${this.currentView.charAt(0).toUpperCase() + this.currentView.slice(1)} view active`);
//       }
//     }
//
//     filterBySearch(query) {
//       if (!this.currentData || !query.trim()) {
//         this.renderChart(this.currentData);
//         return;
//       }
//
//       const filtered = {
//         classes: [],
//         expected: [],
//         collected: [],
//         balance: []
//       };
//
//       this.currentData.classes.forEach((className, i) => {
//         if (className.toLowerCase().includes(query.toLowerCase())) {
//           filtered.classes.push(className);
//           filtered.expected.push(this.currentData.expected[i] || 0);
//           filtered.collected.push(this.currentData.collected[i] || 0);
//           filtered.balance.push(
//             this.currentData.balance?.[i] || this.currentData.expected[i] - this.currentData.collected[i] || 0
//           );
//         }
//       });
//
//       this.renderChart(filtered);
//       this.updateStatus(`Found ${filtered.classes.length} matching classes`);
//     }
//
//     async exportData() {
//       if (!this.currentData) {
//         this.showToast('No data to export', 'warning');
//         return;
//       }
//
//       try {
//         const csvData = this.generateCSV(this.currentData);
//         const blob = new Blob([csvData], { type: 'text/csv' });
//         const url = window.URL.createObjectURL(blob);
//         const a = document.createElement('a');
//         a.href = url;
//         a.download = `fees-comparison-${new Date().toISOString().split('T')[0]}.csv`;
//         a.click();
//         window.URL.revokeObjectURL(url);
//
//         this.showToast('Data exported successfully', 'success');
//       } catch (error) {
//         console.error('Export error:', error);
//         this.showToast('Failed to export data', 'danger');
//       }
//     }
//
//     generateCSV(data) {
//       const headers = ['Class', 'Expected', 'Collected', 'Outstanding', 'Collection Rate'];
//       const rows = [headers];
//
//       data.classes.forEach((className, i) => {
//         const expected = data.expected[i] || 0;
//         const collected = data.collected[i] || 0;
//         const outstanding = (data.balance && data.balance[i]) || expected - collected;
//         const rate = expected ? ((collected / expected) * 100).toFixed(2) : '0';
//
//         rows.push([className, expected.toString(), collected.toString(), outstanding.toString(), rate + '%']);
//       });
//
//       return rows.map(row => row.map(cell => `"${cell}"`).join(',')).join('\n');
//     }
//
//     setupAutoRefresh() {
//       if (!this.autoRefreshInterval) return;
//
//       this.autoRefreshTimer = setInterval(() => {
//         if (!document.hidden) {
//           this.fetchFreshData();
//         }
//       }, this.autoRefreshInterval);
//     }
//
//     getDataFromAttributes() {
//       if (!this.chartContainer.dataset) return null;
//
//       try {
//         const classes = this.chartContainer.dataset.classes?.split(',').filter(c => c?.trim()) || [];
//         const expected = JSON.parse(this.chartContainer.dataset.expected || '[]').map(val => Number(val) || 0);
//         const collected = JSON.parse(this.chartContainer.dataset.collected || '[]').map(val => Number(val) || 0);
//
//         return {
//           classes,
//           expected,
//           collected,
//           balance: expected.map((exp, i) => exp - (collected[i] || 0))
//         };
//       } catch (error) {
//         console.error('Error parsing data attributes:', error);
//         return null;
//       }
//     }
//
//     isValidData(data) {
//       return (
//         data?.classes?.length > 0 &&
//         data.expected?.length === data.classes.length &&
//         data.collected?.length === data.classes.length
//       );
//     }
//
//     toggleClassSelection(dataIndex, name) {
//       // Implement class selection logic if needed
//       console.log('Selected class:', name, 'at index:', dataIndex);
//     }
//
//     highlightRelatedData(dataIndex) {
//       // Implement hover highlighting if needed
//     }
//
//     clearHighlights() {
//       // Clear any highlights
//     }
//
//     // Cleanup method
//     destroy() {
//       if (this.chart) {
//         this.chart.dispose();
//         this.chart = null;
//       }
//
//       if (this.resizeObserver) {
//         this.resizeObserver.disconnect();
//       }
//
//       if (this.autoRefreshTimer) {
//         clearInterval(this.autoRefreshTimer);
//       }
//     }
//   }
//
//   // Add custom CSS for enhanced styling
//   const style = document.createElement('style');
//   style.textContent = `
//     .hover-shadow-lg:hover {
//       box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175) !important;
//     }
//
//     .transition-all {
//       transition: all 0.3s ease-in-out;
//     }
//
//     .rounded-lg {
//       border-radius: 0.75rem !important;
//     }
//
//     .fees-chart-wrapper .card {
//       transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
//     }
//
//     .fees-chart-wrapper .card:hover {
//       transform: translateY(-2px);
//     }
//
//     .progress {
//       box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
//     }
//
//     .progress-bar {
//       transition: width 0.6s ease;
//     }
//
//     @media (max-width: 768px) {
//       .fees-chart-wrapper h2 {
//         font-size: 1.75rem !important;
//       }
//
//       .fees-chart-wrapper .card-body {
//         padding: 1.5rem !important;
//       }
//     }
//   `;
//   document.head.appendChild(style);
//
//   // Initialize the chart
//   try {
//     const chartContainer = document.getElementById('fees-comparison-chart');
//     if (!chartContainer) {
//       console.error('Fees comparison chart container not found');
//       return;
//     }
//
//     const feesChart = new ModernFeesChart({
//       chartId: 'fees-comparison-chart',
//       summaryContainerId: 'fees-summary-container',
//       autoRefreshInterval: 5 * 60 * 1000 // 5 minutes
//     });
//
//     // Make it globally accessible for debugging
//     window.feesChartInstance = feesChart;
//
//     // Cleanup on page unload
//     window.addEventListener('beforeunload', () => {
//       feesChart.destroy();
//     });
//   } catch (error) {
//     console.error('Error initializing fees comparison chart:', error);
//
//     const chartContainer = document.getElementById('fees-comparison-chart');
//     if (chartContainer) {
//       chartContainer.innerHTML = `
//         <div class="alert alert-danger" role="alert">
//           <div class="d-flex">
//             <div class="flex-shrink-0">
//               <i class="bx bx-error-circle fs-4"></i>
//             </div>
//             <div class="flex-grow-1 ms-3">
//               <h6 class="alert-heading">Chart Initialization Error</h6>
//               <p class="mb-0">Unable to initialize the fees comparison chart. Please refresh the page or contact support if the problem persists.</p>
//             </div>
//           </div>
//         </div>
//       `;
//     }
//   }
// });

/**
 * SchoolPlus Fees Comparison Chart v2.0
 * A sophisticated, modern fee analytics dashboard component
 * Follows SchoolPlus design language: clean borders, subtle shadows, data-first hierarchy
 */

document.addEventListener('DOMContentLoaded', function () {
  class FeesAnalyticsDashboard {
    constructor(options) {
      this.chartContainer = document.getElementById(options.chartId);
      this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      this.chart = null;
      this.currentData = null;
      this.previousTermData = null;
      this.theme = this.detectTheme();
      this.lastUpdated = null;
      this.isRefreshing = false;
      this.autoRefreshInterval = options.autoRefreshInterval || 5 * 60 * 1000;
      this.autoRefreshTimer = null;
      this.currentView = 'overview';
      this.selectedClass = null;
      this.collectionTarget = 85; // Default target percentage

      // Design tokens - matches SchoolPlus design system
      this.tokens = {
        colors: {
          primary: '#4f46e5',
          primaryLight: '#eef2ff',
          success: '#059669',
          successLight: '#ecfdf5',
          warning: '#d97706',
          warningLight: '#fffbeb',
          danger: '#dc2626',
          dangerLight: '#fef2f2',
          neutral: {
            50: '#fafafa',
            100: '#f4f4f5',
            200: '#e4e4e7',
            300: '#d4d4d8',
            400: '#a1a1aa',
            500: '#71717a',
            600: '#52525b',
            700: '#3f3f46',
            800: '#27272a',
            900: '#18181b'
          }
        },
        spacing: { xs: '0.25rem', sm: '0.5rem', md: '1rem', lg: '1.5rem', xl: '2rem' },
        radius: { sm: '0.375rem', md: '0.5rem', lg: '0.75rem' },
        shadow: {
          sm: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
          md: '0 4px 6px -1px rgb(0 0 0 / 0.07)'
        }
      };

      this.classLevelMap = {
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
        17: 'Year 1',
        18: 'Year 2',
        19: 'Year 3',
        20: 'Year 4'
      };

      this.init();
    }

    detectTheme() {
      if (document.documentElement.getAttribute('data-bs-theme') === 'dark') return 'dark';
      if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) return 'dark';
      return 'light';
    }

    init() {
      if (!this.validateEnvironment()) return;
      this.injectStyles();
      this.createLayout();
      this.initChart();
      this.bindEvents();
      this.loadData();
      this.startAutoRefresh();
    }

    validateEnvironment() {
      if (!this.chartContainer) {
        console.error('[FeesChart] Container not found');
        return false;
      }
      if (!window.echarts) {
        console.error('[FeesChart] ECharts library not loaded');
        return false;
      }
      return true;
    }

    injectStyles() {
      if (document.getElementById('fees-analytics-styles')) return;

      const styles = document.createElement('style');
      styles.id = 'fees-analytics-styles';
      styles.textContent = `
        /* ========================================
           Fees Analytics Dashboard Styles
           SchoolPlus Design System Compliant
        ======================================== */

        .fees-analytics {
          --fa-primary: ${this.tokens.colors.primary};
          --fa-primary-light: ${this.tokens.colors.primaryLight};
          --fa-success: ${this.tokens.colors.success};
          --fa-success-light: ${this.tokens.colors.successLight};
          --fa-warning: ${this.tokens.colors.warning};
          --fa-warning-light: ${this.tokens.colors.warningLight};
          --fa-danger: ${this.tokens.colors.danger};
          --fa-danger-light: ${this.tokens.colors.dangerLight};
          --fa-border: ${this.tokens.colors.neutral[200]};
          --fa-text: ${this.tokens.colors.neutral[700]};
          --fa-text-muted: ${this.tokens.colors.neutral[500]};
          --fa-bg: #ffffff;
          --fa-bg-subtle: ${this.tokens.colors.neutral[50]};
          font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        [data-bs-theme="dark"] .fees-analytics {
          --fa-border: ${this.tokens.colors.neutral[700]};
          --fa-text: ${this.tokens.colors.neutral[200]};
          --fa-text-muted: ${this.tokens.colors.neutral[400]};
          --fa-bg: ${this.tokens.colors.neutral[900]};
          --fa-bg-subtle: ${this.tokens.colors.neutral[800]};
        }

        /* Metrics Strip */
        .fa-metrics-strip {
          display: grid;
          grid-template-columns: repeat(4, 1fr);
          gap: 1px;
          background: var(--fa-border);
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.lg};
          overflow: hidden;
          margin-bottom: 1.5rem;
        }

        @media (max-width: 768px) {
          .fa-metrics-strip {
            grid-template-columns: repeat(2, 1fr);
          }
        }

        .fa-metric {
          background: var(--fa-bg);
          padding: 1.25rem 1.5rem;
          position: relative;
          transition: background-color 0.15s ease;
        }

        .fa-metric:hover {
          background: var(--fa-bg-subtle);
        }

        .fa-metric-label {
          font-size: 0.75rem;
          font-weight: 500;
          text-transform: uppercase;
          letter-spacing: 0.025em;
          color: var(--fa-text-muted);
          margin-bottom: 0.375rem;
          display: flex;
          align-items: center;
          gap: 0.375rem;
        }

        .fa-metric-value {
          font-size: 1.5rem;
          font-weight: 700;
          color: var(--fa-text);
          line-height: 1.2;
          font-variant-numeric: tabular-nums;
        }

        .fa-metric-value.success { color: var(--fa-success); }
        .fa-metric-value.warning { color: var(--fa-warning); }
        .fa-metric-value.danger { color: var(--fa-danger); }

        .fa-metric-change {
          font-size: 0.75rem;
          font-weight: 500;
          margin-top: 0.25rem;
          display: inline-flex;
          align-items: center;
          gap: 0.25rem;
          padding: 0.125rem 0.5rem;
          border-radius: 9999px;
        }

        .fa-metric-change.positive {
          background: var(--fa-success-light);
          color: var(--fa-success);
        }

        .fa-metric-change.negative {
          background: var(--fa-danger-light);
          color: var(--fa-danger);
        }

        /* Progress Ring */
        .fa-progress-ring {
          width: 52px;
          height: 52px;
          position: absolute;
          right: 1rem;
          top: 50%;
          transform: translateY(-50%);
        }

        .fa-progress-ring circle {
          fill: none;
          stroke-width: 4;
          stroke-linecap: round;
        }

        .fa-progress-ring .bg {
          stroke: var(--fa-border);
        }

        .fa-progress-ring .progress {
          stroke: var(--fa-primary);
          transition: stroke-dashoffset 0.6s ease;
          transform: rotate(-90deg);
          transform-origin: center;
        }

        /* Header Bar */
        .fa-header {
          display: flex;
          justify-content: space-between;
          align-items: center;
          margin-bottom: 1rem;
          flex-wrap: wrap;
          gap: 1rem;
        }

        .fa-header-left {
          display: flex;
          align-items: center;
          gap: 1rem;
        }

        .fa-view-tabs {
          display: inline-flex;
          background: var(--fa-bg-subtle);
          border-radius: ${this.tokens.radius.md};
          padding: 0.25rem;
          gap: 0.25rem;
        }

        .fa-view-tab {
          padding: 0.5rem 1rem;
          font-size: 0.8125rem;
          font-weight: 500;
          color: var(--fa-text-muted);
          background: transparent;
          border: none;
          border-radius: ${this.tokens.radius.sm};
          cursor: pointer;
          transition: all 0.15s ease;
        }

        .fa-view-tab:hover {
          color: var(--fa-text);
        }

        .fa-view-tab.active {
          background: var(--fa-bg);
          color: var(--fa-text);
          box-shadow: ${this.tokens.shadow.sm};
        }

        .fa-actions {
          display: flex;
          align-items: center;
          gap: 0.5rem;
        }

        .fa-btn {
          display: inline-flex;
          align-items: center;
          justify-content: center;
          gap: 0.375rem;
          padding: 0.5rem 0.875rem;
          font-size: 0.8125rem;
          font-weight: 500;
          color: var(--fa-text);
          background: var(--fa-bg);
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.md};
          cursor: pointer;
          transition: all 0.15s ease;
        }

        .fa-btn:hover {
          background: var(--fa-bg-subtle);
          border-color: var(--fa-text-muted);
        }

        .fa-btn-icon {
          padding: 0.5rem;
        }

        .fa-btn i {
          font-size: 1rem;
        }

        .fa-status {
          font-size: 0.75rem;
          color: var(--fa-text-muted);
          display: flex;
          align-items: center;
          gap: 0.375rem;
        }

        .fa-status-dot {
          width: 6px;
          height: 6px;
          border-radius: 50%;
          background: var(--fa-success);
          animation: pulse 2s infinite;
        }

        @keyframes pulse {
          0%, 100% { opacity: 1; }
          50% { opacity: 0.5; }
        }

        .fa-status.loading .fa-status-dot {
          background: var(--fa-warning);
        }

        /* Chart Container */
        .fa-chart-wrapper {
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.lg};
          background: var(--fa-bg);
          overflow: hidden;
        }

        .fa-chart-header {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 1rem 1.25rem;
          border-bottom: 1px solid var(--fa-border);
        }

        .fa-chart-title {
          font-size: 0.875rem;
          font-weight: 600;
          color: var(--fa-text);
          margin: 0;
        }

        .fa-chart-legend {
          display: flex;
          gap: 1.25rem;
        }

        .fa-legend-item {
          display: flex;
          align-items: center;
          gap: 0.375rem;
          font-size: 0.75rem;
          color: var(--fa-text-muted);
        }

        .fa-legend-dot {
          width: 10px;
          height: 10px;
          border-radius: 2px;
        }

        .fa-legend-dot.expected { background: var(--fa-primary); }
        .fa-legend-dot.collected { background: var(--fa-success); }
        .fa-legend-dot.outstanding { background: var(--fa-danger); }

        .fa-chart-body {
          padding: 1rem;
          min-height: 400px;
        }

        .fa-chart-canvas {
          width: 100%;
          height: 380px;
        }

        /* Annotations */
        .fa-target-line-label {
          font-size: 0.6875rem;
          font-weight: 500;
          color: var(--fa-warning);
          background: var(--fa-warning-light);
          padding: 0.125rem 0.375rem;
          border-radius: 0.25rem;
        }

        /* Bottom Grid */
        .fa-bottom-grid {
          display: grid;
          grid-template-columns: 1fr 1fr;
          gap: 1.5rem;
          margin-top: 1.5rem;
        }

        @media (max-width: 992px) {
          .fa-bottom-grid {
            grid-template-columns: 1fr;
          }
        }

        /* Rankings Panel */
        .fa-panel {
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.lg};
          background: var(--fa-bg);
          overflow: hidden;
        }

        .fa-panel-header {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 1rem 1.25rem;
          border-bottom: 1px solid var(--fa-border);
        }

        .fa-panel-title {
          font-size: 0.875rem;
          font-weight: 600;
          color: var(--fa-text);
          margin: 0;
          display: flex;
          align-items: center;
          gap: 0.5rem;
        }

        .fa-panel-body {
          padding: 0;
          max-height: 320px;
          overflow-y: auto;
        }

        /* Rankings List */
        .fa-ranking-item {
          display: flex;
          align-items: center;
          gap: 1rem;
          padding: 0.875rem 1.25rem;
          border-bottom: 1px solid var(--fa-border);
          transition: background-color 0.15s ease;
          cursor: pointer;
        }

        .fa-ranking-item:last-child {
          border-bottom: none;
        }

        .fa-ranking-item:hover {
          background: var(--fa-bg-subtle);
        }

        .fa-ranking-position {
          width: 28px;
          height: 28px;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 0.75rem;
          font-weight: 600;
          border-radius: 50%;
          flex-shrink: 0;
        }

        .fa-ranking-position.gold {
          background: linear-gradient(135deg, #fbbf24, #f59e0b);
          color: #fff;
        }

        .fa-ranking-position.silver {
          background: linear-gradient(135deg, #9ca3af, #6b7280);
          color: #fff;
        }

        .fa-ranking-position.bronze {
          background: linear-gradient(135deg, #d97706, #b45309);
          color: #fff;
        }

        .fa-ranking-position.default {
          background: var(--fa-bg-subtle);
          color: var(--fa-text-muted);
        }

        .fa-ranking-info {
          flex: 1;
          min-width: 0;
        }

        .fa-ranking-name {
          font-size: 0.8125rem;
          font-weight: 600;
          color: var(--fa-text);
          margin-bottom: 0.25rem;
        }

        .fa-ranking-bar {
          height: 4px;
          background: var(--fa-border);
          border-radius: 2px;
          overflow: hidden;
        }

        .fa-ranking-progress {
          height: 100%;
          border-radius: 2px;
          transition: width 0.6s ease;
        }

        .fa-ranking-stats {
          text-align: right;
          flex-shrink: 0;
        }

        .fa-ranking-rate {
          font-size: 0.875rem;
          font-weight: 700;
        }

        .fa-ranking-rate.success { color: var(--fa-success); }
        .fa-ranking-rate.warning { color: var(--fa-warning); }
        .fa-ranking-rate.danger { color: var(--fa-danger); }

        .fa-ranking-amount {
          font-size: 0.6875rem;
          color: var(--fa-text-muted);
          margin-top: 0.125rem;
        }

        /* Insights Panel */
        .fa-insight {
          display: flex;
          gap: 1rem;
          padding: 1rem 1.25rem;
          border-bottom: 1px solid var(--fa-border);
        }

        .fa-insight:last-child {
          border-bottom: none;
        }

        .fa-insight-icon {
          width: 36px;
          height: 36px;
          display: flex;
          align-items: center;
          justify-content: center;
          border-radius: ${this.tokens.radius.md};
          flex-shrink: 0;
          font-size: 1rem;
        }

        .fa-insight-icon.success {
          background: var(--fa-success-light);
          color: var(--fa-success);
        }

        .fa-insight-icon.warning {
          background: var(--fa-warning-light);
          color: var(--fa-warning);
        }

        .fa-insight-icon.danger {
          background: var(--fa-danger-light);
          color: var(--fa-danger);
        }

        .fa-insight-icon.primary {
          background: var(--fa-primary-light);
          color: var(--fa-primary);
        }

        .fa-insight-content {
          flex: 1;
        }

        .fa-insight-title {
          font-size: 0.8125rem;
          font-weight: 600;
          color: var(--fa-text);
          margin-bottom: 0.25rem;
        }

        .fa-insight-desc {
          font-size: 0.75rem;
          color: var(--fa-text-muted);
          line-height: 1.5;
          margin: 0;
        }

        /* Quick Actions */
        .fa-quick-actions {
          display: flex;
          gap: 0.5rem;
          padding: 1rem 1.25rem;
          border-top: 1px solid var(--fa-border);
          background: var(--fa-bg-subtle);
        }

        .fa-quick-btn {
          flex: 1;
          display: flex;
          align-items: center;
          justify-content: center;
          gap: 0.375rem;
          padding: 0.625rem 0.75rem;
          font-size: 0.75rem;
          font-weight: 500;
          color: var(--fa-text);
          background: var(--fa-bg);
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.md};
          cursor: pointer;
          transition: all 0.15s ease;
        }

        .fa-quick-btn:hover {
          border-color: var(--fa-primary);
          color: var(--fa-primary);
        }

        /* Toast Notifications */
        .fa-toast-container {
          position: fixed;
          bottom: 1.5rem;
          right: 1.5rem;
          z-index: 9999;
          display: flex;
          flex-direction: column;
          gap: 0.5rem;
        }

        .fa-toast {
          display: flex;
          align-items: center;
          gap: 0.75rem;
          padding: 0.875rem 1.25rem;
          background: var(--fa-bg);
          border: 1px solid var(--fa-border);
          border-radius: ${this.tokens.radius.md};
          box-shadow: ${this.tokens.shadow.md};
          animation: slideIn 0.3s ease;
          max-width: 360px;
        }

        @keyframes slideIn {
          from {
            opacity: 0;
            transform: translateX(1rem);
          }
          to {
            opacity: 1;
            transform: translateX(0);
          }
        }

        .fa-toast-icon {
          font-size: 1.125rem;
        }

        .fa-toast-icon.success { color: var(--fa-success); }
        .fa-toast-icon.danger { color: var(--fa-danger); }
        .fa-toast-icon.warning { color: var(--fa-warning); }

        .fa-toast-message {
          font-size: 0.8125rem;
          color: var(--fa-text);
          flex: 1;
        }

        .fa-toast-close {
          background: none;
          border: none;
          color: var(--fa-text-muted);
          cursor: pointer;
          padding: 0.25rem;
          display: flex;
          align-items: center;
          justify-content: center;
        }

        .fa-toast-close:hover {
          color: var(--fa-text);
        }

        /* Empty State */
        .fa-empty {
          display: flex;
          flex-direction: column;
          align-items: center;
          justify-content: center;
          padding: 3rem 2rem;
          text-align: center;
        }

        .fa-empty-icon {
          font-size: 3rem;
          color: var(--fa-text-muted);
          opacity: 0.5;
          margin-bottom: 1rem;
        }

        .fa-empty-title {
          font-size: 1rem;
          font-weight: 600;
          color: var(--fa-text);
          margin-bottom: 0.5rem;
        }

        .fa-empty-desc {
          font-size: 0.875rem;
          color: var(--fa-text-muted);
        }

        /* Scrollbar Styling */
        .fa-panel-body::-webkit-scrollbar {
          width: 6px;
        }

        .fa-panel-body::-webkit-scrollbar-track {
          background: transparent;
        }

        .fa-panel-body::-webkit-scrollbar-thumb {
          background: var(--fa-border);
          border-radius: 3px;
        }

        .fa-panel-body::-webkit-scrollbar-thumb:hover {
          background: var(--fa-text-muted);
        }

        /* Loading State */
        .fa-loading {
          position: relative;
        }

        .fa-loading::after {
          content: '';
          position: absolute;
          inset: 0;
          background: var(--fa-bg);
          opacity: 0.7;
          display: flex;
          align-items: center;
          justify-content: center;
        }

        /* Refresh Animation */
        .fa-spin {
          animation: spin 1s linear infinite;
        }

        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `;

      document.head.appendChild(styles);
    }

    createLayout() {
      const wrapper = document.createElement('div');
      wrapper.className = 'fees-analytics';
      wrapper.id = 'fees-analytics-dashboard';

      wrapper.innerHTML = `
        <!-- Metrics Strip -->
        <div class="fa-metrics-strip" id="fa-metrics">
          <div class="fa-metric" data-metric="expected">
            <div class="fa-metric-label">
              <i class="bx bx-wallet"></i> Expected
            </div>
            <div class="fa-metric-value" id="metric-expected">--</div>
          </div>
          <div class="fa-metric" data-metric="collected">
            <div class="fa-metric-label">
              <i class="bx bx-check-circle"></i> Collected
            </div>
            <div class="fa-metric-value success" id="metric-collected">--</div>
            <div class="fa-metric-change positive" id="metric-collected-change" style="display: none;">
              <i class="bx bx-trending-up"></i>
              <span></span>
            </div>
          </div>
          <div class="fa-metric" data-metric="outstanding">
            <div class="fa-metric-label">
              <i class="bx bx-time"></i> Outstanding
            </div>
            <div class="fa-metric-value danger" id="metric-outstanding">--</div>
          </div>
          <div class="fa-metric" data-metric="rate" style="position: relative;">
            <div class="fa-metric-label">
              <i class="bx bx-trending-up"></i> Collection Rate
            </div>
            <div class="fa-metric-value" id="metric-rate">--</div>
            <svg class="fa-progress-ring" viewBox="0 0 52 52" id="progress-ring">
              <circle class="bg" cx="26" cy="26" r="22"/>
              <circle class="progress" cx="26" cy="26" r="22"
                      stroke-dasharray="138.2" stroke-dashoffset="138.2"/>
            </svg>
          </div>
        </div>

        <!-- Header -->
        <div class="fa-header">
          <div class="fa-header-left">
            <div class="fa-view-tabs">
              <button class="fa-view-tab active" data-view="overview">Overview</button>
              <button class="fa-view-tab" data-view="outstanding">Outstanding</button>
              <button class="fa-view-tab" data-view="comparative">Performance</button>
            </div>
            <div class="fa-status" id="fa-status">
              <span class="fa-status-dot"></span>
              <span id="fa-status-text">Synced just now</span>
            </div>
          </div>
          <div class="fa-actions">
            <button class="fa-btn fa-btn-icon" id="fa-refresh" title="Refresh data">
              <i class="bx bx-refresh"></i>
            </button>
            <button class="fa-btn" id="fa-export">
              <i class="bx bx-download"></i>
              Export
            </button>
          </div>
        </div>

        <!-- Chart -->
        <div class="fa-chart-wrapper">
          <div class="fa-chart-header">
            <h3 class="fa-chart-title">Fee Collection by Class</h3>
            <div class="fa-chart-legend">
              <div class="fa-legend-item">
                <span class="fa-legend-dot expected"></span>
                Expected
              </div>
              <div class="fa-legend-item">
                <span class="fa-legend-dot collected"></span>
                Collected
              </div>
              <div class="fa-legend-item">
                <span class="fa-legend-dot outstanding"></span>
                Outstanding
              </div>
            </div>
          </div>
          <div class="fa-chart-body">
            <div class="fa-chart-canvas" id="fa-chart"></div>
          </div>
        </div>

        <!-- Bottom Grid -->
        <div class="fa-bottom-grid">
          <!-- Rankings Panel -->
          <div class="fa-panel">
            <div class="fa-panel-header">
              <h4 class="fa-panel-title">
                <i class="bx bx-trophy" style="color: var(--fa-warning);"></i>
                Class Rankings
              </h4>
              <span class="fa-btn fa-btn-icon" style="padding: 0.25rem; border: none; background: transparent;" id="fa-sort-toggle" title="Toggle sort order">
                <i class="bx bx-sort-alt-2"></i>
              </span>
            </div>
            <div class="fa-panel-body" id="fa-rankings">
              <!-- Rankings will be injected here -->
            </div>
          </div>

          <!-- Insights Panel -->
          <div class="fa-panel">
            <div class="fa-panel-header">
              <h4 class="fa-panel-title">
                <i class="bx bx-bulb" style="color: var(--fa-primary);"></i>
                Insights & Alerts
              </h4>
            </div>
            <div class="fa-panel-body" id="fa-insights">
              <!-- Insights will be injected here -->
            </div>
            <div class="fa-quick-actions">
              <button class="fa-quick-btn" id="fa-send-reminders">
                <i class="bx bx-bell"></i>
                Send Reminders
              </button>
              <button class="fa-quick-btn" id="fa-view-details">
                <i class="bx bx-detail"></i>
                View Details
              </button>
            </div>
          </div>
        </div>

        <!-- Toast Container -->
        <div class="fa-toast-container" id="fa-toasts"></div>
      `;

      // Insert wrapper
      this.chartContainer.parentNode.insertBefore(wrapper, this.chartContainer);

      // Move original container inside for reference, but hide it
      this.chartContainer.style.display = 'none';
      wrapper.appendChild(this.chartContainer);

      // Update reference to new chart canvas
      this.chartCanvas = document.getElementById('fa-chart');
    }

    initChart() {
      this.chart = echarts.init(this.chartCanvas, null, {
        renderer: 'canvas',
        useDirtyRect: true
      });

      // Resize observer
      if (window.ResizeObserver) {
        this.resizeObserver = new ResizeObserver(() => {
          this.chart?.resize();
        });
        this.resizeObserver.observe(this.chartCanvas);
      }
    }

    bindEvents() {
      // View tabs
      document.querySelectorAll('.fa-view-tab').forEach(tab => {
        tab.addEventListener('click', e => {
          document.querySelectorAll('.fa-view-tab').forEach(t => t.classList.remove('active'));
          e.target.classList.add('active');
          this.currentView = e.target.dataset.view;
          this.renderChart();
        });
      });

      // Refresh button
      document.getElementById('fa-refresh')?.addEventListener('click', () => this.refreshData());

      // Export button
      document.getElementById('fa-export')?.addEventListener('click', () => this.exportData());

      // Sort toggle
      document.getElementById('fa-sort-toggle')?.addEventListener('click', () => {
        this.sortAscending = !this.sortAscending;
        this.renderRankings();
      });

      // Quick actions
      document.getElementById('fa-send-reminders')?.addEventListener('click', () => {
        this.showToast('Reminder feature coming soon', 'primary');
      });

      document.getElementById('fa-view-details')?.addEventListener('click', () => {
        window.location.href = '/fee-reports/collection-summary';
      });

      // Window resize fallback
      let resizeTimeout;
      window.addEventListener('resize', () => {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => this.chart?.resize(), 100);
      });

      // Visibility change for auto-refresh
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden && this.lastUpdated) {
          const fiveMinutes = 5 * 60 * 1000;
          if (Date.now() - this.lastUpdated > fiveMinutes) {
            this.refreshData();
          }
        }
      });

      // Keyboard shortcuts
      document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'r' && e.target.closest('.fees-analytics')) {
          e.preventDefault();
          this.refreshData();
        }
      });
    }

    async loadData() {
      try {
        this.setLoadingState(true);

        // Try to get data from original container attributes first
        const cachedData = this.getDataFromAttributes();
        if (cachedData && this.isValidData(cachedData)) {
          this.currentData = cachedData;
          this.lastUpdated = new Date();
          this.render();
        }

        // Fetch fresh data
        await this.fetchData();
      } catch (error) {
        console.error('[FeesChart] Load error:', error);
        this.showToast('Failed to load data', 'danger');
      } finally {
        this.setLoadingState(false);
      }
    }

    async fetchData() {
      try {
        const response = await fetch(
          '/partials/school-partials/fees-comparison?' +
            new URLSearchParams({
              t: Date.now(),
              force: 1
            }),
          {
            method: 'GET',
            headers: {
              Accept: 'application/json',
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': this.csrfToken,
              'X-Requested-With': 'XMLHttpRequest',
              'Cache-Control': 'no-cache'
            },
            credentials: 'same-origin'
          }
        );

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const result = await response.json();

        if (result.success && this.isValidData(result.data)) {
          const hasChanged = JSON.stringify(result.data) !== JSON.stringify(this.currentData);

          this.currentData = result.data;
          this.lastUpdated = new Date();
          this.render();

          if (hasChanged) {
            this.updateStatus('Updated just now');
          }
        }
      } catch (error) {
        console.error('[FeesChart] Fetch error:', error);
        throw error;
      }
    }

    async refreshData() {
      if (this.isRefreshing) return;

      this.isRefreshing = true;
      const btn = document.getElementById('fa-refresh');
      const icon = btn?.querySelector('i');

      if (icon) icon.classList.add('fa-spin');

      try {
        this.updateStatus('Refreshing...');
        await this.fetchData();
        this.showToast('Data refreshed', 'success');
      } catch (error) {
        this.showToast('Refresh failed', 'danger');
      } finally {
        this.isRefreshing = false;
        if (icon) icon.classList.remove('fa-spin');
      }
    }

    render() {
      if (!this.currentData) return;

      this.renderMetrics();
      this.renderChart();
      this.renderRankings();
      this.renderInsights();
    }

    renderMetrics() {
      const data = this.currentData;
      const totals = this.calculateTotals(data);

      // Expected
      document.getElementById('metric-expected').textContent = this.formatCurrency(totals.expected, true);

      // Collected
      document.getElementById('metric-collected').textContent = this.formatCurrency(totals.collected, true);

      // Outstanding
      const outstandingEl = document.getElementById('metric-outstanding');
      outstandingEl.textContent = this.formatCurrency(totals.outstanding, true);

      // Rate
      const rateEl = document.getElementById('metric-rate');
      rateEl.textContent = `${totals.rate}%`;
      rateEl.className = `fa-metric-value ${this.getRateVariant(totals.rate)}`;

      // Progress ring
      const progressCircle = document.querySelector('#progress-ring .progress');
      if (progressCircle) {
        const circumference = 138.2; // 2 * PI * 22
        const offset = circumference - (totals.rate / 100) * circumference;
        progressCircle.style.strokeDashoffset = offset;
        progressCircle.style.stroke = this.getRateColor(totals.rate);
      }
    }

    renderChart() {
      if (!this.chart || !this.currentData) return;

      const processed = this.processDataForView(this.currentData);
      const isDark = this.theme === 'dark';

      const option = {
        animation: true,
        animationDuration: 600,
        animationEasing: 'cubicOut',

        tooltip: {
          trigger: 'axis',
          axisPointer: {
            type: 'shadow',
            shadowStyle: {
              color: isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)'
            }
          },
          backgroundColor: isDark ? '#27272a' : '#ffffff',
          borderColor: isDark ? '#3f3f46' : '#e4e4e7',
          borderWidth: 1,
          padding: [12, 16],
          textStyle: {
            color: isDark ? '#e4e4e7' : '#3f3f46',
            fontSize: 12
          },
          formatter: params => this.formatTooltip(params, processed)
        },

        grid: {
          left: '3%',
          right: '4%',
          bottom: processed.classes.length > 8 ? '18%' : '10%',
          top: '8%',
          containLabel: true
        },

        xAxis: {
          type: 'category',
          data: processed.classes,
          axisLabel: {
            interval: 0,
            rotate: processed.classes.length > 8 ? 45 : 0,
            color: isDark ? '#a1a1aa' : '#71717a',
            fontSize: 11,
            formatter: value => (value.length > 12 ? value.substring(0, 10) + '...' : value)
          },
          axisLine: {
            lineStyle: { color: isDark ? '#3f3f46' : '#e4e4e7' }
          },
          axisTick: { show: false }
        },

        yAxis: {
          type: 'value',
          axisLabel: {
            formatter: value => this.formatCurrency(value, true),
            color: isDark ? '#a1a1aa' : '#71717a',
            fontSize: 11
          },
          axisLine: { show: false },
          axisTick: { show: false },
          splitLine: {
            lineStyle: {
              color: isDark ? '#3f3f46' : '#f4f4f5',
              type: 'dashed'
            }
          }
        },

        series: [
          {
            name: 'Expected',
            type: 'bar',
            data: processed.expected,
            itemStyle: {
              color: this.tokens.colors.primary,
              borderRadius: [3, 3, 0, 0]
            },
            barMaxWidth: 32,
            animationDelay: idx => idx * 20
          },
          {
            name: 'Collected',
            type: 'bar',
            data: processed.collected,
            itemStyle: {
              color: this.tokens.colors.success,
              borderRadius: [3, 3, 0, 0]
            },
            barMaxWidth: 32,
            animationDelay: idx => idx * 20 + 100
          },
          {
            name: 'Outstanding',
            type: 'bar',
            data: processed.outstanding,
            itemStyle: {
              color: this.tokens.colors.danger,
              borderRadius: [3, 3, 0, 0]
            },
            barMaxWidth: 32,
            animationDelay: idx => idx * 20 + 200
          }
        ]
      };

      // Add target line for comparative view
      if (this.currentView === 'comparative') {
        option.series.push({
          name: 'Target',
          type: 'line',
          markLine: {
            silent: true,
            symbol: 'none',
            lineStyle: {
              color: this.tokens.colors.warning,
              type: 'dashed',
              width: 2
            },
            label: {
              formatter: `${this.collectionTarget}% Target`,
              position: 'end',
              fontSize: 11,
              color: this.tokens.colors.warning
            },
            data: []
          }
        });
      }

      this.chart.setOption(option, true);

      // Chart click interaction
      this.chart.off('click');
      this.chart.on('click', params => {
        if (params.componentType === 'series') {
          this.handleClassClick(params.dataIndex, processed);
        }
      });
    }

    processDataForView(data) {
      const processed = {
        classes: [...data.classes],
        expected: [...data.expected],
        collected: [...data.collected],
        outstanding: data.balance ? [...data.balance] : data.expected.map((exp, i) => exp - (data.collected[i] || 0))
      };

      // Calculate rates for each class
      processed.rates = processed.expected.map((exp, i) => (exp ? ((processed.collected[i] || 0) / exp) * 100 : 0));

      if (this.currentView === 'outstanding') {
        // Filter to only classes with outstanding balance
        const indices = processed.outstanding.map((val, i) => (val > 0 ? i : -1)).filter(i => i !== -1);

        return {
          classes: indices.map(i => processed.classes[i]),
          expected: indices.map(i => processed.expected[i]),
          collected: indices.map(i => processed.collected[i]),
          outstanding: indices.map(i => processed.outstanding[i]),
          rates: indices.map(i => processed.rates[i])
        };
      }

      if (this.currentView === 'comparative') {
        // Sort by collection rate
        const indexed = processed.classes.map((name, i) => ({
          index: i,
          name,
          expected: processed.expected[i],
          collected: processed.collected[i],
          outstanding: processed.outstanding[i],
          rate: processed.rates[i]
        }));

        indexed.sort((a, b) => b.rate - a.rate);

        return {
          classes: indexed.map(item => item.name),
          expected: indexed.map(item => item.expected),
          collected: indexed.map(item => item.collected),
          outstanding: indexed.map(item => item.outstanding),
          rates: indexed.map(item => item.rate)
        };
      }

      return processed;
    }

    renderRankings() {
      const container = document.getElementById('fa-rankings');
      if (!container || !this.currentData) return;

      const rankings = this.currentData.classes.map((name, i) => ({
        name,
        expected: this.currentData.expected[i] || 0,
        collected: this.currentData.collected[i] || 0,
        outstanding: this.currentData.balance?.[i] || this.currentData.expected[i] - this.currentData.collected[i] || 0,
        rate: this.currentData.expected[i]
          ? ((this.currentData.collected[i] || 0) / this.currentData.expected[i]) * 100
          : 0
      }));

      // Sort by rate (descending by default)
      rankings.sort((a, b) => (this.sortAscending ? a.rate - b.rate : b.rate - a.rate));

      container.innerHTML = rankings
        .slice(0, 8)
        .map((item, index) => {
          const positionClass = index === 0 ? 'gold' : index === 1 ? 'silver' : index === 2 ? 'bronze' : 'default';
          const rateClass = this.getRateVariant(item.rate);
          const progressColor = this.getRateColor(item.rate);

          return `
          <div class="fa-ranking-item" data-class="${item.name}">
            <div class="fa-ranking-position ${positionClass}">${index + 1}</div>
            <div class="fa-ranking-info">
              <div class="fa-ranking-name">${item.name}</div>
              <div class="fa-ranking-bar">
                <div class="fa-ranking-progress" style="width: ${Math.min(
                  item.rate,
                  100
                )}%; background: ${progressColor};"></div>
              </div>
            </div>
            <div class="fa-ranking-stats">
              <div class="fa-ranking-rate ${rateClass}">${item.rate.toFixed(1)}%</div>
              <div class="fa-ranking-amount">${this.formatCurrency(item.collected, true)} / ${this.formatCurrency(
            item.expected,
            true
          )}</div>
            </div>
          </div>
        `;
        })
        .join('');

      // Bind click events to ranking items
      container.querySelectorAll('.fa-ranking-item').forEach(item => {
        item.addEventListener('click', () => {
          const className = item.dataset.class;
          this.showToast(`Viewing ${className} details...`, 'primary');
          // Could navigate to class details: window.location.href = `/school/fees/class/${className}`;
        });
      });
    }

    renderInsights() {
      const container = document.getElementById('fa-insights');
      if (!container || !this.currentData) return;

      const totals = this.calculateTotals(this.currentData);
      const insights = this.generateInsights(totals);

      container.innerHTML = insights
        .map(
          insight => `
        <div class="fa-insight">
          <div class="fa-insight-icon ${insight.variant}">
            <i class="bx ${insight.icon}"></i>
          </div>
          <div class="fa-insight-content">
            <div class="fa-insight-title">${insight.title}</div>
            <p class="fa-insight-desc">${insight.description}</p>
          </div>
        </div>
      `
        )
        .join('');
    }

    generateInsights(totals) {
      const insights = [];

      // Rate-based insight
      if (totals.rate >= 90) {
        insights.push({
          title: 'Excellent Performance',
          description: `${totals.rate}% collection rate exceeds targets. Outstanding work this term!`,
          variant: 'success',
          icon: 'bx-trophy'
        });
      } else if (totals.rate >= 70) {
        insights.push({
          title: 'Good Progress',
          description: `${totals.rate}% collected. ${(100 - totals.rate).toFixed(
            1
          )}% remaining to reach full collection.`,
          variant: 'primary',
          icon: 'bx-trending-up'
        });
      } else if (totals.rate >= 50) {
        insights.push({
          title: 'Needs Attention',
          description: `Collection at ${totals.rate}%. Consider follow-up communications to parents.`,
          variant: 'warning',
          icon: 'bx-error'
        });
      } else {
        insights.push({
          title: 'Critical: Low Collection',
          description: `Only ${totals.rate}% collected. Immediate action required for fee recovery.`,
          variant: 'danger',
          icon: 'bx-error-circle'
        });
      }

      // Outstanding amount insight
      if (totals.outstanding > 0) {
        const outstandingPercent = totals.expected ? ((totals.outstanding / totals.expected) * 100).toFixed(1) : 0;
        insights.push({
          title: `${this.formatCurrency(totals.outstanding, true)} Outstanding`,
          description: `${outstandingPercent}% of expected fees still pending collection across all classes.`,
          variant: outstandingPercent > 30 ? 'danger' : outstandingPercent > 15 ? 'warning' : 'primary',
          icon: 'bx-time-five'
        });
      }

      // Find struggling classes
      const lowPerformers = this.currentData.classes.filter((_, i) => {
        const rate = this.currentData.expected[i]
          ? ((this.currentData.collected[i] || 0) / this.currentData.expected[i]) * 100
          : 0;
        return rate < 50 && rate > 0;
      });

      if (lowPerformers.length > 0) {
        insights.push({
          title: `${lowPerformers.length} Classes Below 50%`,
          description: `${lowPerformers.slice(0, 3).join(', ')}${
            lowPerformers.length > 3 ? '...' : ''
          } need targeted follow-up.`,
          variant: 'warning',
          icon: 'bx-user-x'
        });
      }

      // Projection insight
      if (totals.rate > 0 && totals.rate < 100) {
        const daysRemaining = this.estimateDaysToComplete(totals.rate);
        if (daysRemaining !== null) {
          insights.push({
            title: 'Collection Projection',
            description: `At current pace, full collection estimated in ~${daysRemaining} days.`,
            variant: 'primary',
            icon: 'bx-calendar'
          });
        }
      }

      return insights.slice(0, 4);
    }

    estimateDaysToComplete(currentRate) {
      // Simple estimation based on assumed collection timeline
      // Assumes term is ~90 days and we're collecting linearly
      if (currentRate >= 95) return null;
      const remaining = 100 - currentRate;
      const dailyRate = currentRate / 30; // Assume 30 days elapsed
      if (dailyRate <= 0) return null;
      return Math.ceil(remaining / dailyRate);
    }

    // Utility methods
    calculateTotals(data) {
      const expected = data.expected.reduce((sum, val) => sum + (val || 0), 0);
      const collected = data.collected.reduce((sum, val) => sum + (val || 0), 0);
      const outstanding = data.balance ? data.balance.reduce((sum, val) => sum + (val || 0), 0) : expected - collected;
      const rate = expected ? parseFloat(((collected / expected) * 100).toFixed(1)) : 0;

      return { expected, collected, outstanding, rate };
    }

    formatCurrency(value, short = false) {
      if (!value && value !== 0) return 'UGX 0';

      if (short) {
        if (value >= 1000000000) return `UGX ${(value / 1000000000).toFixed(1)}B`;
        if (value >= 1000000) return `UGX ${(value / 1000000).toFixed(1)}M`;
        if (value >= 1000) return `UGX ${(value / 1000).toFixed(0)}K`;
      }

      return new Intl.NumberFormat('en-UG', {
        style: 'currency',
        currency: 'UGX',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
      }).format(value);
    }

    formatTooltip(params, data) {
      const dataIndex = params[0].dataIndex;
      const className = data.classes[dataIndex];

      let html = `<div style="font-weight: 600; margin-bottom: 8px;">${className}</div>`;

      params.forEach(param => {
        const dotColor =
          param.seriesName === 'Expected'
            ? this.tokens.colors.primary
            : param.seriesName === 'Collected'
            ? this.tokens.colors.success
            : this.tokens.colors.danger;
        html += `
          <div style="display: flex; justify-content: space-between; align-items: center; margin: 4px 0; min-width: 180px;">
            <span style="display: flex; align-items: center; gap: 6px;">
              <span style="width: 8px; height: 8px; border-radius: 2px; background: ${dotColor};"></span>
              ${param.seriesName}
            </span>
            <span style="font-weight: 600;">${this.formatCurrency(param.value)}</span>
          </div>
        `;
      });

      // Add rate
      const rate =
        data.rates?.[dataIndex] ||
        (data.expected[dataIndex] ? ((data.collected[dataIndex] || 0) / data.expected[dataIndex]) * 100 : 0);
      const rateColor = this.getRateColor(rate);

      html += `
        <div style="border-top: 1px solid var(--fa-border); margin-top: 8px; padding-top: 8px; display: flex; justify-content: space-between;">
          <span>Collection Rate</span>
          <span style="font-weight: 700; color: ${rateColor};">${rate.toFixed(1)}%</span>
        </div>
      `;

      return html;
    }

    getRateVariant(rate) {
      if (rate >= 85) return 'success';
      if (rate >= 60) return 'warning';
      return 'danger';
    }

    getRateColor(rate) {
      if (rate >= 85) return this.tokens.colors.success;
      if (rate >= 60) return this.tokens.colors.warning;
      return this.tokens.colors.danger;
    }

    handleClassClick(dataIndex, data) {
      const className = data.classes[dataIndex];
      this.selectedClass = className;
      this.showToast(`Selected: ${className}`, 'primary');
      // Could open a modal or navigate to class details
    }

    setLoadingState(loading) {
      const status = document.getElementById('fa-status');
      if (loading) {
        status?.classList.add('loading');
        this.updateStatus('Loading...');
      } else {
        status?.classList.remove('loading');
      }
    }

    updateStatus(text) {
      const statusText = document.getElementById('fa-status-text');
      if (statusText) statusText.textContent = text;
    }

    showToast(message, type = 'primary') {
      const container = document.getElementById('fa-toasts');
      if (!container) return;

      const toast = document.createElement('div');
      toast.className = 'fa-toast';

      const iconMap = {
        success: 'bx-check-circle',
        danger: 'bx-error-circle',
        warning: 'bx-error',
        primary: 'bx-info-circle'
      };

      toast.innerHTML = `
        <i class="bx ${iconMap[type] || iconMap.primary} fa-toast-icon ${type}"></i>
        <span class="fa-toast-message">${message}</span>
        <button class="fa-toast-close"><i class="bx bx-x"></i></button>
      `;

      container.appendChild(toast);

      // Close button
      toast.querySelector('.fa-toast-close').addEventListener('click', () => {
        toast.remove();
      });

      // Auto remove
      setTimeout(
        () => {
          toast.style.opacity = '0';
          toast.style.transform = 'translateX(1rem)';
          setTimeout(() => toast.remove(), 300);
        },
        type === 'danger' ? 5000 : 3000
      );
    }

    exportData() {
      if (!this.currentData) {
        this.showToast('No data to export', 'warning');
        return;
      }

      try {
        const csv = this.generateCSV();
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `fees-report-${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        URL.revokeObjectURL(url);

        this.showToast('Report exported successfully', 'success');
      } catch (error) {
        console.error('[FeesChart] Export error:', error);
        this.showToast('Export failed', 'danger');
      }
    }

    generateCSV() {
      const data = this.currentData;
      const headers = ['Class', 'Expected', 'Collected', 'Outstanding', 'Collection Rate'];
      const rows = [headers];

      data.classes.forEach((name, i) => {
        const expected = data.expected[i] || 0;
        const collected = data.collected[i] || 0;
        const outstanding = data.balance?.[i] || expected - collected;
        const rate = expected ? ((collected / expected) * 100).toFixed(2) : '0';

        rows.push([`"${name}"`, expected, collected, outstanding, `${rate}%`]);
      });

      // Add totals row
      const totals = this.calculateTotals(data);
      rows.push(['"TOTAL"', totals.expected, totals.collected, totals.outstanding, `${totals.rate}%`]);

      return rows.map(row => row.join(',')).join('\n');
    }

    getDataFromAttributes() {
      const container = this.chartContainer;
      if (!container?.dataset) return null;

      try {
        const classes = container.dataset.classes?.split(',').filter(c => c?.trim()) || [];
        const expected = JSON.parse(container.dataset.expected || '[]').map(Number);
        const collected = JSON.parse(container.dataset.collected || '[]').map(Number);

        return {
          classes,
          expected,
          collected,
          balance: expected.map((exp, i) => exp - (collected[i] || 0))
        };
      } catch {
        return null;
      }
    }

    isValidData(data) {
      return (
        data?.classes?.length > 0 &&
        data.expected?.length === data.classes.length &&
        data.collected?.length === data.classes.length
      );
    }

    startAutoRefresh() {
      if (!this.autoRefreshInterval) return;

      this.autoRefreshTimer = setInterval(() => {
        if (!document.hidden) {
          this.fetchData().catch(() => {});
        }
      }, this.autoRefreshInterval);
    }

    destroy() {
      if (this.chart) {
        this.chart.dispose();
        this.chart = null;
      }

      if (this.resizeObserver) {
        this.resizeObserver.disconnect();
      }

      if (this.autoRefreshTimer) {
        clearInterval(this.autoRefreshTimer);
      }
    }
  }

  // Initialize
  const chartContainer = document.getElementById('fees-comparison-chart');
  if (chartContainer) {
    try {
      const dashboard = new FeesAnalyticsDashboard({
        chartId: 'fees-comparison-chart',
        autoRefreshInterval: 5 * 60 * 1000
      });

      window.feesAnalyticsDashboard = dashboard;

      window.addEventListener('beforeunload', () => {
        dashboard.destroy();
      });
    } catch (error) {
      console.error('[FeesChart] Initialization failed:', error);
      chartContainer.innerHTML = `
        <div class="alert alert-danger">
          <i class="bx bx-error-circle"></i>
          Failed to initialize fee analytics. Please refresh the page.
        </div>
      `;
    }
  }
});
