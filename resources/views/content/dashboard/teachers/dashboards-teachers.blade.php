@extends('layouts/contentNavbarLayout')

@section('title', 'Dashboard - AnalyticsController')

@section('vendor-style')
  <link rel="stylesheet" href="{{asset('assets/vendor/libs/apex-charts/apex-charts.css')}}">
@endsection

@section('vendor-script')
  <script src="{{asset('assets/vendor/libs/apex-charts/apexcharts.js')}}"></script>
@endsection

@section('page-script')
  <script src="{{asset('assets/js/dashboards-analytics.js')}}"></script>
@endsection

@section('content')

  <div class="content-wrapper">

    <!-- Content -->
    <div class="container-xxl flex-grow-1 container-p-y">

      <!-- Hour chart  -->
      <div class="card bg-transparent shadow-none my-6 border-0">
        <div class="card-body row p-0 pb-6 g-6">
          <div class="col-12 col-lg-8 card-separator">
            <h5 class="mb-2">Welcome back,<span class="h4"> Felecia 👋🏻</span></h5>
            <div class="col-12 col-lg-5">
              <p>Your progress this week is Awesome. let's keep it up and get a lot of points reward !</p>
            </div>
            <div class="d-flex justify-content-between flex-wrap gap-4 me-12">
              <div class="d-flex align-items-center gap-4 me-6 me-sm-0">
                <div class="avatar avatar-lg">
                  <div class="avatar-initial bg-label-primary rounded">
                    <div>
                      <img
                        src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/svg/icons/laptop.svg"
                        alt="paypal" class="img-fluid">
                    </div>
                  </div>
                </div>
                <div class="content-right">
                  <p class="mb-0 fw-medium">Hours Spent</p>
                  <h4 class="text-primary mb-0">34h</h4>
                </div>
              </div>
              <div class="d-flex align-items-center gap-4">
                <div class="avatar avatar-lg">
                  <div class="avatar-initial bg-label-info rounded">
                    <div>
                      <img
                        src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/svg/icons/lightbulb.svg"
                        alt="Lightbulb" class="img-fluid">
                    </div>
                  </div>
                </div>
                <div class="content-right">
                  <p class="mb-0 fw-medium">Test Results</p>
                  <h4 class="text-info mb-0">82%</h4>
                </div>
              </div>
              <div class="d-flex align-items-center gap-4">
                <div class="avatar avatar-lg">
                  <div class="avatar-initial bg-label-warning rounded">
                    <div>
                      <img
                        src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/svg/icons/check.svg"
                        alt="Check" class="img-fluid">
                    </div>
                  </div>
                </div>
                <div class="content-right">
                  <p class="mb-0 fw-medium">Course Completed </p>
                  <h4 class="text-warning mb-0">14</h4>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-4 ps-md-4 ps-lg-6">
            <div class="d-flex justify-content-between align-items-center" style="position: relative;">
              <div>
                <div>
                  <h5 class="mb-1">Time Spendings</h5>
                  <p class="mb-9">Weekly report</p>
                </div>
                <div class="time-spending-chart">
                  <h4 class="mb-2">231<span class="text-body">h</span> 14<span class="text-body">m</span></h4>
                  <span class="badge bg-label-success">+18.4%</span>
                </div>
              </div>
              <div id="leadsReportChart" style="min-height: 152.8px;">
                <div id="apexchartsq06uvyvy" class="apexcharts-canvas apexchartsq06uvyvy apexcharts-theme-light"
                     style="width: 150px; height: 152.8px;">
                  <svg id="SvgjsSvg1426" width="150" height="152.79999999999998" xmlns="http://www.w3.org/2000/svg"
                       version="1.1"
                       class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                       style="background: transparent;">
                    <g id="SvgjsG1428" class="apexcharts-inner apexcharts-graphical" transform="translate(3, 0)">
                      <defs id="SvgjsDefs1427">
                        <clipPath id="gridRectMaskq06uvyvy">
                          <rect id="SvgjsRect1430" width="150" height="168" x="-2" y="0" rx="0" ry="0" opacity="1"
                                stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                        </clipPath>
                        <clipPath id="forecastMaskq06uvyvy"></clipPath>
                        <clipPath id="nonForecastMaskq06uvyvy"></clipPath>
                        <clipPath id="gridRectMarkerMaskq06uvyvy">
                          <rect id="SvgjsRect1431" width="150" height="172" x="-2" y="-2" rx="0" ry="0" opacity="1"
                                stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                        </clipPath>
                      </defs>
                      <g id="SvgjsG1432" class="apexcharts-pie">
                        <g id="SvgjsG1433" transform="translate(0, 0) scale(1)">
                          <circle id="SvgjsCircle1434" r="47.05365853658536" cx="73" cy="73"
                                  fill="transparent"></circle>
                          <g id="SvgjsG1435" class="apexcharts-slices">
                            <g id="SvgjsG1436" class="apexcharts-series apexcharts-pie-series" seriesName="36h" rel="1"
                               data:realIndex="0">
                              <path id="SvgjsPath1437"
                                    d="M 73 5.7804878048780495 A 67.21951219512195 67.21951219512195 0 0 1 129.19050295799423 36.107044072373505 L 112.33335207059596 47.174930850661454 A 47.05365853658536 47.05365853658536 0 0 0 73 25.94634146341464 L 73 5.7804878048780495 z"
                                    fill="rgba(90,177,44,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-0" index="0" j="0"
                                    data:angle="56.71232876712329" data:startAngle="0" data:strokeWidth="0"
                                    data:value="23"
                                    data:pathOrig="M 73 5.7804878048780495 A 67.21951219512195 67.21951219512195 0 0 1 129.19050295799423 36.107044072373505 L 112.33335207059596 47.174930850661454 A 47.05365853658536 47.05365853658536 0 0 0 73 25.94634146341464 L 73 5.7804878048780495 z"></path>
                            </g>
                            <g id="SvgjsG1438" class="apexcharts-series apexcharts-pie-series" seriesName="56h" rel="2"
                               data:realIndex="1">
                              <path id="SvgjsPath1439"
                                    d="M 129.19050295799423 36.107044072373505 A 67.21951219512195 67.21951219512195 0 0 1 113.4408760548265 126.69355979694687 L 101.30861323837854 110.5854918578628 A 47.05365853658536 47.05365853658536 0 0 0 112.33335207059596 47.174930850661454 L 129.19050295799423 36.107044072373505 z"
                                    fill="rgba(102,199,50,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-1" index="0" j="1"
                                    data:angle="86.30136986301369" data:startAngle="56.71232876712329"
                                    data:strokeWidth="0" data:value="35"
                                    data:pathOrig="M 129.19050295799423 36.107044072373505 A 67.21951219512195 67.21951219512195 0 0 1 113.4408760548265 126.69355979694687 L 101.30861323837854 110.5854918578628 A 47.05365853658536 47.05365853658536 0 0 0 112.33335207059596 47.174930850661454 L 129.19050295799423 36.107044072373505 z"></path>
                            </g>
                            <g id="SvgjsG1440" class="apexcharts-series apexcharts-pie-series" seriesName="16h" rel="3"
                               data:realIndex="2">
                              <path id="SvgjsPath1441"
                                    d="M 113.4408760548265 126.69355979694687 A 67.21951219512195 67.21951219512195 0 0 1 87.35277177931896 138.66932892911984 L 83.04694024552327 118.96853025038388 A 47.05365853658536 47.05365853658536 0 0 0 101.30861323837854 110.5854918578628 L 113.4408760548265 126.69355979694687 z"
                                    fill="rgba(113,221,55,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-2" index="0" j="2"
                                    data:angle="24.657534246575352" data:startAngle="143.013698630137"
                                    data:strokeWidth="0" data:value="10"
                                    data:pathOrig="M 113.4408760548265 126.69355979694687 A 67.21951219512195 67.21951219512195 0 0 1 87.35277177931896 138.66932892911984 L 83.04694024552327 118.96853025038388 A 47.05365853658536 47.05365853658536 0 0 0 101.30861323837854 110.5854918578628 L 113.4408760548265 126.69355979694687 z"></path>
                            </g>
                            <g id="SvgjsG1442" class="apexcharts-series apexcharts-pie-series" seriesName="32h" rel="4"
                               data:realIndex="3">
                              <path id="SvgjsPath1443"
                                    d="M 87.35277177931896 138.66932892911984 A 67.21951219512195 67.21951219512195 0 0 1 32.55912394517351 126.69355979694689 L 44.69138676162146 110.58549185786282 A 47.05365853658536 47.05365853658536 0 0 0 83.04694024552327 118.96853025038388 L 87.35277177931896 138.66932892911984 z"
                                    fill="rgba(141,228,95,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-3" index="0" j="3"
                                    data:angle="49.315068493150676" data:startAngle="167.67123287671234"
                                    data:strokeWidth="0" data:value="20"
                                    data:pathOrig="M 87.35277177931896 138.66932892911984 A 67.21951219512195 67.21951219512195 0 0 1 32.55912394517351 126.69355979694689 L 44.69138676162146 110.58549185786282 A 47.05365853658536 47.05365853658536 0 0 0 83.04694024552327 118.96853025038388 L 87.35277177931896 138.66932892911984 z"></path>
                            </g>
                            <g id="SvgjsG1444" class="apexcharts-series apexcharts-pie-series" seriesName="56h" rel="5"
                               data:realIndex="4">
                              <path id="SvgjsPath1445"
                                    d="M 32.55912394517351 126.69355979694689 A 67.21951219512195 67.21951219512195 0 0 1 16.809497042005773 36.10704407237351 L 33.66664792940404 47.17493085066146 A 47.05365853658536 47.05365853658536 0 0 0 44.69138676162146 110.58549185786282 L 32.55912394517351 126.69355979694689 z"
                                    fill="rgba(170,235,135,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-4" index="0" j="4"
                                    data:angle="86.30136986301372" data:startAngle="216.986301369863"
                                    data:strokeWidth="0" data:value="35"
                                    data:pathOrig="M 32.55912394517351 126.69355979694689 A 67.21951219512195 67.21951219512195 0 0 1 16.809497042005773 36.10704407237351 L 33.66664792940404 47.17493085066146 A 47.05365853658536 47.05365853658536 0 0 0 44.69138676162146 110.58549185786282 L 32.55912394517351 126.69355979694689 z"></path>
                            </g>
                            <g id="SvgjsG1446" class="apexcharts-series apexcharts-pie-series" seriesName="16h" rel="6"
                               data:realIndex="5">
                              <path id="SvgjsPath1447"
                                    d="M 16.809497042005773 36.10704407237351 A 67.21951219512195 67.21951219512195 0 0 1 72.98826798196566 5.780488828689755 L 72.99178758737597 25.946342180082837 A 47.05365853658536 47.05365853658536 0 0 0 33.66664792940404 47.17493085066146 L 16.809497042005773 36.10704407237351 z"
                                    fill="rgba(198,241,175,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="butt"
                                    stroke-width="0" stroke-dasharray="0"
                                    class="apexcharts-pie-area apexcharts-donut-slice-5" index="0" j="5"
                                    data:angle="56.71232876712327" data:startAngle="303.28767123287673"
                                    data:strokeWidth="0" data:value="23"
                                    data:pathOrig="M 16.809497042005773 36.10704407237351 A 67.21951219512195 67.21951219512195 0 0 1 72.98826798196566 5.780488828689755 L 72.99178758737597 25.946342180082837 A 47.05365853658536 47.05365853658536 0 0 0 33.66664792940404 47.17493085066146 L 16.809497042005773 36.10704407237351 z"></path>
                            </g>
                          </g>
                        </g>
                        <g id="SvgjsG1448" class="apexcharts-datalabels-group" transform="translate(0, 0) scale(1)"
                           style="opacity: 1;">
                          <text id="SvgjsText1449" font-family="Helvetica, Arial, sans-serif" x="73" y="93"
                                text-anchor="middle" dominant-baseline="auto" font-size=".9375rem" font-weight="400"
                                fill="#a7acb2" class="apexcharts-text apexcharts-datalabel-label"
                                style="font-family: Helvetica, Arial, sans-serif; fill: rgb(167, 172, 178);">Total
                          </text>
                          <text id="SvgjsText1450" font-family="Public Sans" x="73" y="69" text-anchor="middle"
                                dominant-baseline="auto" font-size="1.125rem" font-weight="500" fill="#384551"
                                class="apexcharts-text apexcharts-datalabel-value"
                                style="font-family: &quot;Public Sans&quot;;">231h
                          </text>
                        </g>
                      </g>
                      <line id="SvgjsLine1451" x1="0" y1="0" x2="146" y2="0" stroke="#b6b6b6" stroke-dasharray="0"
                            stroke-width="1" stroke-linecap="butt" class="apexcharts-ycrosshairs"></line>
                      <line id="SvgjsLine1452" x1="0" y1="0" x2="146" y2="0" stroke-dasharray="0" stroke-width="0"
                            stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                    </g>
                    <g id="SvgjsG1429" class="apexcharts-annotations"></g>
                  </svg>
                  <div class="apexcharts-legend"></div>
                  <div class="apexcharts-tooltip apexcharts-theme-false" style="left: 74.8516px; top: 34.5938px;">
                    <div class="apexcharts-tooltip-series-group apexcharts-active"
                         style="order: 1; display: flex; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                    <div class="apexcharts-tooltip-series-group"
                         style="order: 2; display: none; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                    <div class="apexcharts-tooltip-series-group"
                         style="order: 3; display: none; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                    <div class="apexcharts-tooltip-series-group"
                         style="order: 4; display: none; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                    <div class="apexcharts-tooltip-series-group"
                         style="order: 5; display: none; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                    <div class="apexcharts-tooltip-series-group"
                         style="order: 6; display: none; background-color: rgb(102, 199, 50);"><span
                        class="apexcharts-tooltip-marker"
                        style="background-color: rgb(102, 199, 50); display: none;"></span>
                      <div class="apexcharts-tooltip-text"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                        <div class="apexcharts-tooltip-y-group"><span
                            class="apexcharts-tooltip-text-y-label">56h: </span><span
                            class="apexcharts-tooltip-text-y-value">35</span></div>
                        <div class="apexcharts-tooltip-goals-group"><span
                            class="apexcharts-tooltip-text-goals-label"></span><span
                            class="apexcharts-tooltip-text-goals-value"></span></div>
                        <div class="apexcharts-tooltip-z-group"><span
                            class="apexcharts-tooltip-text-z-label"></span><span
                            class="apexcharts-tooltip-text-z-value"></span></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="resize-triggers">
                <div class="expand-trigger">
                  <div style="width: 318px; height: 160px;"></div>
                </div>
                <div class="contract-trigger"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- Hour chart End  -->

      <!-- Topic and Instructors -->
      <div class="row mb-6 g-6">
        <div class="col-12 col-xl-8">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="card-title m-0 me-2">Topic you are interested in</h5>
              <div class="dropdown">
                <button class="btn p-0" type="button" id="topic" data-bs-toggle="dropdown" aria-haspopup="true"
                        aria-expanded="false">
                  <i class="bx bx-dots-vertical-rounded bx-lg text-muted"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="topic">
                  <a class="dropdown-item" href="javascript:void(0);">Highest Views</a>
                  <a class="dropdown-item" href="javascript:void(0);">See All</a>
                </div>
              </div>
            </div>
            <div class="card-body row g-3">
              <div class="col-md-8" style="position: relative;">
                <div id="horizontalBarChart" style="min-height: 315px;">
                  <div id="apexchartsym5kg37y" class="apexcharts-canvas apexchartsym5kg37y apexcharts-theme-light"
                       style="width: 419px; height: 300px;">
                    <svg id="SvgjsSvg1453" width="419" height="300" xmlns="http://www.w3.org/2000/svg" version="1.1"
                         class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                         style="background: transparent;">
                      <g id="SvgjsG1455" class="apexcharts-inner apexcharts-graphical"
                         transform="translate(32.296875, -5)">
                        <defs id="SvgjsDefs1454">
                          <linearGradient id="SvgjsLinearGradient1459" x1="0" y1="0" x2="0" y2="1">
                            <stop id="SvgjsStop1460" stop-opacity="0.4" stop-color="rgba(216,227,240,0.4)"
                                  offset="0"></stop>
                            <stop id="SvgjsStop1461" stop-opacity="0.5" stop-color="rgba(190,209,230,0.5)"
                                  offset="1"></stop>
                            <stop id="SvgjsStop1462" stop-opacity="0.5" stop-color="rgba(190,209,230,0.5)"
                                  offset="1"></stop>
                          </linearGradient>
                          <clipPath id="gridRectMaskym5kg37y">
                            <rect id="SvgjsRect1464" width="366.47314453125" height="277.73" x="-2" y="0" rx="0" ry="0"
                                  opacity="1" stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                          </clipPath>
                          <clipPath id="forecastMaskym5kg37y"></clipPath>
                          <clipPath id="nonForecastMaskym5kg37y"></clipPath>
                          <clipPath id="gridRectMarkerMaskym5kg37y">
                            <rect id="SvgjsRect1465" width="366.47314453125" height="281.73" x="-2" y="-2" rx="0" ry="0"
                                  opacity="1" stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                          </clipPath>
                        </defs>
                        <rect id="SvgjsRect1463" width="0" height="277.73" x="0" y="0" rx="0" ry="0" opacity="1"
                              stroke-width="0" stroke-dasharray="3" fill="url(#SvgjsLinearGradient1459)"
                              class="apexcharts-xcrosshairs" y2="277.73" filter="none" fill-opacity="0.9"></rect>
                        <g id="SvgjsG1526" class="apexcharts-yaxis apexcharts-xaxis-inversed" rel="0">
                          <g id="SvgjsG1527" class="apexcharts-yaxis-texts-g apexcharts-xaxis-inversed-texts-g"
                             transform="translate(0, 0)">
                            <text id="SvgjsText1528" font-family="Public Sans" x="-15" y="25.24818181818182"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1529">6</tspan>
                              <title>6</title></text>
                            <text id="SvgjsText1530" font-family="Public Sans" x="-15" y="71.53651515151515"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1531">5</tspan>
                              <title>5</title></text>
                            <text id="SvgjsText1532" font-family="Public Sans" x="-15" y="117.82484848484847"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1533">4</tspan>
                              <title>4</title></text>
                            <text id="SvgjsText1534" font-family="Public Sans" x="-15" y="164.1131818181818"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1535">3</tspan>
                              <title>3</title></text>
                            <text id="SvgjsText1536" font-family="Public Sans" x="-15" y="210.40151515151513"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1537">2</tspan>
                              <title>2</title></text>
                            <text id="SvgjsText1538" font-family="Public Sans" x="-15" y="256.6898484848485"
                                  text-anchor="end" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-yaxis-label "
                                  style="font-family: &quot;Public Sans&quot;;">
                              <tspan id="SvgjsTspan1539">1</tspan>
                              <title>1</title></text>
                          </g>
                        </g>
                        <g id="SvgjsG1506" class="apexcharts-xaxis apexcharts-yaxis-inversed">
                          <g id="SvgjsG1507" class="apexcharts-xaxis-texts-g"
                             transform="translate(0, -8.666666666666666)">
                            <text id="SvgjsText1508" font-family="Helvetica, Arial, sans-serif" x="362.47314453125"
                                  y="307.73" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                  font-weight="400" fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1510">35%</tspan>
                              <title>35%</title></text>
                            <text id="SvgjsText1511" font-family="Helvetica, Arial, sans-serif" x="289.878515625"
                                  y="307.73" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                  font-weight="400" fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1513">28%</tspan>
                              <title>28%</title></text>
                            <text id="SvgjsText1514" font-family="Helvetica, Arial, sans-serif" x="217.28388671875"
                                  y="307.73" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                  font-weight="400" fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1516">21%</tspan>
                              <title>21%</title></text>
                            <text id="SvgjsText1517" font-family="Helvetica, Arial, sans-serif" x="144.68925781250002"
                                  y="307.73" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                  font-weight="400" fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1519">14%</tspan>
                              <title>14%</title></text>
                            <text id="SvgjsText1520" font-family="Helvetica, Arial, sans-serif" x="72.09462890625002"
                                  y="307.73" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                  font-weight="400" fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1522">7%</tspan>
                              <title>7%</title></text>
                            <text id="SvgjsText1523" font-family="Helvetica, Arial, sans-serif" x="-0.5" y="307.73"
                                  text-anchor="middle" dominant-baseline="auto" font-size="13px" font-weight="400"
                                  fill="#a7acb2" class="apexcharts-text apexcharts-xaxis-label "
                                  style="font-family: Helvetica, Arial, sans-serif;">
                              <tspan id="SvgjsTspan1525">0%</tspan>
                              <title>0%</title></text>
                          </g>
                        </g>
                        <g id="SvgjsG1540" class="apexcharts-grid">
                          <g id="SvgjsG1541" class="apexcharts-gridlines-horizontal"></g>
                          <g id="SvgjsG1542" class="apexcharts-gridlines-vertical">
                            <line id="SvgjsLine1543" x1="0" y1="0" x2="0" y2="277.73" stroke="#e4e6e8"
                                  stroke-dasharray="10" stroke-linecap="butt" class="apexcharts-gridline"></line>
                            <line id="SvgjsLine1544" x1="72.79462890625" y1="0" x2="72.79462890625" y2="277.73"
                                  stroke="#e4e6e8" stroke-dasharray="10" stroke-linecap="butt"
                                  class="apexcharts-gridline"></line>
                            <line id="SvgjsLine1545" x1="145.58925781250002" y1="0" x2="145.58925781250002" y2="277.73"
                                  stroke="#e4e6e8" stroke-dasharray="10" stroke-linecap="butt"
                                  class="apexcharts-gridline"></line>
                            <line id="SvgjsLine1546" x1="218.38388671875003" y1="0" x2="218.38388671875003" y2="277.73"
                                  stroke="#e4e6e8" stroke-dasharray="10" stroke-linecap="butt"
                                  class="apexcharts-gridline"></line>
                            <line id="SvgjsLine1547" x1="291.17851562500005" y1="0" x2="291.17851562500005" y2="277.73"
                                  stroke="#e4e6e8" stroke-dasharray="10" stroke-linecap="butt"
                                  class="apexcharts-gridline"></line>
                            <line id="SvgjsLine1548" x1="363.97314453125006" y1="0" x2="363.97314453125006" y2="277.73"
                                  stroke="#e4e6e8" stroke-dasharray="10" stroke-linecap="butt"
                                  class="apexcharts-gridline"></line>
                          </g>
                          <line id="SvgjsLine1550" x1="0" y1="277.73" x2="362.47314453125" y2="277.73"
                                stroke="transparent" stroke-dasharray="0" stroke-linecap="butt"></line>
                          <line id="SvgjsLine1549" x1="0" y1="1" x2="0" y2="277.73" stroke="transparent"
                                stroke-dasharray="0" stroke-linecap="butt"></line>
                        </g>
                        <g id="SvgjsG1466" class="apexcharts-bar-series apexcharts-plot-series">
                          <g id="SvgjsG1467" class="apexcharts-series" rel="1" seriesName="seriesx1" data:realIndex="0">
                            <path id="SvgjsPath1471"
                                  d="M 0.1 6.943249999999999L 355.57314453125 6.943249999999999Q 362.57314453125 6.943249999999999 362.57314453125 13.943249999999999L 362.57314453125 32.345083333333335Q 362.57314453125 39.345083333333335 355.57314453125 39.345083333333335L 355.57314453125 39.345083333333335L 0.1 39.345083333333335L 0.1 39.345083333333335Q 0.1 39.345083333333335 0.1 39.345083333333335L 0.1 6.943249999999999Q 0.1 6.943249999999999 0.1 6.943249999999999z"
                                  fill="rgba(105,108,255,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 6.943249999999999L 355.57314453125 6.943249999999999Q 362.57314453125 6.943249999999999 362.57314453125 13.943249999999999L 362.57314453125 32.345083333333335Q 362.57314453125 39.345083333333335 355.57314453125 39.345083333333335L 355.57314453125 39.345083333333335L 0.1 39.345083333333335L 0.1 39.345083333333335Q 0.1 39.345083333333335 0.1 39.345083333333335L 0.1 6.943249999999999Q 0.1 6.943249999999999 0.1 6.943249999999999z"
                                  pathFrom="M 0.1 6.943249999999999L 0.1 6.943249999999999L 0.1 39.345083333333335L 0.1 39.345083333333335L 0.1 39.345083333333335L 0.1 39.345083333333335L 0.1 39.345083333333335L 0.1 6.943249999999999"
                                  cy="53.23158333333333" cx="362.57314453125" j="0" val="35"
                                  barHeight="32.401833333333336" barWidth="362.47314453125"></path>
                            <path id="SvgjsPath1477"
                                  d="M 0.1 53.23158333333333L 200.2275111607143 53.23158333333333Q 207.2275111607143 53.23158333333333 207.2275111607143 60.23158333333333L 207.2275111607143 78.63341666666668Q 207.2275111607143 85.63341666666668 200.2275111607143 85.63341666666668L 200.2275111607143 85.63341666666668L 0.1 85.63341666666668L 0.1 85.63341666666668Q 0.1 85.63341666666668 0.1 85.63341666666668L 0.1 53.23158333333333Q 0.1 53.23158333333333 0.1 53.23158333333333z"
                                  fill="rgba(3,195,236,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 53.23158333333333L 200.2275111607143 53.23158333333333Q 207.2275111607143 53.23158333333333 207.2275111607143 60.23158333333333L 207.2275111607143 78.63341666666668Q 207.2275111607143 85.63341666666668 200.2275111607143 85.63341666666668L 200.2275111607143 85.63341666666668L 0.1 85.63341666666668L 0.1 85.63341666666668Q 0.1 85.63341666666668 0.1 85.63341666666668L 0.1 53.23158333333333Q 0.1 53.23158333333333 0.1 53.23158333333333z"
                                  pathFrom="M 0.1 53.23158333333333L 0.1 53.23158333333333L 0.1 85.63341666666668L 0.1 85.63341666666668L 0.1 85.63341666666668L 0.1 85.63341666666668L 0.1 85.63341666666668L 0.1 53.23158333333333"
                                  cy="99.51991666666666" cx="207.2275111607143" j="1" val="20"
                                  barHeight="32.401833333333336" barWidth="207.1275111607143"></path>
                            <path id="SvgjsPath1483"
                                  d="M 0.1 99.51991666666666L 138.0892578125 99.51991666666666Q 145.0892578125 99.51991666666666 145.0892578125 106.51991666666666L 145.0892578125 124.92175Q 145.0892578125 131.92175 138.0892578125 131.92175L 138.0892578125 131.92175L 0.1 131.92175L 0.1 131.92175Q 0.1 131.92175 0.1 131.92175L 0.1 99.51991666666666Q 0.1 99.51991666666666 0.1 99.51991666666666z"
                                  fill="rgba(113,221,55,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 99.51991666666666L 138.0892578125 99.51991666666666Q 145.0892578125 99.51991666666666 145.0892578125 106.51991666666666L 145.0892578125 124.92175Q 145.0892578125 131.92175 138.0892578125 131.92175L 138.0892578125 131.92175L 0.1 131.92175L 0.1 131.92175Q 0.1 131.92175 0.1 131.92175L 0.1 99.51991666666666Q 0.1 99.51991666666666 0.1 99.51991666666666z"
                                  pathFrom="M 0.1 99.51991666666666L 0.1 99.51991666666666L 0.1 131.92175L 0.1 131.92175L 0.1 131.92175L 0.1 131.92175L 0.1 131.92175L 0.1 99.51991666666666"
                                  cy="145.80825" cx="145.0892578125" j="2" val="14" barHeight="32.401833333333336"
                                  barWidth="144.9892578125"></path>
                            <path id="SvgjsPath1489"
                                  d="M 0.1 145.80825L 117.37650669642858 145.80825Q 124.37650669642858 145.80825 124.37650669642858 152.80825L 124.37650669642858 171.21008333333333Q 124.37650669642858 178.21008333333333 117.37650669642858 178.21008333333333L 117.37650669642858 178.21008333333333L 0.1 178.21008333333333L 0.1 178.21008333333333Q 0.1 178.21008333333333 0.1 178.21008333333333L 0.1 145.80825Q 0.1 145.80825 0.1 145.80825z"
                                  fill="rgba(133,146,163,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 145.80825L 117.37650669642858 145.80825Q 124.37650669642858 145.80825 124.37650669642858 152.80825L 124.37650669642858 171.21008333333333Q 124.37650669642858 178.21008333333333 117.37650669642858 178.21008333333333L 117.37650669642858 178.21008333333333L 0.1 178.21008333333333L 0.1 178.21008333333333Q 0.1 178.21008333333333 0.1 178.21008333333333L 0.1 145.80825Q 0.1 145.80825 0.1 145.80825z"
                                  pathFrom="M 0.1 145.80825L 0.1 145.80825L 0.1 178.21008333333333L 0.1 178.21008333333333L 0.1 178.21008333333333L 0.1 178.21008333333333L 0.1 178.21008333333333L 0.1 145.80825"
                                  cy="192.0965833333333" cx="124.37650669642858" j="3" val="12"
                                  barHeight="32.401833333333336" barWidth="124.27650669642858"></path>
                            <path id="SvgjsPath1495"
                                  d="M 0.1 192.0965833333333L 96.66375558035715 192.0965833333333Q 103.66375558035715 192.0965833333333 103.66375558035715 199.0965833333333L 103.66375558035715 217.49841666666666Q 103.66375558035715 224.49841666666666 96.66375558035715 224.49841666666666L 96.66375558035715 224.49841666666666L 0.1 224.49841666666666L 0.1 224.49841666666666Q 0.1 224.49841666666666 0.1 224.49841666666666L 0.1 192.0965833333333Q 0.1 192.0965833333333 0.1 192.0965833333333z"
                                  fill="rgba(255,62,29,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 192.0965833333333L 96.66375558035715 192.0965833333333Q 103.66375558035715 192.0965833333333 103.66375558035715 199.0965833333333L 103.66375558035715 217.49841666666666Q 103.66375558035715 224.49841666666666 96.66375558035715 224.49841666666666L 96.66375558035715 224.49841666666666L 0.1 224.49841666666666L 0.1 224.49841666666666Q 0.1 224.49841666666666 0.1 224.49841666666666L 0.1 192.0965833333333Q 0.1 192.0965833333333 0.1 192.0965833333333z"
                                  pathFrom="M 0.1 192.0965833333333L 0.1 192.0965833333333L 0.1 224.49841666666666L 0.1 224.49841666666666L 0.1 224.49841666666666L 0.1 224.49841666666666L 0.1 224.49841666666666L 0.1 192.0965833333333"
                                  cy="238.38491666666664" cx="103.66375558035715" j="4" val="10"
                                  barHeight="32.401833333333336" barWidth="103.56375558035715"></path>
                            <path id="SvgjsPath1501"
                                  d="M 0.1 238.38491666666664L 86.30738002232142 238.38491666666664Q 93.30738002232142 238.38491666666664 93.30738002232142 245.38491666666664L 93.30738002232142 263.78675Q 93.30738002232142 270.78675 86.30738002232142 270.78675L 86.30738002232142 270.78675L 0.1 270.78675L 0.1 270.78675Q 0.1 270.78675 0.1 270.78675L 0.1 238.38491666666664Q 0.1 238.38491666666664 0.1 238.38491666666664z"
                                  fill="rgba(255,171,0,1)" fill-opacity="1" stroke-opacity="1" stroke-linecap="round"
                                  stroke-width="0" stroke-dasharray="0" class="apexcharts-bar-area" index="0"
                                  clip-path="url(#gridRectMaskym5kg37y)"
                                  pathTo="M 0.1 238.38491666666664L 86.30738002232142 238.38491666666664Q 93.30738002232142 238.38491666666664 93.30738002232142 245.38491666666664L 93.30738002232142 263.78675Q 93.30738002232142 270.78675 86.30738002232142 270.78675L 86.30738002232142 270.78675L 0.1 270.78675L 0.1 270.78675Q 0.1 270.78675 0.1 270.78675L 0.1 238.38491666666664Q 0.1 238.38491666666664 0.1 238.38491666666664z"
                                  pathFrom="M 0.1 238.38491666666664L 0.1 238.38491666666664L 0.1 270.78675L 0.1 270.78675L 0.1 270.78675L 0.1 270.78675L 0.1 270.78675L 0.1 238.38491666666664"
                                  cy="284.67325" cx="93.30738002232142" j="5" val="9" barHeight="32.401833333333336"
                                  barWidth="93.20738002232143"></path>
                            <g id="SvgjsG1469" class="apexcharts-bar-goals-markers" style="pointer-events: none">
                              <g id="SvgjsG1470" className="apexcharts-bar-goals-groups"></g>
                              <g id="SvgjsG1476" className="apexcharts-bar-goals-groups"></g>
                              <g id="SvgjsG1482" className="apexcharts-bar-goals-groups"></g>
                              <g id="SvgjsG1488" className="apexcharts-bar-goals-groups"></g>
                              <g id="SvgjsG1494" className="apexcharts-bar-goals-groups"></g>
                              <g id="SvgjsG1500" className="apexcharts-bar-goals-groups"></g>
                            </g>
                          </g>
                          <g id="SvgjsG1468" class="apexcharts-datalabels" data:realIndex="0">
                            <g id="SvgjsG1473" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1475" font-family="Public Sans" x="181.33657226562502"
                                    y="27.644166666666667" text-anchor="middle" dominant-baseline="auto"
                                    font-size="13px" font-weight="400" fill="#ffffff" class="apexcharts-datalabel"
                                    cx="181.33657226562502" cy="27.644166666666667"
                                    style="font-family: &quot;Public Sans&quot;;">UI Design
                              </text>
                            </g>
                            <g id="SvgjsG1479" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1481" font-family="Public Sans" x="103.66375558035715"
                                    y="73.93249999999999" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                    font-weight="400" fill="#ffffff" class="apexcharts-datalabel"
                                    cx="103.66375558035715" cy="73.93249999999999"
                                    style="font-family: &quot;Public Sans&quot;;">UX Design
                              </text>
                            </g>
                            <g id="SvgjsG1485" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1487" font-family="Public Sans" x="72.59462890625"
                                    y="120.22083333333333" text-anchor="middle" dominant-baseline="auto"
                                    font-size="13px" font-weight="400" fill="#ffffff" class="apexcharts-datalabel"
                                    cx="72.59462890625" cy="120.22083333333333"
                                    style="font-family: &quot;Public Sans&quot;;">Music
                              </text>
                            </g>
                            <g id="SvgjsG1491" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1493" font-family="Public Sans" x="62.238253348214286"
                                    y="166.50916666666666" text-anchor="middle" dominant-baseline="auto"
                                    font-size="13px" font-weight="400" fill="#ffffff" class="apexcharts-datalabel"
                                    cx="62.238253348214286" cy="166.50916666666666"
                                    style="font-family: &quot;Public Sans&quot;;">Animation
                              </text>
                            </g>
                            <g id="SvgjsG1497" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1499" font-family="Public Sans" x="51.88187779017857"
                                    y="212.79749999999999" text-anchor="middle" dominant-baseline="auto"
                                    font-size="13px" font-weight="400" fill="#ffffff" class="apexcharts-datalabel"
                                    cx="51.88187779017857" cy="212.79749999999999"
                                    style="font-family: &quot;Public Sans&quot;;">React
                              </text>
                            </g>
                            <g id="SvgjsG1503" class="apexcharts-data-labels" transform="rotate(0)">
                              <text id="SvgjsText1505" font-family="Public Sans" x="46.70369001116071"
                                    y="259.0858333333333" text-anchor="middle" dominant-baseline="auto" font-size="13px"
                                    font-weight="400" fill="#ffffff" class="apexcharts-datalabel" cx="46.70369001116071"
                                    cy="259.0858333333333" style="font-family: &quot;Public Sans&quot;;">SEO
                              </text>
                            </g>
                          </g>
                        </g>
                        <line id="SvgjsLine1551" x1="0" y1="0" x2="362.47314453125" y2="0" stroke="#b6b6b6"
                              stroke-dasharray="0" stroke-width="1" stroke-linecap="butt"
                              class="apexcharts-ycrosshairs"></line>
                        <line id="SvgjsLine1552" x1="0" y1="0" x2="362.47314453125" y2="0" stroke-dasharray="0"
                              stroke-width="0" stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                        <g id="SvgjsG1553" class="apexcharts-yaxis-annotations"></g>
                        <g id="SvgjsG1554" class="apexcharts-xaxis-annotations"></g>
                        <g id="SvgjsG1555" class="apexcharts-point-annotations"></g>
                      </g>
                      <g id="SvgjsG1456" class="apexcharts-annotations"></g>
                    </svg>
                    <div class="apexcharts-legend" style="max-height: 150px;"></div>
                    <div class="apexcharts-tooltip apexcharts-theme-light">
                      <div class="apexcharts-tooltip-title"
                           style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;"></div>
                      <div class="apexcharts-tooltip-series-group" style="order: 1;"><span
                          class="apexcharts-tooltip-marker" style="background-color: rgb(var(--brand-rgb));"></span>
                        <div class="apexcharts-tooltip-text"
                             style="font-family: Helvetica, Arial, sans-serif; font-size: 12px;">
                          <div class="apexcharts-tooltip-y-group"><span
                              class="apexcharts-tooltip-text-y-label"></span><span
                              class="apexcharts-tooltip-text-y-value"></span></div>
                          <div class="apexcharts-tooltip-goals-group"><span
                              class="apexcharts-tooltip-text-goals-label"></span><span
                              class="apexcharts-tooltip-text-goals-value"></span></div>
                          <div class="apexcharts-tooltip-z-group"><span
                              class="apexcharts-tooltip-text-z-label"></span><span
                              class="apexcharts-tooltip-text-z-value"></span></div>
                        </div>
                      </div>
                    </div>
                    <div
                      class="apexcharts-yaxistooltip apexcharts-yaxistooltip-0 apexcharts-yaxistooltip-left apexcharts-theme-light">
                      <div class="apexcharts-yaxistooltip-text"></div>
                    </div>
                  </div>
                </div>
                <div class="resize-triggers">
                  <div class="expand-trigger">
                    <div style="width: 432px; height: 322px;"></div>
                  </div>
                  <div class="contract-trigger"></div>
                </div>
              </div>
              <div class="col-md-4 d-flex justify-content-around align-items-center">
                <div>
                  <div class="d-flex align-items-baseline">
                    <span class="text-primary me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">UI Design</p>
                      <h5>35%</h5>
                    </div>
                  </div>
                  <div class="d-flex align-items-baseline my-12">
                    <span class="text-success me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">Music</p>
                      <h5>14%</h5>
                    </div>
                  </div>
                  <div class="d-flex align-items-baseline">
                    <span class="text-danger me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">React</p>
                      <h5>10%</h5>
                    </div>
                  </div>
                </div>

                <div>
                  <div class="d-flex align-items-baseline">
                    <span class="text-info me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">UX Design</p>
                      <h5>20%</h5>
                    </div>
                  </div>
                  <div class="d-flex align-items-baseline my-12">
                    <span class="text-secondary me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">Animation</p>
                      <h5>12%</h5>
                    </div>
                  </div>
                  <div class="d-flex align-items-baseline">
                    <span class="text-warning me-2"><i class="bx bxs-circle bx-12px"></i></span>
                    <div>
                      <p class="mb-0">SEO</p>
                      <h5>9%</h5>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 col-xl-4 col-md-6">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <div class="card-title mb-0">
                <h5 class="m-0 me-2">Popular Instructors</h5>
              </div>
              <div class="dropdown">
                <button class="btn text-muted p-0" type="button" id="popularInstructors" data-bs-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                  <i class="bx bx-dots-vertical-rounded bx-lg"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="popularInstructors">
                  <a class="dropdown-item" href="javascript:void(0);">Select All</a>
                  <a class="dropdown-item" href="javascript:void(0);">Refresh</a>
                  <a class="dropdown-item" href="javascript:void(0);">Share</a>
                </div>
              </div>
            </div>
            <div class="px-5 py-4 border border-start-0 border-end-0">
              <div class="d-flex justify-content-between align-items-center">
                <p class="mb-0 text-uppercase">Instructors</p>
                <p class="mb-0 text-uppercase">courses</p>
              </div>
            </div>
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-6">
                <div class="d-flex align-items-center">
                  <div class="avatar avatar me-4">
                    <img
                      src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/1.png"
                      alt="Avatar" class="rounded-circle">
                  </div>
                  <div>
                    <div>
                      <h6 class="mb-0 text-truncate">Maven Analytics</h6>
                      <small class="text-truncate text-body">Business Intelligence</small>
                    </div>
                  </div>
                </div>
                <div class="text-end">
                  <h6 class="mb-0">33</h6>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-6">
                <div class="d-flex align-items-center">
                  <div class="avatar avatar me-4">
                    <img
                      src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/2.png"
                      alt="Avatar" class="rounded-circle">
                  </div>
                  <div>
                    <div>
                      <h6 class="mb-0 text-truncate">Bentlee Emblin</h6>
                      <small class="text-truncate text-body">Digital Marketing</small>
                    </div>
                  </div>
                </div>
                <div class="text-end">
                  <h6 class="mb-0">52</h6>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mb-6">
                <div class="d-flex align-items-center">
                  <div class="avatar avatar me-4">
                    <img
                      src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/3.png"
                      alt="Avatar" class="rounded-circle">
                  </div>
                  <div>
                    <div>
                      <h6 class="mb-0 text-truncate">Benedetto Rossiter</h6>
                      <small class="text-truncate text-body">UI/UX Design</small>
                    </div>
                  </div>
                </div>
                <div class="text-end">
                  <h6 class="mb-0">12</h6>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                  <div class="avatar avatar me-4">
                    <img
                      src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/4.png"
                      alt="Avatar" class="rounded-circle">
                  </div>
                  <div>
                    <div>
                      <h6 class="mb-0 text-truncate">Beverlie Krabbe</h6>
                      <small class="text-truncate text-body">React Native</small>
                    </div>
                  </div>
                </div>
                <div class="text-end">
                  <h6 class="mb-0">8</h6>
                </div>
              </div>
            </div>
          </div>
        </div>


        <div class="col-12 col-xl-4 col-md-6">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="card-title m-0 me-2">Top Courses</h5>
              <div class="dropdown">
                <button class="btn text-muted p-0" type="button" id="topCourses" data-bs-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                  <i class="bx bx-dots-vertical-rounded bx-lg"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="topCourses">
                  <a class="dropdown-item" href="javascript:void(0);">Refresh</a>
                  <a class="dropdown-item" href="javascript:void(0);">Download</a>
                  <a class="dropdown-item" href="javascript:void(0);">View All</a>
                </div>
              </div>
            </div>
            <div class="card-body">
              <ul class="list-unstyled mb-0">
                <li class="d-flex mb-6 align-items-center">
                  <div class="avatar flex-shrink-0 me-4">
                    <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-video bx-lg"></i></span>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-sm-8 col-md-12 col-xxl-8 mb-1 mb-sm-0 mb-md-1 mb-xxl-0">
                      <h6 class="mb-0">Videography Basic Design Course</h6>
                    </div>
                    <div class="col-sm-4 col-md-12 col-xxl-4 d-flex justify-content-xxl-end">
                      <div class="badge bg-label-secondary">1.2k Views</div>
                    </div>
                  </div>
                </li>
                <li class="d-flex mb-6 align-items-center">
                  <div class="avatar flex-shrink-0 me-4">
                    <span class="avatar-initial rounded bg-label-info"><i class="bx bx-code-alt bx-lg"></i></span>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-sm-8 col-md-12 col-xxl-8 mb-1 mb-sm-0 mb-md-1 mb-xxl-0">
                      <h6 class="mb-0">Basic Front-end Development Course</h6>
                    </div>
                    <div class="col-sm-4 col-md-12 col-xxl-4 d-flex justify-content-xxl-end">
                      <div class="badge bg-label-secondary">834 Views</div>
                    </div>
                  </div>
                </li>
                <li class="d-flex mb-6 align-items-center">
                  <div class="avatar flex-shrink-0 me-4">
                    <span class="avatar-initial rounded bg-label-success"><i class="bx bx-camera bx-lg"></i></span>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-sm-8 col-md-12 col-xxl-8 mb-1 mb-sm-0 mb-md-1 mb-xxl-0">
                      <h6 class="mb-0">Basic Fundamentals of Photography</h6>
                    </div>
                    <div class="col-sm-4 col-md-12 col-xxl-4 d-flex justify-content-xxl-end">
                      <div class="badge bg-label-secondary">3.7k Views</div>
                    </div>
                  </div>
                </li>
                <li class="d-flex mb-6 align-items-center">
                  <div class="avatar flex-shrink-0 me-4">
                    <span class="avatar-initial rounded bg-label-warning"><i class="bx bx-basketball bx-lg"></i></span>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-sm-8 col-md-12 col-xxl-8 mb-1 mb-sm-0 mb-md-1 mb-xxl-0">
                      <h6 class="mb-0">Advance Dribble Base Visual Design</h6>
                    </div>
                    <div class="col-sm-4 col-md-12 col-xxl-4 d-flex justify-content-xxl-end">
                      <div class="badge bg-label-secondary">2.5k Views</div>
                    </div>
                  </div>
                </li>
                <li class="d-flex align-items-center">
                  <div class="avatar flex-shrink-0 me-4">
                    <span class="avatar-initial rounded bg-label-danger"><i class="bx bx-microphone bx-lg"></i></span>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-sm-8 col-md-12 col-xxl-8 mb-1 mb-sm-0 mb-md-1 mb-xxl-0">
                      <h6 class="mb-0">Your First Singing Lesson</h6>
                    </div>
                    <div class="col-sm-4 col-md-12 col-xxl-4 d-flex justify-content-xxl-end">
                      <div class="badge bg-label-secondary">948 Views</div>
                    </div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>


        <div class="col-12 col-xl-4 col-md-6">
          <div class="card h-100">
            <div class="card-body">
              <div class="bg-label-primary rounded-3 text-center mb-4 pt-6">
                <img class="img-fluid"
                     src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/illustrations/sitting-girl-with-laptop.png"
                     alt="Card girl image" style="width: 52%;">
              </div>
              <h5 class="mb-2">Upcoming Webinar</h5>
              <p>Next Generation Frontend Architecture Using Layout Engine And React Native Web.</p>
              <div class="row mb-4 g-3">
                <div class="col-6">
                  <div class="d-flex align-items-center">
                    <div class="avatar flex-shrink-0 me-3">
                      <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-calendar bx-lg"></i></span>
                    </div>
                    <div>
                      <h6 class="mb-0 text-nowrap">17 Nov 23</h6>
                      <small>Date</small>
                    </div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="d-flex align-items-center">
                    <div class="avatar flex-shrink-0 me-3">
                      <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-time-five bx-lg"></i></span>
                    </div>
                    <div>
                      <h6 class="mb-0 text-nowrap">32 minutes</h6>
                      <small>Duration</small>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-12 text-center">
                <a href="javascript:void(0);" class="btn btn-primary w-100 d-grid">Join the event</a>
              </div>
            </div>
          </div>
        </div>


        <div class="col-12 col-xl-4 col-md-6">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="card-title m-0 me-2">Assignment Progress</h5>
              <div class="dropdown">
                <button class="btn text-muted p-0" type="button" id="assignmentProgress" data-bs-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                  <i class="bx bx-dots-vertical-rounded bx-lg"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="assignmentProgress">
                  <a class="dropdown-item" href="javascript:void(0);">Refresh</a>
                  <a class="dropdown-item" href="javascript:void(0);">Download</a>
                  <a class="dropdown-item" href="javascript:void(0);">View All</a>
                </div>
              </div>
            </div>
            <div class="card-body">
              <ul class="p-0 m-0">
                <li class="d-flex mb-4 pb-1" style="position: relative;">
                  <div class="chart-progress me-4" data-color="primary" data-series="72" data-progress_variant="true"
                       style="min-height: 62.7px;">
                    <div id="apexchartsiwji6xgh" class="apexcharts-canvas apexchartsiwji6xgh apexcharts-theme-light"
                         style="width: 58px; height: 62.7px;">
                      <svg id="SvgjsSvg1576" width="58" height="62.7" xmlns="http://www.w3.org/2000/svg" version="1.1"
                           class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                           style="background: transparent;">
                        <g id="SvgjsG1578" class="apexcharts-inner apexcharts-graphical"
                           transform="translate(-18, -12)">
                          <defs id="SvgjsDefs1577">
                            <clipPath id="gridRectMaskiwji6xgh">
                              <rect id="SvgjsRect1580" width="98" height="91" x="-3" y="-1" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                            <clipPath id="forecastMaskiwji6xgh"></clipPath>
                            <clipPath id="nonForecastMaskiwji6xgh"></clipPath>
                            <clipPath id="gridRectMarkerMaskiwji6xgh">
                              <rect id="SvgjsRect1581" width="96" height="93" x="-2" y="-2" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                          </defs>
                          <g id="SvgjsG1582" class="apexcharts-radialbar">
                            <g id="SvgjsG1583">
                              <g id="SvgjsG1584" class="apexcharts-tracks">
                                <g id="SvgjsG1585" class="apexcharts-radialbar-track apexcharts-track" rel="1">
                                  <path id="apexcharts-radialbarTrack-0"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"
                                        fill="none" fill-opacity="1" stroke="#8592a329" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.130353658536585" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"></path>
                                </g>
                              </g>
                              <g id="SvgjsG1587">
                                <g id="SvgjsG1592" class="apexcharts-series apexcharts-radial-series" seriesName=""
                                   rel="1" data:realIndex="0">
                                  <path id="SvgjsPath1593"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 21.968689153512027 49.171213631324946"
                                        fill="none" fill-opacity="0.85" stroke="rgba(105,108,255,0.85)"
                                        stroke-opacity="1" stroke-linecap="round" stroke-width="5.2890243902439025"
                                        stroke-dasharray="0"
                                        class="apexcharts-radialbar-area apexcharts-radialbar-slice-0" data:angle="259"
                                        data:value="72" index="0" j="0"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 21.968689153512027 49.171213631324946"></path>
                                </g>
                                <circle id="SvgjsCircle1588" r="16.915920731707327" cx="46" cy="44.5"
                                        class="apexcharts-radialbar-hollow" fill="transparent"></circle>
                                <g id="SvgjsG1589" class="apexcharts-datalabels-group"
                                   transform="translate(0, 0) scale(1)" style="opacity: 1;">
                                  <text id="SvgjsText1590" font-family="Helvetica, Arial, sans-serif" x="46" y="44.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="16px" font-weight="500"
                                        fill="#696cff" class="apexcharts-text apexcharts-datalabel-label"
                                        style="font-family: Helvetica, Arial, sans-serif;"></text>
                                  <text id="SvgjsText1591" font-family="Public Sans" x="46" y="50.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="15px" font-weight="500"
                                        fill="#384551" class="apexcharts-text apexcharts-datalabel-value"
                                        style="font-family: &quot;Public Sans&quot;;">72%
                                  </text>
                                </g>
                              </g>
                            </g>
                          </g>
                          <line id="SvgjsLine1594" x1="0" y1="0" x2="92" y2="0" stroke="#b6b6b6" stroke-dasharray="0"
                                stroke-width="1" stroke-linecap="butt" class="apexcharts-ycrosshairs"></line>
                          <line id="SvgjsLine1595" x1="0" y1="0" x2="92" y2="0" stroke-dasharray="0" stroke-width="0"
                                stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                        </g>
                        <g id="SvgjsG1579" class="apexcharts-annotations"></g>
                      </svg>
                      <div class="apexcharts-legend"></div>
                    </div>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-9">
                      <div class="me-2">
                        <h6 class="mb-1">User experience Design</h6>
                        <p class="mb-0">120 Tasks</p>
                      </div>
                    </div>
                    <div class="col-3 text-end">
                      <button type="button" class="btn btn-sm btn-icon btn-label-secondary">
                        <i class="bx bx-chevron-right scaleX-n1-rtl"></i>
                      </button>
                    </div>
                  </div>
                  <div class="resize-triggers">
                    <div class="expand-trigger">
                      <div style="width: 282px; height: 74px;"></div>
                    </div>
                    <div class="contract-trigger"></div>
                  </div>
                </li>
                <li class="d-flex mb-4 pb-1" style="position: relative;">
                  <div class="chart-progress me-4" data-color="success" data-series="48" data-progress_variant="true"
                       style="min-height: 62.7px;">
                    <div id="apexchartse31xxacm" class="apexcharts-canvas apexchartse31xxacm apexcharts-theme-light"
                         style="width: 58px; height: 62.7px;">
                      <svg id="SvgjsSvg1556" width="58" height="62.7" xmlns="http://www.w3.org/2000/svg" version="1.1"
                           class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                           style="background: transparent;">
                        <g id="SvgjsG1558" class="apexcharts-inner apexcharts-graphical"
                           transform="translate(-18, -12)">
                          <defs id="SvgjsDefs1557">
                            <clipPath id="gridRectMaske31xxacm">
                              <rect id="SvgjsRect1560" width="98" height="91" x="-3" y="-1" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                            <clipPath id="forecastMaske31xxacm"></clipPath>
                            <clipPath id="nonForecastMaske31xxacm"></clipPath>
                            <clipPath id="gridRectMarkerMaske31xxacm">
                              <rect id="SvgjsRect1561" width="96" height="93" x="-2" y="-2" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                          </defs>
                          <g id="SvgjsG1562" class="apexcharts-radialbar">
                            <g id="SvgjsG1563">
                              <g id="SvgjsG1564" class="apexcharts-tracks">
                                <g id="SvgjsG1565" class="apexcharts-radialbar-track apexcharts-track" rel="1">
                                  <path id="apexcharts-radialbarTrack-0"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"
                                        fill="none" fill-opacity="1" stroke="#8592a329" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.130353658536585" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"></path>
                                </g>
                              </g>
                              <g id="SvgjsG1567">
                                <g id="SvgjsG1572" class="apexcharts-series apexcharts-radial-series" seriesName=""
                                   rel="1" data:realIndex="0">
                                  <path id="SvgjsPath1573"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 48.983495285593456 68.79861917210211"
                                        fill="none" fill-opacity="0.85" stroke="rgba(113,221,55,0.85)"
                                        stroke-opacity="1" stroke-linecap="round" stroke-width="5.2890243902439025"
                                        stroke-dasharray="0"
                                        class="apexcharts-radialbar-area apexcharts-radialbar-slice-0" data:angle="173"
                                        data:value="48" index="0" j="0"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 48.983495285593456 68.79861917210211"></path>
                                </g>
                                <circle id="SvgjsCircle1568" r="16.915920731707327" cx="46" cy="44.5"
                                        class="apexcharts-radialbar-hollow" fill="transparent"></circle>
                                <g id="SvgjsG1569" class="apexcharts-datalabels-group"
                                   transform="translate(0, 0) scale(1)" style="opacity: 1;">
                                  <text id="SvgjsText1570" font-family="Helvetica, Arial, sans-serif" x="46" y="44.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="16px" font-weight="500"
                                        fill="#71dd37" class="apexcharts-text apexcharts-datalabel-label"
                                        style="font-family: Helvetica, Arial, sans-serif;"></text>
                                  <text id="SvgjsText1571" font-family="Public Sans" x="46" y="50.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="15px" font-weight="500"
                                        fill="#384551" class="apexcharts-text apexcharts-datalabel-value"
                                        style="font-family: &quot;Public Sans&quot;;">48%
                                  </text>
                                </g>
                              </g>
                            </g>
                          </g>
                          <line id="SvgjsLine1574" x1="0" y1="0" x2="92" y2="0" stroke="#b6b6b6" stroke-dasharray="0"
                                stroke-width="1" stroke-linecap="butt" class="apexcharts-ycrosshairs"></line>
                          <line id="SvgjsLine1575" x1="0" y1="0" x2="92" y2="0" stroke-dasharray="0" stroke-width="0"
                                stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                        </g>
                        <g id="SvgjsG1559" class="apexcharts-annotations"></g>
                      </svg>
                      <div class="apexcharts-legend"></div>
                    </div>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-9">
                      <div class="me-2">
                        <h6 class="mb-1">Basic fundamentals</h6>
                        <p class="mb-0">32 Tasks</p>
                      </div>
                    </div>
                    <div class="col-3 text-end">
                      <button type="button" class="btn btn-sm btn-icon btn-label-secondary">
                        <i class="bx bx-chevron-right scaleX-n1-rtl"></i>
                      </button>
                    </div>
                  </div>
                  <div class="resize-triggers">
                    <div class="expand-trigger">
                      <div style="width: 282px; height: 68px;"></div>
                    </div>
                    <div class="contract-trigger"></div>
                  </div>
                </li>
                <li class="d-flex mb-4 pb-1" style="position: relative;">
                  <div class="chart-progress me-4" data-color="danger" data-series="15" data-progress_variant="true"
                       style="min-height: 62.7px;">
                    <div id="apexchartsd1mhyke1i" class="apexcharts-canvas apexchartsd1mhyke1i apexcharts-theme-light"
                         style="width: 58px; height: 62.7px;">
                      <svg id="SvgjsSvg1596" width="58" height="62.7" xmlns="http://www.w3.org/2000/svg" version="1.1"
                           class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                           style="background: transparent;">
                        <g id="SvgjsG1598" class="apexcharts-inner apexcharts-graphical"
                           transform="translate(-18, -12)">
                          <defs id="SvgjsDefs1597">
                            <clipPath id="gridRectMaskd1mhyke1i">
                              <rect id="SvgjsRect1600" width="98" height="91" x="-3" y="-1" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                            <clipPath id="forecastMaskd1mhyke1i"></clipPath>
                            <clipPath id="nonForecastMaskd1mhyke1i"></clipPath>
                            <clipPath id="gridRectMarkerMaskd1mhyke1i">
                              <rect id="SvgjsRect1601" width="96" height="93" x="-2" y="-2" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                          </defs>
                          <g id="SvgjsG1602" class="apexcharts-radialbar">
                            <g id="SvgjsG1603">
                              <g id="SvgjsG1604" class="apexcharts-tracks">
                                <g id="SvgjsG1605" class="apexcharts-radialbar-track apexcharts-track" rel="1">
                                  <path id="apexcharts-radialbarTrack-0"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"
                                        fill="none" fill-opacity="1" stroke="#8592a329" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.130353658536585" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"></path>
                                </g>
                              </g>
                              <g id="SvgjsG1607">
                                <g id="SvgjsG1612" class="apexcharts-series apexcharts-radial-series" seriesName=""
                                   rel="1" data:realIndex="0">
                                  <path id="SvgjsPath1613"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 65.80562396778035 30.110371893725297"
                                        fill="none" fill-opacity="0.85" stroke="rgba(255,62,29,0.85)" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.2890243902439025" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area apexcharts-radialbar-slice-0" data:angle="54"
                                        data:value="15" index="0" j="0"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 65.80562396778035 30.110371893725297"></path>
                                </g>
                                <circle id="SvgjsCircle1608" r="16.915920731707327" cx="46" cy="44.5"
                                        class="apexcharts-radialbar-hollow" fill="transparent"></circle>
                                <g id="SvgjsG1609" class="apexcharts-datalabels-group"
                                   transform="translate(0, 0) scale(1)" style="opacity: 1;">
                                  <text id="SvgjsText1610" font-family="Helvetica, Arial, sans-serif" x="46" y="44.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="16px" font-weight="500"
                                        fill="#ff3e1d" class="apexcharts-text apexcharts-datalabel-label"
                                        style="font-family: Helvetica, Arial, sans-serif;"></text>
                                  <text id="SvgjsText1611" font-family="Public Sans" x="46" y="50.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="15px" font-weight="500"
                                        fill="#384551" class="apexcharts-text apexcharts-datalabel-value"
                                        style="font-family: &quot;Public Sans&quot;;">15%
                                  </text>
                                </g>
                              </g>
                            </g>
                          </g>
                          <line id="SvgjsLine1614" x1="0" y1="0" x2="92" y2="0" stroke="#b6b6b6" stroke-dasharray="0"
                                stroke-width="1" stroke-linecap="butt" class="apexcharts-ycrosshairs"></line>
                          <line id="SvgjsLine1615" x1="0" y1="0" x2="92" y2="0" stroke-dasharray="0" stroke-width="0"
                                stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                        </g>
                        <g id="SvgjsG1599" class="apexcharts-annotations"></g>
                      </svg>
                      <div class="apexcharts-legend"></div>
                    </div>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-9">
                      <div class="me-2">
                        <h6 class="mb-1">React native components</h6>
                        <p class="mb-0">182 Tasks</p>
                      </div>
                    </div>
                    <div class="col-3 text-end">
                      <button type="button" class="btn btn-sm btn-icon btn-label-secondary">
                        <i class="bx bx-chevron-right scaleX-n1-rtl"></i>
                      </button>
                    </div>
                  </div>
                  <div class="resize-triggers">
                    <div class="expand-trigger">
                      <div style="width: 282px; height: 74px;"></div>
                    </div>
                    <div class="contract-trigger"></div>
                  </div>
                </li>
                <li class="d-flex" style="position: relative;">
                  <div class="chart-progress me-4" data-color="info" data-series="24" data-progress_variant="true"
                       style="min-height: 62.7px;">
                    <div id="apexchartsd89wfnb8" class="apexcharts-canvas apexchartsd89wfnb8 apexcharts-theme-light"
                         style="width: 58px; height: 62.7px;">
                      <svg id="SvgjsSvg1616" width="58" height="62.7" xmlns="http://www.w3.org/2000/svg" version="1.1"
                           class="apexcharts-svg" xmlns:data="ApexChartsNS" transform="translate(0, 0)"
                           style="background: transparent;">
                        <g id="SvgjsG1618" class="apexcharts-inner apexcharts-graphical"
                           transform="translate(-18, -12)">
                          <defs id="SvgjsDefs1617">
                            <clipPath id="gridRectMaskd89wfnb8">
                              <rect id="SvgjsRect1620" width="98" height="91" x="-3" y="-1" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                            <clipPath id="forecastMaskd89wfnb8"></clipPath>
                            <clipPath id="nonForecastMaskd89wfnb8"></clipPath>
                            <clipPath id="gridRectMarkerMaskd89wfnb8">
                              <rect id="SvgjsRect1621" width="96" height="93" x="-2" y="-2" rx="0" ry="0" opacity="1"
                                    stroke-width="0" stroke="none" stroke-dasharray="0" fill="#fff"></rect>
                            </clipPath>
                          </defs>
                          <g id="SvgjsG1622" class="apexcharts-radialbar">
                            <g id="SvgjsG1623">
                              <g id="SvgjsG1624" class="apexcharts-tracks">
                                <g id="SvgjsG1625" class="apexcharts-radialbar-track apexcharts-track" rel="1">
                                  <path id="apexcharts-radialbarTrack-0"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"
                                        fill="none" fill-opacity="1" stroke="#8592a329" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.130353658536585" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 1 1 45.995727242452276 20.018902811892815"></path>
                                </g>
                              </g>
                              <g id="SvgjsG1627">
                                <g id="SvgjsG1632" class="apexcharts-series apexcharts-radial-series" seriesName=""
                                   rel="1" data:realIndex="0">
                                  <path id="SvgjsPath1633"
                                        d="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 70.42146283773275 42.79228496076043"
                                        fill="none" fill-opacity="0.85" stroke="rgba(3,195,236,0.85)" stroke-opacity="1"
                                        stroke-linecap="round" stroke-width="5.2890243902439025" stroke-dasharray="0"
                                        class="apexcharts-radialbar-area apexcharts-radialbar-slice-0" data:angle="86"
                                        data:value="24" index="0" j="0"
                                        data:pathOrig="M 46 20.01890243902438 A 24.48109756097562 24.48109756097562 0 0 1 70.42146283773275 42.79228496076043"></path>
                                </g>
                                <circle id="SvgjsCircle1628" r="16.915920731707327" cx="46" cy="44.5"
                                        class="apexcharts-radialbar-hollow" fill="transparent"></circle>
                                <g id="SvgjsG1629" class="apexcharts-datalabels-group"
                                   transform="translate(0, 0) scale(1)" style="opacity: 1;">
                                  <text id="SvgjsText1630" font-family="Helvetica, Arial, sans-serif" x="46" y="44.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="16px" font-weight="500"
                                        fill="#03c3ec" class="apexcharts-text apexcharts-datalabel-label"
                                        style="font-family: Helvetica, Arial, sans-serif;"></text>
                                  <text id="SvgjsText1631" font-family="Public Sans" x="46" y="50.5"
                                        text-anchor="middle" dominant-baseline="auto" font-size="15px" font-weight="500"
                                        fill="#384551" class="apexcharts-text apexcharts-datalabel-value"
                                        style="font-family: &quot;Public Sans&quot;;">24%
                                  </text>
                                </g>
                              </g>
                            </g>
                          </g>
                          <line id="SvgjsLine1634" x1="0" y1="0" x2="92" y2="0" stroke="#b6b6b6" stroke-dasharray="0"
                                stroke-width="1" stroke-linecap="butt" class="apexcharts-ycrosshairs"></line>
                          <line id="SvgjsLine1635" x1="0" y1="0" x2="92" y2="0" stroke-dasharray="0" stroke-width="0"
                                stroke-linecap="butt" class="apexcharts-ycrosshairs-hidden"></line>
                        </g>
                        <g id="SvgjsG1619" class="apexcharts-annotations"></g>
                      </svg>
                      <div class="apexcharts-legend"></div>
                    </div>
                  </div>
                  <div class="row w-100 align-items-center">
                    <div class="col-9">
                      <div class="me-2">
                        <h6 class="mb-1">Basic of music theory</h6>
                        <p class="mb-0">56 Tasks</p>
                      </div>
                    </div>
                    <div class="col-3 text-end">
                      <button type="button" class="btn btn-sm btn-icon btn-label-secondary">
                        <i class="bx bx-chevron-right scaleX-n1-rtl"></i>
                      </button>
                    </div>
                  </div>
                  <div class="resize-triggers">
                    <div class="expand-trigger">
                      <div style="width: 282px; height: 70px;"></div>
                    </div>
                    <div class="contract-trigger"></div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>

      </div>
      <!--  Topic and Instructors  End-->

      <!-- Course datatable -->
      <div class="card mb-6">
        <div class="table-responsive mb-4">
          <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
            <div class="card-header py-sm-0">
              <div class="head-label text-center"><h5 class="card-title mb-0 text-nowrap">Course you are taking</h5>
              </div>
              <div id="DataTables_Table_0_filter" class="dataTables_filter"><label><input type="search"
                                                                                          class="form-control"
                                                                                          placeholder="Search Course"
                                                                                          aria-controls="DataTables_Table_0"></label>
              </div>
            </div>
            <table class="table table-sm datatables-academy-course dataTable no-footer dtr-column"
                   id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 1389px;">
              <thead class="border-top">
              <tr>
                <th class="control sorting_disabled dtr-hidden" rowspan="1" colspan="1"
                    style="width: 0px; display: none;" aria-label=""></th>
                <th class="sorting_disabled dt-checkboxes-cell dt-checkboxes-select-all" rowspan="1" colspan="1"
                    style="width: 18px;" data-col="1" aria-label=""><input type="checkbox" class="form-check-input">
                </th>
                <th class="sorting sorting_desc" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1"
                    style="width: 462px;" aria-label="Course Name: activate to sort column ascending"
                    aria-sort="descending">Course Name
                </th>
                <th class="sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1"
                    style="width: 95px;" aria-label="Time: activate to sort column ascending">Time
                </th>
                <th class="w-25 sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1"
                    style="width: 307px;" aria-label="Progress: activate to sort column ascending">Progress
                </th>
                <th class="w-25 sorting" tabindex="0" aria-controls="DataTables_Table_0" rowspan="1" colspan="1"
                    style="width: 307px;" aria-label="Status: activate to sort column ascending">Status
                </th>
              </tr>
              </thead>
              <tbody>
              <tr class="odd">
                <td class="  control" tabindex="0" style="display: none;"></td>
                <td class="  dt-checkboxes-cell"><input type="checkbox" class="dt-checkboxes form-check-input"></td>
                <td class="sorting_1">
                  <div class="d-flex align-items-center"><span class="me-4"><span
                        class="badge bg-label-warning rounded p-1_5"><i class="bx bxl-figma bx-28px"></i></span></span>
                    <div><a class="text-heading text-truncate fw-medium mb-2 text-wrap"
                            href=" https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo-1/app/academy/course-details">UI/UX
                        Design</a>
                      <div class="d-flex align-items-center mt-1">
                        <div class="avatar-wrapper me-2">
                          <div class="avatar avatar-xs"><img
                              src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/2.png"
                              alt="Avatar" class="rounded-circle"></div>
                        </div>
                        <small class="text-nowrap text-heading">Maybelle Zmitrovich</small></div>
                    </div>
                  </div>
                </td>
                <td><span class="fw-medium text-nowrap text-heading">19h 17m</span></td>
                <td>
                  <div class="d-flex align-items-center gap-3"><p class="fw-medium mb-0 text-heading">89%</p>
                    <div class="progress w-100" style="height: 8px;">
                      <div class="progress-bar" style="width: 89%" aria-valuenow="89%" aria-valuemin="0"
                           aria-valuemax="100"></div>
                    </div>
                    <small>89/100</small></div>
                </td>
                <td>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-user bx-lg me-1_5 text-primary"></i><span>14</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-book-open bx-lg me-1_5 text-info"></i><span>48</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-video bx-lg me-1_5 text-danger"></i><span>43</span></div>
                  </div>
                </td>
              </tr>
              <tr class="even">
                <td class="  control" tabindex="0" style="display: none;"></td>
                <td class="  dt-checkboxes-cell"><input type="checkbox" class="dt-checkboxes form-check-input"></td>
                <td class="sorting_1">
                  <div class="d-flex align-items-center"><span class="me-4"><span
                        class="badge bg-label-warning rounded p-1_5"><i class="bx bxl-figma bx-28px"></i></span></span>
                    <div><a class="text-heading text-truncate fw-medium mb-2 text-wrap"
                            href=" https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo-1/app/academy/course-details">Typography
                        Theory</a>
                      <div class="d-flex align-items-center mt-1">
                        <div class="avatar-wrapper me-2">
                          <div class="avatar avatar-xs"><img
                              src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/13.png"
                              alt="Avatar" class="rounded-circle"></div>
                        </div>
                        <small class="text-nowrap text-heading">Rollie Parsons</small></div>
                    </div>
                  </div>
                </td>
                <td><span class="fw-medium text-nowrap text-heading">16h 15m</span></td>
                <td>
                  <div class="d-flex align-items-center gap-3"><p class="fw-medium mb-0 text-heading">22%</p>
                    <div class="progress w-100" style="height: 8px;">
                      <div class="progress-bar" style="width: 22%" aria-valuenow="22%" aria-valuemin="0"
                           aria-valuemax="100"></div>
                    </div>
                    <small>11/50</small></div>
                </td>
                <td>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-user bx-lg me-1_5 text-primary"></i><span>209</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-book-open bx-lg me-1_5 text-info"></i><span>20</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-video bx-lg me-1_5 text-danger"></i><span>98</span></div>
                  </div>
                </td>
              </tr>
              <tr class="odd">
                <td class="  control" tabindex="0" style="display: none;"></td>
                <td class="  dt-checkboxes-cell"><input type="checkbox" class="dt-checkboxes form-check-input"></td>
                <td class="sorting_1">
                  <div class="d-flex align-items-center"><span class="me-4"><span
                        class="badge bg-label-success rounded p-1_5"><i class="bx bxs-color bx-28px"></i></span></span>
                    <div><a class="text-heading text-truncate fw-medium mb-2 text-wrap"
                            href=" https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo-1/app/academy/course-details">The
                        Ultimate Drawing Course</a>
                      <div class="d-flex align-items-center mt-1">
                        <div class="avatar-wrapper me-2">
                          <div class="avatar avatar-xs"><img
                              src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/12.png"
                              alt="Avatar" class="rounded-circle"></div>
                        </div>
                        <small class="text-nowrap text-heading">Bernarr Markie</small></div>
                    </div>
                  </div>
                </td>
                <td><span class="fw-medium text-nowrap text-heading">16h 24m</span></td>
                <td>
                  <div class="d-flex align-items-center gap-3"><p class="fw-medium mb-0 text-heading">10%</p>
                    <div class="progress w-100" style="height: 8px;">
                      <div class="progress-bar" style="width: 10%" aria-valuenow="10%" aria-valuemin="0"
                           aria-valuemax="100"></div>
                    </div>
                    <small>1/10</small></div>
                </td>
                <td>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-user bx-lg me-1_5 text-primary"></i><span>116</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-book-open bx-lg me-1_5 text-info"></i><span>33</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-video bx-lg me-1_5 text-danger"></i><span>53</span></div>
                  </div>
                </td>
              </tr>
              <tr class="even">
                <td class="  control" tabindex="0" style="display: none;"></td>
                <td class="  dt-checkboxes-cell"><input type="checkbox" class="dt-checkboxes form-check-input"></td>
                <td class="sorting_1">
                  <div class="d-flex align-items-center"><span class="me-4"><span
                        class="badge bg-label-primary rounded p-1_5"><i class="bx bx-diamond bx-28px"></i></span></span>
                    <div><a class="text-heading text-truncate fw-medium mb-2 text-wrap"
                            href=" https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo-1/app/academy/course-details">The
                        Science of Everyday Thinking</a>
                      <div class="d-flex align-items-center mt-1">
                        <div class="avatar-wrapper me-2">
                          <div class="avatar avatar-xs"><img
                              src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/5.png"
                              alt="Avatar" class="rounded-circle"></div>
                        </div>
                        <small class="text-nowrap text-heading">Freda Garham</small></div>
                    </div>
                  </div>
                </td>
                <td><span class="fw-medium text-nowrap text-heading">8h 44m</span></td>
                <td>
                  <div class="d-flex align-items-center gap-3"><p class="fw-medium mb-0 text-heading">81%</p>
                    <div class="progress w-100" style="height: 8px;">
                      <div class="progress-bar" style="width: 81%" aria-valuenow="81%" aria-valuemin="0"
                           aria-valuemax="100"></div>
                    </div>
                    <small>81/100</small></div>
                </td>
                <td>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-user bx-lg me-1_5 text-primary"></i><span>79</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-book-open bx-lg me-1_5 text-info"></i><span>46</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-video bx-lg me-1_5 text-danger"></i><span>27</span></div>
                  </div>
                </td>
              </tr>
              <tr class="odd">
                <td class="  control" tabindex="0" style="display: none;"></td>
                <td class="  dt-checkboxes-cell"><input type="checkbox" class="dt-checkboxes form-check-input"></td>
                <td class="sorting_1">
                  <div class="d-flex align-items-center"><span class="me-4"><span
                        class="badge bg-label-primary rounded p-1_5"><i class="bx bx-diamond bx-28px"></i></span></span>
                    <div><a class="text-heading text-truncate fw-medium mb-2 text-wrap"
                            href=" https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo-1/app/academy/course-details">The
                        Science of Critical Thinking</a>
                      <div class="d-flex align-items-center mt-1">
                        <div class="avatar-wrapper me-2">
                          <div class="avatar avatar-xs"><img
                              src="https://demos.themeselection.com/sneat-bootstrap-html-laravel-admin-template/demo/assets/img/avatars/14.png"
                              alt="Avatar" class="rounded-circle"></div>
                        </div>
                        <small class="text-nowrap text-heading">Papageno Sloy</small></div>
                    </div>
                  </div>
                </td>
                <td><span class="fw-medium text-nowrap text-heading">4h 59m</span></td>
                <td>
                  <div class="d-flex align-items-center gap-3"><p class="fw-medium mb-0 text-heading">55%</p>
                    <div class="progress w-100" style="height: 8px;">
                      <div class="progress-bar" style="width: 55%" aria-valuenow="55%" aria-valuemin="0"
                           aria-valuemax="100"></div>
                    </div>
                    <small>11/20</small></div>
                </td>
                <td>
                  <div class="d-flex align-items-center justify-content-between">
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-user bx-lg me-1_5 text-primary"></i><span>274</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-book-open bx-lg me-1_5 text-info"></i><span>21</span></div>
                    <div class="w-px-50 d-flex align-items-center"><i
                        class="bx bx-video bx-lg me-1_5 text-danger"></i><span>60</span></div>
                  </div>
                </td>
              </tr>
              </tbody>
            </table>
            <div class="row mx-md-4 flex-column flex-md-row align-items-center">
              <div class="col-sm-6 col-12 text-center text-md-start pb-2 pb-xl-0 px-0">
                <div class="dataTables_info" id="DataTables_Table_0_info" role="status" aria-live="polite">Showing 1 to
                  5 of 25 entries
                </div>
              </div>
              <div class="col-sm-6 col-12 d-flex justify-content-center justify-content-md-end px-0">
                <div class="dataTables_paginate paging_simple_numbers" id="DataTables_Table_0_paginate">
                  <ul class="pagination">
                    <li class="paginate_button page-item previous disabled" id="DataTables_Table_0_previous"><a
                        aria-controls="DataTables_Table_0" aria-disabled="true" role="link" data-dt-idx="previous"
                        tabindex="-1" class="page-link"><i class="bx bx-chevron-left bx-18px"></i></a></li>
                    <li class="paginate_button page-item active"><a href="#" aria-controls="DataTables_Table_0"
                                                                    role="link" aria-current="page" data-dt-idx="0"
                                                                    tabindex="0" class="page-link">1</a></li>
                    <li class="paginate_button page-item "><a href="#" aria-controls="DataTables_Table_0" role="link"
                                                              data-dt-idx="1" tabindex="0" class="page-link">2</a></li>
                    <li class="paginate_button page-item "><a href="#" aria-controls="DataTables_Table_0" role="link"
                                                              data-dt-idx="2" tabindex="0" class="page-link">3</a></li>
                    <li class="paginate_button page-item "><a href="#" aria-controls="DataTables_Table_0" role="link"
                                                              data-dt-idx="3" tabindex="0" class="page-link">4</a></li>
                    <li class="paginate_button page-item "><a href="#" aria-controls="DataTables_Table_0" role="link"
                                                              data-dt-idx="4" tabindex="0" class="page-link">5</a></li>
                    <li class="paginate_button page-item next" id="DataTables_Table_0_next"><a href="#"
                                                                                               aria-controls="DataTables_Table_0"
                                                                                               role="link"
                                                                                               data-dt-idx="next"
                                                                                               tabindex="0"
                                                                                               class="page-link"><i
                          class="bx bx-chevron-right bx-18px"></i></a></li>
                  </ul>
                </div>
              </div>
            </div>
            <div style="width: 1%;"></div>
          </div>
        </div>
      </div>
      <!-- Course datatable End -->

    </div>
    <!-- / Content -->
    <div class="content-backdrop fade"></div>
  </div>
@endsection
