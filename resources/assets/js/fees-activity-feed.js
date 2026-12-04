
document.addEventListener('DOMContentLoaded', function() {
  class FeesActivityFeed {
    constructor(options) {
      this.container = document.getElementById(options.containerId);
      this.schoolId = options.schoolId || document.body.dataset.schoolId;
      this.limit = options.limit || 5;
      this.activities = [];
      this.initialized = false;
      this.websocketConnected = false;
      this.refreshInterval = options.refreshInterval || 60;
      this.refreshTimer = null;
      this.isLoading = false;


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


      setTimeout(() => {
        this.loadInitialData();
      }, 500);


      this.setupWebsocketListener();


      this.startFallbackRefresh();
    }

    showLoading() {
      this.isLoading = true;
      this.container.innerHTML = `
        <div class="loading-container text-center p-4">
          <div class="d-flex justify-content-center mb-3">
            <div class="spinner-border text-primary" role="status" style="width: 2rem; height: 2rem;">
              <span class="visually-hidden">Loading...</span>
            </div>
          </div>
          <p class="mb-2 fw-medium">Loading recent payment activities...</p>
          <div class="progress" style="height: 4px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                 role="progressbar"
                 style="width: 100%">
            </div>
          </div>
        </div>
      `;
    }

    showRefreshLoading() {

      const loadingOverlay = document.createElement('div');
      loadingOverlay.className = 'loading-overlay position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center';
      loadingOverlay.style.backgroundColor = 'rgba(255, 255, 255, 0.8)';
      loadingOverlay.style.zIndex = '10';
      loadingOverlay.innerHTML = `
        <div class="text-center">
          <div class="spinner-border text-primary mb-2" role="status">
            <span class="visually-hidden">Refreshing...</span>
          </div>
          <small class="text-muted">Refreshing...</small>
        </div>
      `;


      if (this.container.style.position !== 'relative') {
        this.container.style.position = 'relative';
      }

      this.container.appendChild(loadingOverlay);


      setTimeout(() => {
        if (loadingOverlay && loadingOverlay.parentNode) {
          loadingOverlay.remove();
        }
      }, 1500);
    }

    loadInitialData() {
      const startTime = Date.now();
      const minLoadingTime = 1200;

      fetch(`/api/fees/recent-payments/${this.schoolId}/${this.limit}`)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
          }
          return response.json();
        })
        .then(result => {
          const elapsedTime = Date.now() - startTime;
          const remainingTime = Math.max(0, minLoadingTime - elapsedTime);

          setTimeout(() => {
            this.isLoading = false;
            if (result.success && result.data && result.data.length > 0) {
              this.activities = result.data;
              this.initialized = true;
              this.renderActivities(true, 'initial');
            } else {
              this.showEmptyState();
            }
          }, remainingTime);
        })
        .catch(error => {
          console.error('Error loading fees activities:', error);
          const elapsedTime = Date.now() - startTime;
          const remainingTime = Math.max(0, minLoadingTime - elapsedTime);

          setTimeout(() => {
            this.isLoading = false;
            this.showError('Failed to load payment activities. Please try again.');
          }, remainingTime);
        });
    }

    setupWebsocketListener() {
      try {
        const hasEcho = typeof window !== 'undefined' &&
                        window.Echo !== undefined &&
                        window.Echo !== null;

        if (hasEcho) {
          window.Echo.channel(`fees.payments.${this.schoolId}`)
            .listen('.payment.received', event => {
              console.log('New payment received:', event);
              this.websocketConnected = true;
              this.handleNewPayment(event.payment);
            })
            .subscribed(() => {
              console.log(`Subscribed to WebSocket channel: fees.payments.${this.schoolId}`);
              this.websocketConnected = true;

              if (this.refreshTimer) {
                clearInterval(this.refreshTimer);
                this.refreshTimer = null;
              }

              const backupInterval = this.refreshInterval * 2;
              this.refreshTimer = setInterval(() => {
                this.loadNewPayments();
              }, backupInterval * 1000);
            })
            .error(err => {
              console.error('WebSocket connection error:', err);
              this.websocketConnected = false;
              this.startFallbackRefresh();
            });
        } else {
          console.warn('Laravel Echo not available - using periodic refresh instead.');
          this.websocketConnected = false;
          this.startFallbackRefresh();
        }
      } catch (error) {
        console.warn('Error setting up WebSocket listener:', error);
        this.websocketConnected = false;
        this.startFallbackRefresh();
      }
    }

    startFallbackRefresh() {
      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
        this.refreshTimer = null;
      }

      if (this.refreshInterval > 0) {
        this.refreshTimer = setInterval(() => {
          this.loadNewPayments();
        }, this.refreshInterval * 1000);
        console.log(`Started fallback refresh every ${this.refreshInterval} seconds`);
      }
    }

    loadNewPayments() {
      if (this.isLoading) return;

      const since = this.activities.length > 0 ? this.activities[0].date : null;
      const url = since
        ? `/api/fees/recent-payments/${this.schoolId}/${this.limit}?since=${since}`
        : `/api/fees/recent-payments/${this.schoolId}/${this.limit}`;

      const cacheBuster = `&_=${Date.now()}`;
      const finalUrl = url + (url.includes('?') ? cacheBuster : cacheBuster.replace('&', '?'));

      fetch(finalUrl)
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
          }
          return response.json();
        })
        .then(result => {
          if (result.success && result.data && result.data.length > 0) {
            result.data.forEach(payment => this.handleNewPayment(payment, true));
            console.log(`Loaded ${result.data.length} new payments`);
          } else if (this.activities.length === 0) {
            this.loadInitialData();
          }
        })
        .catch(error => {
          console.error('Error fetching new payments:', error);
        });
    }

    handleNewPayment(payment, animate = true) {

      if (this.activities.some(activity => activity.id === payment.id)) {
        return;
      }


      this.activities.unshift(payment);


      if (this.activities.length > this.limit) {
        this.activities.pop();
      }


      this.renderActivities(animate, 'new');


      this.playNotificationSound();
    }

    renderActivities(animate = false, animationType = 'none') {
      if (!this.container) return;

      if (this.activities.length === 0) {
        this.showEmptyState();
        return;
      }

      let html = '';

      this.activities.forEach((activity, index) => {
        const timeAgo = activity.time_ago || this.formatTimeAgo(activity.date);


        let animationClass = '';
        let animationDelay = '';

        if (animate) {
          if (animationType === 'initial') {

            animationClass = 'animate__animated animate__fadeInUp';
            animationDelay = `animation-delay: ${index * 100}ms;`;
          } else if (animationType === 'new' && index === 0) {

            animationClass = 'animate__animated animate__fadeInDown animate__faster new-payment-highlight';
          }
        }

        html += `
          <div class="activity-item d-sm-flex align-items-center justify-content-between mb-3 p-2 rounded ${animationClass}"
               style="${animationDelay}"
               data-payment-id="${activity.id}">
            <div class="d-flex align-items-center overflow-hidden me-2 mb-2 mb-sm-0">
              <span class="bg-success-transparent avatar avatar-md me-3 rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center">
                <i class="ti ti-cash fs-18"></i>
              </span>
              <div class="overflow-hidden">
                <h6 class="text-truncate mb-1 fw-semibold">${activity.student_name} - ${this.formatCurrency(activity.amount)}</h6>
                <p class="mb-1 text-muted small"><i class="ti ti-school me-1"></i>${activity.class}</p>
                <p class="mb-0 text-muted small"><i class="ti ti-notes me-1"></i>${activity.narration || 'Fees Payment'}</p>
              </div>
            </div>
            <div class="text-end flex-shrink-0">
              <span class="badge bg-light text-dark border">
                <i class="ti ti-clock me-1"></i>${timeAgo}
              </span>
            </div>
          </div>
        `;
      });

      this.container.innerHTML = html;


      if (animate) {
        setTimeout(() => {
          const items = this.container.querySelectorAll('.animate__animated');
          items.forEach(item => {
            item.classList.remove('animate__animated', 'animate__fadeInUp', 'animate__fadeInDown', 'animate__faster');
          });
        }, 2000);
      }
    }

    showEmptyState() {
      this.container.innerHTML = `
        <div class="empty-state text-center p-4">
          <div class="mb-3">
            <i class="ti ti-credit-card fs-48 text-muted"></i>
          </div>
          <h6 class="text-muted">No Payment Activities</h6>
          <p class="text-muted small mb-0">Recent payment activities will appear here</p>
        </div>
      `;
    }

    showError(message) {
      if (!this.container) return;
      this.container.innerHTML = `
        <div class="alert alert-warning text-center border-0">
          <i class="ti ti-alert-circle me-2"></i>
          ${message}
        </div>
      `;
    }


    manualRefresh() {
      if (this.isLoading) return;

      console.log('Manual refresh triggered');
      this.showRefreshLoading();


      setTimeout(() => {
        this.loadInitialData();
      }, 800);
    }

    playNotificationSound() {
      try {
        let sound = document.getElementById('payment-notification-sound');
        if (!sound) {
          sound = document.createElement('audio');
          sound.id = 'payment-notification-sound';
          sound.src = '/assets/sounds/notification.mp3';
          sound.style.display = 'none';
          document.body.appendChild(sound);
        }
        sound.play().catch(e => {
          console.log('Could not play notification sound:', e);
        });
      } catch (e) {
        console.error('Error playing notification sound:', e);
      }
    }

    formatTimeAgo(dateString) {
      const date = new Date(dateString);
      const now = new Date();
      const diffMs = now - date;
      const diffSec = Math.floor(diffMs / 1000);
      const diffMin = Math.floor(diffSec / 60);
      const diffHour = Math.floor(diffMin / 60);
      const diffDay = Math.floor(diffHour / 24);

      if (diffSec < 60) return 'Just now';
      if (diffMin < 60) return `${diffMin} min${diffMin > 1 ? 's' : ''} ago`;
      if (diffHour < 24) return `${diffHour} hour${diffHour > 1 ? 's' : ''} ago`;
      if (diffDay < 7) return `${diffDay} day${diffDay > 1 ? 's' : ''} ago`;
      return date.toLocaleDateString();
    }

    formatCurrency(amount) {
      return new Intl.NumberFormat('en-UG', {
        style: 'currency',
        currency: 'UGX',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
      }).format(amount);
    }

    destroy() {
      if (window.Echo) {
        try {
          window.Echo.leave(`fees.payments.${this.schoolId}`);
        } catch (error) {
          console.error('Error leaving WebSocket channel:', error);
        }
      }

      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
        this.refreshTimer = null;
      }

      this.activities = [];
      this.websocketConnected = false;
      this.initialized = false;
      this.isLoading = false;
    }
  }


  try {
    const feedContainer = document.getElementById('fees-activity-feed');

    if (!feedContainer) {
      console.log('Fees activity feed container not found. Skipping initialization.');
      return;
    }

    const schoolId = feedContainer.dataset.schoolId || null;
    const refreshInterval = parseInt(feedContainer.dataset.refreshInterval) || 10;
    const limit = parseInt(feedContainer.dataset.limit) || 5;

    if (!schoolId) {
      console.warn('No school ID found for fees activity feed');
      feedContainer.innerHTML = `
        <div class="alert alert-warning text-center border-0">
          <i class="ti ti-alert-circle me-2"></i>
          School ID is missing. Unable to load activity feed.
        </div>
      `;
      return;
    }


    const feesActivityFeed = new FeesActivityFeed({
      containerId: 'fees-activity-feed',
      schoolId: schoolId,
      limit: limit,
      refreshInterval: refreshInterval
    });


    const refreshButton = document.getElementById('refresh-fees-activity');
    if (refreshButton) {
      refreshButton.addEventListener('click', (e) => {
        e.preventDefault();


        refreshButton.classList.add('rotate-animation');
        setTimeout(() => {
          refreshButton.classList.remove('rotate-animation');
        }, 1000);


        feesActivityFeed.manualRefresh();
      });
      console.log('Refresh button event listener added successfully');
    }


    window.addEventListener('beforeunload', () => {
      if (feesActivityFeed) {
        feesActivityFeed.destroy();
      }
    });

  } catch (error) {
    console.error('Error initializing fees activity feed:', error);
    const container = document.getElementById('fees-activity-feed');
    if (container) {
      container.innerHTML = `
        <div class="alert alert-danger text-center border-0">
          <i class="ti ti-alert-circle me-2"></i>
          Error initializing activity feed: ${error.message || 'Unknown error'}
        </div>
      `;
    }
  }
});
