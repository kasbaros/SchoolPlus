{{--@extends('layouts/contentNavbarLayout')--}}

{{--@section('title', 'Contact Student - ' . $student->first_name . ' ' . $student->surname)--}}

{{--@section('content')--}}
{{--  <div class="container-fluid">--}}
{{--    @include('_partials._page-header', [--}}
{{--        'pageTitle' => 'Contact Student',--}}
{{--        'breadcrumbs' => [--}}
{{--            ['text' => 'Students', 'url' => route('students.index')],--}}
{{--            ['text' => $student->first_name . ' ' . $student->surname, 'url' => route('students.show', $student->id)],--}}
{{--            ['text' => 'Contact', 'url' => '#'],--}}
{{--        ],--}}
{{--        'headerMessage' => 'Send communication to student or parent/guardian',--}}
{{--        'iconToDisplay' => 'fas fa-phone',--}}
{{--    ])--}}


{{--    <div class="row">--}}
{{--      <div class="col-md-8">--}}
{{--        <div class="card">--}}
{{--          <div class="card-header">--}}
{{--            <h5 class="mb-0">Send Contact</h5>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <form action="{{ route('students.contact.send', $student->id) }}" method="POST">--}}
{{--              @csrf--}}

{{--              <div class="mb-3">--}}
{{--                <label for="contact_type" class="form-label">Contact Method</label>--}}
{{--                <select name="contact_type" id="contact_type" class="form-select" required>--}}
{{--                  <option value="">Select contact method</option>--}}
{{--                  <option value="sms">SMS Message</option>--}}
{{--                  <option value="email">Email</option>--}}
{{--                  <option value="call">Phone Call Log</option>--}}
{{--                </select>--}}
{{--              </div>--}}

{{--              <div class="mb-3" id="subject_field" style="display: none;">--}}
{{--                <label for="subject" class="form-label">Subject</label>--}}
{{--                <input type="text" name="subject" id="subject" class="form-control" maxlength="100">--}}
{{--              </div>--}}

{{--              <div class="mb-3" id="message_field">--}}
{{--                <label for="message" class="form-label">Message</label>--}}
{{--                <textarea name="message" id="message" class="form-control" rows="5" maxlength="500"></textarea>--}}
{{--                <div class="form-text">Maximum 500 characters</div>--}}
{{--              </div>--}}

{{--              <div class="d-flex gap-2">--}}
{{--                <button type="submit" class="btn btn-primary">--}}
{{--                  <i class="fas fa-paper-plane me-2"></i>Send Contact--}}
{{--                </button>--}}
{{--                <a href="{{ route('students.show', $student->id) }}" class="btn btn-outline-secondary">Cancel</a>--}}
{{--              </div>--}}
{{--            </form>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}

{{--      <div class="col-md-4">--}}
{{--        <div class="card">--}}
{{--          <div class="card-header">--}}
{{--            <h6 class="mb-0">Student Information</h6>--}}
{{--          </div>--}}
{{--          <div class="card-body">--}}
{{--            <div class="mb-3">--}}
{{--              <strong>Name:</strong><br>--}}
{{--              {{ $student->first_name }} {{ $student->surname }}--}}
{{--            </div>--}}
{{--            <div class="mb-3">--}}
{{--              <strong>Class:</strong><br>--}}
{{--              {{ $student->class->level_name ?? 'N/A' }} - {{ $student->class->name ?? 'N/A' }}--}}
{{--            </div>--}}
{{--            <div class="mb-3">--}}
{{--              <strong>Parent/Guardian:</strong><br>--}}
{{--              {{ $student->parent_guardian ?? 'Not specified' }}--}}
{{--            </div>--}}
{{--            <div class="mb-3">--}}
{{--              <strong>Contact Number:</strong><br>--}}
{{--              {{ $student->parent_guardian_contact ?? 'Not specified' }}--}}
{{--            </div>--}}
{{--          </div>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </div>--}}

{{--  @push('scripts')--}}
{{--    <script>--}}
{{--      document.getElementById('contact_type').addEventListener('change', function() {--}}
{{--        const contactType = this.value;--}}
{{--        const subjectField = document.getElementById('subject_field');--}}
{{--        const messageField = document.getElementById('message_field');--}}
{{--        const messageInput = document.getElementById('message');--}}
{{--        const subjectInput = document.getElementById('subject');--}}

{{--        if (contactType === 'email') {--}}
{{--          subjectField.style.display = 'block';--}}
{{--          subjectInput.required = true;--}}
{{--          messageInput.required = true;--}}
{{--          messageField.style.display = 'block';--}}
{{--        } else if (contactType === 'sms') {--}}
{{--          subjectField.style.display = 'none';--}}
{{--          subjectInput.required = false;--}}
{{--          messageInput.required = true;--}}
{{--          messageField.style.display = 'block';--}}
{{--        } else if (contactType === 'call') {--}}
{{--          subjectField.style.display = 'none';--}}
{{--          messageField.style.display = 'block';--}}
{{--          subjectInput.required = false;--}}
{{--          messageInput.required = false;--}}
{{--          messageInput.placeholder = 'Call notes (optional)';--}}
{{--        } else {--}}
{{--          subjectField.style.display = 'none';--}}
{{--          messageField.style.display = 'none';--}}
{{--          subjectInput.required = false;--}}
{{--          messageInput.required = false;--}}
{{--        }--}}
{{--      });--}}
{{--    </script>--}}
{{--  @endpush--}}
{{--@endsection--}}


@php use Carbon\Carbon; @endphp
@extends('layouts/contentNavbarLayout')

@section('title', 'Contact - ' . $student->first_name . ' ' . $student->surname)

@section('vendor-style')
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endsection

@section('vendor-script')
  <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
@endsection

@section('content')
  <div class="container-fluid sp-page">
    @include('_partials._page-header', [
        'pageTitle' => 'Student Contact',
        'breadcrumbs' => [
            ['text' => 'Students', 'url' => route('students.index')],
            ['text' => $student->first_name . ' ' . $student->surname, 'url' => route('students.show', $student->id)],
            ['text' => 'Contact', 'url' => '#'],
        ],
        'headerMessage' => 'Send message to ' . $student->first_name . ' ' . $student->surname . ' or their parent/guardian',
        'iconToDisplay' => 'fas fa-comments',
    ])


    <div class="row">
      <div class="col-md-8">
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0">
              <i class="fas fa-paper-plane me-2"></i>Send Message
            </h5>
          </div>
          <div class="card-body">
            <form action="{{ route('students.contact.send', $student->id) }}" method="POST" id="contactForm">
              @csrf

              <!-- Contact Type -->
              <div class="mb-3">
                <label for="contact_type" class="form-label">Contact Method</label>
                <div class="form-check-group">
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="contact_type" id="contact_sms" value="sms"
                           checked>
                    <label class="form-check-label" for="contact_sms">
                      <i class="fas fa-sms me-1"></i>SMS
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="contact_type" id="contact_email" value="email">
                    <label class="form-check-label" for="contact_email">
                      <i class="fas fa-envelope me-1"></i>Email
                    </label>
                  </div>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="contact_type" id="contact_call" value="call">
                    <label class="form-check-label" for="contact_call">
                      <i class="fas fa-phone me-1"></i>Phone Call
                    </label>
                  </div>
                </div>
              </div>

              <!-- Recipient Info -->
              <div class="mb-3">
                <div class="spn-note mb-3" id="recipient-info"><i class="bx bx-send"></i><div>
                  <div id="sms-info">
                    <strong>SMS will be sent to:</strong>
                    @if($student->parent_guardian_contact)
                      {{ $student->parent_guardian_contact }}
                    @else
                      <span class="text-danger">No parent contact number available</span>
                    @endif
                  </div>
                  <div id="email-info" style="display: none;">
                    <strong>Email will be sent to:</strong>
                    @if($student->email)
                      {{ $student->email }}
                    @else
                      <span class="text-danger">No email address available</span>
                    @endif
                  </div>
                  <div id="call-info" style="display: none;">
                    <strong>Call to be made to:</strong>
                    @if($student->parent_guardian_contact)
                      {{ $student->parent_guardian_contact }}
                    @else
                      <span class="text-danger">No contact number available</span>
                    @endif
                  </div>
                </div></div>
              </div>

              <!-- Template Selection -->
              <div class="mb-3" id="template-section">
                <label for="template" class="form-label">Use Template (Optional)</label>
                <select class="form-select" id="template" name="template">
                  <option value="">Select a template...</option>
                  @foreach($templates as $key => $template)
                    <option value="{{ $key }}">{{ $template['name'] }}</option>
                  @endforeach
                </select>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="use_template" name="use_template" value="1">
                  <label class="form-check-label" for="use_template">
                    Use selected template
                  </label>
                </div>
              </div>

              <!-- Subject (Email only) -->
              <div class="mb-3" id="subject-section" style="display: none;">
                <label for="subject" class="form-label">Subject</label>
                <input type="text" class="form-control" id="subject" name="subject" maxlength="100">
              </div>

              <!-- Message -->
              <div class="mb-3">
                <label for="message" class="form-label">
                  Message
                  <span class="text-muted" id="char-count">(0/500 characters)</span>
                </label>
                <textarea class="form-control" id="message" name="message" rows="5" maxlength="500" required></textarea>
                <div class="form-text">
                  <span id="sms-help">SMS messages should be concise and clear.</span>
                  <span id="email-help" style="display: none;">Email messages can be more detailed.</span>
                  <span id="call-help" style="display: none;">Note the reason for the call and any important points to discuss.</span>
                </div>
              </div>

              <!-- Template Preview -->
              <div class="mb-3" id="template-preview" style="display: none;">
                <label class="form-label">Template Preview</label>
                <div class="alert alert-secondary" id="template-content"></div>
              </div>

              <div class="d-flex justify-content-between">
                <a href="{{ route('students.show', $student->id) }}" class="sp-button sp-quiet">
                  <i class="fas fa-arrow-left me-2"></i>Back to Student
                </a>
                <button type="submit" class="sp-button sp-go" id="send-btn">
                  <i class="fas fa-paper-plane me-2"></i>
                  <span id="send-text">Send SMS</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <!-- Student Info -->
        <div class="card mb-3">
          <div class="card-header">
            <h6 class="mb-0">
              <i class="fas fa-user me-2"></i>Student Information
            </h6>
          </div>
          <div class="card-body">
            <div class="mb-2">
              <strong>Name:</strong> {{ $student->first_name }} {{ $student->surname }}
            </div>
            <div class="mb-2">
              <strong>Class:</strong> {{ $student->class->name ?? 'Not assigned' }}
            </div>
            <div class="mb-2">
              <strong>Parent Contact:</strong>
              @if($student->parent_guardian_contact)
                {{ $student->parent_guardian_contact }}
              @else
                <span class="text-muted">Not provided</span>
              @endif
            </div>
            <div class="mb-2">
              <strong>Email:</strong>
              @if($student->email)
                {{ $student->email }}
              @else
                <span class="text-muted">Not provided</span>
              @endif
            </div>
          </div>
        </div>

        <!-- Recent Contacts -->
        <div class="card">
          <div class="card-header">
            <h6 class="mb-0">
              <i class="fas fa-history me-2"></i>Recent Contacts
            </h6>
          </div>
          <div class="card-body">
            @if($recentContacts->isEmpty())
              <p class="text-muted text-center">No recent contacts</p>
            @else
              @foreach($recentContacts->take(5) as $contact)
                <div class="d-flex align-items-center mb-2">
                  <div class="me-2">
                    @if($contact->contact_type === 'sms')
                      <i class="fas fa-sms text-primary"></i>
                    @elseif($contact->contact_type === 'email')
                      <i class="fas fa-envelope text-info"></i>
                    @else
                      <i class="fas fa-phone text-success"></i>
                    @endif
                  </div>
                  <div class="flex-grow-1">
                    <div class="small">
                      <strong>{{ ucfirst($contact->contact_type) }}</strong>
                      <span
                        class="badge bg-{{ $contact->status === 'delivered' ? 'success' : ($contact->status === 'failed' ? 'danger' : 'warning') }} ms-1">
                      {{ $contact->status }}
                    </span>
                    </div>
                    <div class="text-muted small">
                      {{ $contact->created_at->format('M d, H:i') }}
                      by {{ $contact->sentBy->first_name }} {{ $contact->sentBy->last_name }}
                    </div>
                  </div>
                </div>
              @endforeach
              @if($recentContacts->count() > 5)
                <div class="text-center mt-2">
                  <button class="sp-button sp-quiet sp-sm" onclick="loadMoreContacts()">
                    View All ({{ $recentContacts->count() }})
                  </button>
                </div>
              @endif
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Templates Data for JavaScript -->
  <script type="application/json" id="templates-data">
    @json($templates)
  </script>

@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const contactTypeRadios = document.querySelectorAll('input[name="contact_type"]');
      const messageTextarea = document.getElementById('message');
      const charCount = document.getElementById('char-count');
      const templateSelect = document.getElementById('template');
      const useTemplateCheckbox = document.getElementById('use_template');
      const templatePreview = document.getElementById('template-preview');
      const templateContent = document.getElementById('template-content');
      const sendBtn = document.getElementById('send-btn');
      const sendText = document.getElementById('send-text');

      const templatesData = JSON.parse(document.getElementById('templates-data').textContent);

      contactTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
          updateContactTypeUI(this.value);
        });
      });

      messageTextarea.addEventListener('input', function() {
        const count = this.value.length;
        charCount.textContent = `(${count}/500 characters)`;

        if (count > 450) {
          charCount.classList.add('text-warning');
        } else {
          charCount.classList.remove('text-warning');
        }
      });

      templateSelect.addEventListener('change', function() {
        updateTemplatePreview();
      });

      useTemplateCheckbox.addEventListener('change', function() {
        updateTemplatePreview();
      });

      function updateContactTypeUI(contactType) {
        document.getElementById('sms-info').style.display = contactType === 'sms' ? 'block' : 'none';
        document.getElementById('email-info').style.display = contactType === 'email' ? 'block' : 'none';
        document.getElementById('call-info').style.display = contactType === 'call' ? 'block' : 'none';

        document.getElementById('sms-help').style.display = contactType === 'sms' ? 'inline' : 'none';
        document.getElementById('email-help').style.display = contactType === 'email' ? 'inline' : 'none';
        document.getElementById('call-help').style.display = contactType === 'call' ? 'inline' : 'none';

        document.getElementById('subject-section').style.display = contactType === 'email' ? 'block' : 'none';

        sendText.textContent = contactType === 'sms' ? 'Send SMS' :
          contactType === 'email' ? 'Send Email' : 'Log Call';

        document.getElementById('template-section').style.display =
          contactType === 'call' ? 'none' : 'block';
      }

      function updateTemplatePreview() {
        const selectedTemplate = templateSelect.value;
        const useTemplate = useTemplateCheckbox.checked;

        if (selectedTemplate && useTemplate && templatesData[selectedTemplate]) {
          const template = templatesData[selectedTemplate].template;

          const previewText = template
            .replace('{student_name}', '{{ $student->first_name }} {{ $student->surname }}')
            .replace('{school_name}', '{{ auth()->user()->school->name }}')
            .replace('{amount}', '0.00')
            .replace('{due_date}', new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toLocaleDateString())
            .replace('{days_overdue}', '0')
            .replace('{days_absent}', '0')
            .replace('{message}', '[Your custom message]');

          templateContent.textContent = previewText;
          templatePreview.style.display = 'block';

          if (!messageTextarea.value.trim()) {
            messageTextarea.value = previewText;
            messageTextarea.dispatchEvent(new Event('input'));
          }
        } else {
          templatePreview.style.display = 'none';
        }
      }

      document.getElementById('contactForm').addEventListener('submit', function(e) {
        const contactType = document.querySelector('input[name="contact_type"]:checked').value;
        const message = messageTextarea.value.trim();

        if (!message) {
          e.preventDefault();
          return;
        }

        if (contactType === 'email' && !document.getElementById('subject').value.trim()) {
          e.preventDefault();
          return;
        }

        @if(!$student->parent_guardian_contact)
        if (contactType === 'sms' || contactType === 'call') {
          e.preventDefault();
          return;
        }
        @endif

          @if(!$student->email)
        if (contactType === 'email') {
          e.preventDefault();
          return;
        }
        @endif

      });

      updateContactTypeUI('sms');
    });

    function loadMoreContacts() {
      window.location.href = "{{ route('students.show', $student->id) }}#contacts";
    }
  </script>
@endsection
