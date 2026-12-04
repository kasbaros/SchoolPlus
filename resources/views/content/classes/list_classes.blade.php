@extends('layouts/contentNavbarLayout')

@section('title', 'Classes')

@section('page-style')
  <style>
    .pagination {
      --bs-pagination-padding-x: 0.75rem;
      --bs-pagination-padding-y: 0.375rem;
      --bs-pagination-font-size: 1rem;
      --bs-pagination-color: var(--bs-link-color);
      --bs-pagination-bg: var(--bs-body-bg);
      --bs-pagination-border-width: var(--bs-border-width);
      --bs-pagination-border-color: var(--bs-border-color);
      --bs-pagination-border-radius: var(--bs-border-radius);
      --bs-pagination-hover-color: var(--bs-link-hover-color);
      --bs-pagination-hover-bg: var(--bs-tertiary-bg);
      --bs-pagination-hover-border-color: var(--bs-border-color);
      --bs-pagination-focus-color: var(--bs-link-hover-color);
      --bs-pagination-focus-bg: var(--bs-secondary-bg);
      --bs-pagination-focus-box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
      --bs-pagination-active-color: #fff;
      --bs-pagination-active-bg: #0d6efd;
      --bs-pagination-active-border-color: #0d6efd;
      --bs-pagination-disabled-color: var(--bs-secondary-color);
      --bs-pagination-disabled-bg: var(--bs-secondary-bg);
      --bs-pagination-disabled-border-color: var(--bs-border-color);
      display: flex;
      padding-left: 0;
      list-style: none;
    }

    .page-link {
      position: relative;
      display: block;
      padding: var(--bs-pagination-padding-y) var(--bs-pagination-padding-x);
      font-size: var(--bs-pagination-font-size);
      color: var(--bs-pagination-color);
      text-decoration: none;
      background-color: var(--bs-pagination-bg);
      border: var(--bs-pagination-border-width) solid var(--bs-pagination-border-color);
      transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }

    .page-link:hover {
      z-index: 2;
      color: var(--bs-pagination-hover-color);
      background-color: var(--bs-pagination-hover-bg);
      border-color: var(--bs-pagination-hover-border-color);
    }

    .page-link:focus {
      z-index: 3;
      color: var(--bs-pagination-focus-color);
      background-color: var(--bs-pagination-focus-bg);
      outline: 0;
      box-shadow: var(--bs-pagination-focus-box-shadow);
    }

    .active > .page-link, .page-link.active {
      z-index: 3;
      color: var(--bs-pagination-active-color);
      background-color: var(--bs-pagination-active-bg);
      border-color: var(--bs-pagination-active-border-color);
    }

    .disabled > .page-link, .page-link.disabled {
      color: var(--bs-pagination-disabled-color);
      pointer-events: none;
      background-color: var(--bs-pagination-disabled-bg);
      border-color: var(--bs-pagination-disabled-border-color);
    }

    .page-item:not(:first-child) .page-link {
      margin-left: calc(var(--bs-border-width) * -1);
    }

    .page-item:first-child .page-link {
      border-top-left-radius: var(--bs-pagination-border-radius);
      border-bottom-left-radius: var(--bs-pagination-border-radius);
    }

    .page-item:last-child .page-link {
      border-top-right-radius: var(--bs-pagination-border-radius);
      border-bottom-right-radius: var(--bs-pagination-border-radius);
    }

    .pagination-lg {
      --bs-pagination-padding-x: 1.5rem;
      --bs-pagination-padding-y: 0.75rem;
      --bs-pagination-font-size: 1.25rem;
      --bs-pagination-border-radius: var(--bs-border-radius-lg);
    }

    .pagination-sm {
      --bs-pagination-padding-x: 0.5rem;
      --bs-pagination-padding-y: 0.25rem;
      --bs-pagination-font-size: 0.875rem;
      --bs-pagination-border-radius: var(--bs-border-radius-sm);
    }
  </style>
@endsection

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y sp-page">
    <x-sp.page-header eyebrow="Classes" title="All classes"
                      lede="Every class in the school with its short summary stats.">
      <x-slot:actions>
        <a href="{{ route('classes.index') }}" class="sp-button sp-quiet">
          <i class="bx bx-arrow-back" aria-hidden="true"></i> Back to Classes
        </a>
      </x-slot:actions>
    </x-sp.page-header>

    <!-- Flash Messages -->

    <div class="row">

      @foreach($classes as $class)
        <div class="col-xxl-3 col-xl-4 col-md-6 d-flex">
          <div class="card flex-fill">

            <!-- Card Header -->
            <div class="card-header d-flex align-items-center justify-content-between">
              <a href="#"
                 class="link-primary">{{ $class->getNameLevelAttribute() }}</a>
              <div class="d-flex align-items-center">
              <span
                class="badge badge-soft-{{ $class->active ? 'success' : 'danger' }} d-inline-flex align-items-center me-1">
                <i class="ti ti-circle-filled fs-5 me-1"></i>
                {{ $class->active ? 'Active' : 'Inactive' }}
              </span>
                <div class="dropdown">
                  <a href="#"
                     class="btn btn-white btn-icon btn-sm d-flex align-items-center justify-content-center rounded-circle p-0"
                     data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bx bx-dots-vertical fs-14"></i>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-right p-3">
                    <li>
                      <a class="dropdown-item rounded-1" href="{{ route('classes.show', $class->id) }}">
                        <i class="bx bx-menu me-2"></i>View Class
                      </a>
                    </li>
                    {{--                    <li>--}}
                    {{--                      <a class="dropdown-item rounded-1" href="{{ route('classes.edit', $class->id) }}">--}}
                    {{--                        <i class="ti ti-edit-circle me-2"></i>Edit--}}
                    {{--                      </a>--}}
                    {{--                    </li>--}}
                    {{--                    <li>--}}
                    {{--                      <a class="dropdown-item rounded-1" href="#" data-bs-toggle="modal"--}}
                    {{--                         data-bs-target="#delete-modal-{{ $class->id }}">--}}
                    {{--                        <i class="ti ti-trash-x me-2"></i>Delete--}}
                    {{--                      </a>--}}
                    {{--                    </li>--}}
                  </ul>
                </div>
              </div>
            </div>

            <!-- Card Body -->
            <div class="card-body">
              <div class="bg-light-300 rounded-2 p-3 mb-3">
                <div class="d-flex align-items-center">
                  <div class="ms-2">
                    <h5 class="mb-0"><a
                        href="{{ route('classes.show', $class->id) }}">{{ $class->getNameLevelAttribute() }}</a></h5>
                    <p>Class Teacher: </p>
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center justify-content-between gx-2">
                <div>
                  <p class="mb-0">Total Students</p>
                  <p class="text-dark">{{ $class->students_count }}</p>
                </div>
                <div>
                  <p class="mb-0">Created On</p>
                  <p class="text-dark">{{ $class->created_at->format('d M Y') }}</p>
                </div>
              </div>
            </div>

            <!-- Card Footer -->
            <div class="card-footer d-flex align-items-center justify-content-between">
              <div class="d-flex align-items-center">
                <span class="avatar avatar-rounded">
									<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24"
                       style="fill: rgba(0, 0, 0, 1);transform: ;msFilter:;"><circle cx="12" cy="4" r="2"></circle><path
                      d="M15 7H9a1 1 0 0 0-1 1v7h2v7h4v-7h2V8a1 1 0 0 0-1-1z"></path></svg>
									<span
                    class="position-absolute top-0 start-100 translate-middle badge bg-secondary rounded-pill shadow-lg">{{ $class->males }}

									</span>
								</span>
                <span class="avatar avatar-rounded">
									<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24"
                       style="fill: rgba(0, 0, 0, 1);transform: ;msFilter:;"><circle cx="12" cy="4" r="2"></circle><path
                      d="M14.948 7.684A.997.997 0 0 0 14 7h-4a.998.998 0 0 0-.948.684l-2 6 1.775.593L8 18h2v4h4v-4h2l-.827-3.724 1.775-.593-2-5.999z"></path></svg>
									<span
                    class="position-absolute top-0 start-100 translate-middle badge bg-secondary rounded-pill shadow-lg">{{ $class->females }}

									</span>
								</span>
              </div>
              <a href="{{ route('classes.show', $class->id) }}"
                 class=" btn btn-outline-dark btn-sm fw-semibold">Details</a>
            </div>

          </div>
        </div>
      @endforeach

      <!-- Handle no classes found -->
      @if($classes->isEmpty())
        <p class="text-center">No classes found.</p>
      @endif

    </div>

    <!-- Pagination Links -->
    <div class="d-flex justify-content-center mt-4">
      {{ $classes->links() }}
    </div>

  </div>

@endsection

