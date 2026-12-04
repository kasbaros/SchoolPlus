document.addEventListener('DOMContentLoaded', function () {
  class FeesActivityFeed {
    constructor(options) {
      this.container = document.getElementById(options.containerId);
      this.schoolId = options.schoolId || document.body.dataset.schoolId;
      this.limit = options.limit || 5;
      this.activities = [];
      this.initialized = false;
      this.refreshInterval = options.refreshInterval || 60;
      this.refreshTimer = null;


      this.init();
    }

    init() {
      if (!this.container) {
        console.error('Fees activity feed container not found');
        this.showError('Activity feed container not found');
        return;
      }

      if (!this.schoolId) {
        console.error('School ID is required');
        this.showError('School ID is required to load payment activities');
        return;
      }


      this.showLoading();


      this.loadInitialData();


      this.startPeriodicRefresh();
    }

    showLoading() {
      this.container.innerHTML = `
        <div class="text-center p-3 animate__animated animate__fadeIn">
          <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading activity feed...</span>
          </div>
          <p class="mt-2">Loading recent payment activities...</p>
          <div class="progress mt-3" style="height: 6px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                 role="progressbar"
                 style="width: 100%"
                 aria-valuenow="100"
                 aria-valuemin="0"
                 aria-valuemax="100">
            </div>
          </div>
        </div>
      `;
    }

    loadInitialData() {

      const startTime = new Date().getTime();
      const minLoadingTime = 1000;

      fetch(`/api/fees/recent-payments/${this.schoolId}/${this.limit}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
          }
          return response.json();
        })
        .then(result => {

          const endTime = new Date().getTime();
          const elapsedTime = endTime - startTime;


          const remainingTime = Math.max(0, minLoadingTime - elapsedTime);

          setTimeout(() => {
            if (result.success && result.data && result.data.length > 0) {
              this.activities = result.data;
              this.initialized = true;
              this.renderActivities('refreshAll');
            } else {
              this.showEmptyState();
            }
          }, remainingTime);
        })
        .catch(error => {
          console.error('Error loading fees activities:', error);


          const endTime = new Date().getTime();
          const elapsedTime = endTime - startTime;
          const remainingTime = Math.max(0, minLoadingTime - elapsedTime);

          setTimeout(() => {
            this.showError('Failed to load payment activities. Please try again.');
          }, remainingTime);
        });
    }

    startPeriodicRefresh() {

      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
      }


      this.refreshTimer = setInterval(() => {
        this.refreshData();
      }, this.refreshInterval * 1000);


      const refreshButton = document.getElementById('fees-activity-refresh-btn');
      if (refreshButton) {
        refreshButton.addEventListener('click', () => {
          this.refreshData();


          refreshButton.querySelector('i').classList.add('rotate-animation');
          setTimeout(() => {
            refreshButton.querySelector('i').classList.remove('rotate-animation');
          }, 1000);
        });
      }
    }

    refreshData() {
      fetch(`/api/fees/recent-payments/${this.schoolId}/${this.limit}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
          }
          return response.json();
        })
        .then(result => {
          if (result.success && result.data) {

            const newActivities = this.getNewActivities(result.data);


            this.activities = result.data;


            if (newActivities.length > 0) {
              this.renderActivities('newItems', newActivities);
            } else {
              this.renderActivities('refresh');
            }
          }
        })
        .catch(error => {
          console.error('Error refreshing fees activities:', error);
        });
    }

    getNewActivities(newData) {

      if (!this.activities.length) {
        return newData;
      }


      const existingIds = this.activities.map(activity => activity.id);


      return newData.filter(activity => !existingIds.includes(activity.id));
    }

    renderActivities(mode = 'refresh', newItems = []) {
      if (!this.activities.length) {
        this.showEmptyState();
        return;
      }


      const fragment = document.createDocumentFragment();
      const feedContainer = document.createElement('div');
      feedContainer.className = 'fees-activity-feed';


      this.activities.forEach(activity => {
        const isNew = newItems.some(item => item.id === activity.id);
        const activityItem = this.createActivityItem(activity, isNew || mode === 'refreshAll');
        feedContainer.appendChild(activityItem);
      });

      fragment.appendChild(feedContainer);


      this.container.innerHTML = '';
      this.container.appendChild(fragment);
    }

    createActivityItem(activity, isNew = false) {
      const div = document.createElement('div');
      div.className = `activity-item d-sm-flex align-items-center justify-content-between mb-3 p-2 rounded ${
        isNew ? 'new-payment-highlight animate__animated animate__fadeInDown animate__faster' : ''
      }`;

      div.innerHTML = `
        <div class="d-flex align-items-center overflow-hidden me-2 mb-2 mb-sm-0">
          <span class="bg-success-transparent avatar avatar-md me-3 rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center">
            <i class="ti ti-cash fs-18"></i>
          </span>
          <div class="overflow-hidden">
            <h6 class="text-truncate mb-1 fw-semibold">${activity.student_name} - ${this.formatCurrency(
        activity.amount
      )}</h6>
            <p class="mb-1 text-muted small"><i class="ti ti-school me-1"></i>${activity.class}</p>
            <p class="mb-0 text-muted small"><i class="ti ti-notes me-1"></i>${activity.narration || 'Fees Payment'}</p>
          </div>
        </div>
        <div class="text-end flex-shrink-0">
          <span class="badge bg-light text-dark border">
            <i class="ti ti-clock me-1"></i>${activity.time_ago}
          </span>
        </div>
      `;

      return div;
    }

    showEmptyState() {
      this.container.innerHTML = `
        <div class="empty-state text-center p-4 animate__animated animate__fadeIn">
          <div class="mb-3">
            <i class="ti ti-credit-card fs-48 text-muted"></i>
          </div>
          <h6 class="text-muted">No Payment Activities</h6>
          <p class="text-muted small mb-0">Recent payment activities will appear here</p>
        </div>
      `;
    }

    showError(message) {
      this.container.innerHTML = `
        <div class="text-center p-4 animate__animated animate__fadeIn">
          <div class="mb-3 text-danger">
            <i class="ti ti-alert-circle fs-48"></i>
          </div>
          <h6 class="text-danger">Error Loading Activities</h6>
          <p class="text-muted small mb-3">${message}</p>
          <button id="retry-load-btn" class="btn btn-sm btn-outline-primary">
            <i class="ti ti-refresh me-1"></i> Retry
          </button>
        </div>
      `;


      const retryButton = document.getElementById('retry-load-btn');
      if (retryButton) {
        retryButton.addEventListener('click', () => {
          this.showLoading();
          this.loadInitialData();
        });
      }
    }

    formatCurrency(amount) {
      return (
        new Intl.NumberFormat('en-UG', {
          style: 'decimal',
          minimumFractionDigits: 0,
          maximumFractionDigits: 0
        }).format(amount) + ' UGX'
      );
    }


    destroy() {
      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
      }
    }
  }


  const feesActivityContainer = document.getElementById('fees-activity-feed-container');
  if (feesActivityContainer) {
    const schoolId = feesActivityContainer.dataset.schoolId;
    const limit = parseInt(feesActivityContainer.dataset.limit || '5', 10);
    const refreshInterval = parseInt(feesActivityContainer.dataset.refreshInterval || '60', 10);

    new FeesActivityFeed({
      containerId: 'fees-activity-feed-container',
      schoolId: schoolId,
      limit: limit,
      refreshInterval: refreshInterval
    });
  }
});
