@extends('layouts.app')

@section('title', 'My Profile - Store Manager')

@push('styles')
    <style>
        /* ===== photo upload box (same look as the branch logo box) ===== */
        .image-upload-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 180px;
            padding: 1rem;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f9fafb;
            transition: border-color 0.15s, background-color 0.15s;
        }

        .image-upload-wrapper:hover,
        .image-upload-wrapper.dragover {
            border-color: #2563eb;
            background: #eff6ff;
        }

        /* the real file input covers the whole box: click anywhere or drop a file on it */
        .image-upload-wrapper input[type='file'] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 1;
        }

        .upload-content {
            pointer-events: none;
        }

        .image-preview-container {
            position: relative;
            z-index: 2;
            display: inline-block;
            pointer-events: none;
            /* a click on the photo opens the file picker to change it */
        }

        .image-preview-container img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #fff;
            box-shadow: 0 2px 8px rgba(16, 24, 40, 0.18);
        }

        .btn-remove {
            position: absolute;
            top: 0;
            right: 0;
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            display: grid;
            place-items: center;
            cursor: pointer;
            pointer-events: auto;
            /* the X can be clicked */
            z-index: 3;
        }

        .btn-remove:hover {
            background: #dc2626;
        }
    </style>
@endpush

@section('content')
    @php
        // after a wrong password the page opens on the password tab
        $openPw = $errors->has('current_password') || $errors->has('password');
    @endphp

    <div class="mb-3">
        <h3 class="fw-bold text-dark mb-0">My Profile</h3>
        <span class="text-muted small">Your details, your photo and your password.</span>
    </div>

    {{-- the error list is shown by the layout, so it is not repeated here --}}

    <div class="row g-2">

        {{-- details --}}
        <div class="col-lg-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        @if ($user->avatar)
                            <img src="{{ $user->avatarUrl() }}" class="rounded-circle" width="72" height="72"
                                style="object-fit: cover;" alt="">
                        @else
                            <span
                                class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold"
                                style="width: 72px; height: 72px; font-size: 1.8rem;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                        @endif
                        <div>
                            <div class="fw-bold fs-5">{{ $user->name }}</div>
                            <span
                                class="badge {{ $user->isAdmin() ? 'bg-primary' : 'bg-secondary' }}">{{ ucfirst($user->role) }}</span>
                            <div class="text-muted small mt-1">
                                Last login: {{ $user->last_login_at ? $user->last_login_at->format('d-m-Y H:i') : '-' }}
                            </div>
                        </div>
                    </div>

                    {{-- ONE form for both tabs: the controller saves the profile and, when a new password is typed, the password --}}
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data"
                        autocomplete="off">
                        @csrf
                        @method('PUT')

                        {{-- 1 = the photo was removed with the X button --}}
                        <input type="hidden" name="remove_avatar" id="removeAvatar" value="0">

                        <!-- ផ្នែកប៊ូតុង Tabs -->
                        <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $openPw ? '' : 'active' }}" id="profile-tab"
                                    data-bs-toggle="tab" data-bs-target="#profile_page" type="button" role="tab"
                                    aria-controls="profile_page" aria-selected="{{ $openPw ? 'false' : 'true' }}">
                                    Profile Info
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $openPw ? 'active' : '' }}" id="password-tab"
                                    data-bs-toggle="tab" data-bs-target="#change_pw" type="button" role="tab"
                                    aria-controls="change_pw" aria-selected="{{ $openPw ? 'true' : 'false' }}">
                                    Change Password
                                </button>
                            </li>
                        </ul>

                        <!-- ផ្នែកបង្ហាញទិន្នន័យតាម Tab នីមួយៗ -->
                        <div class="tab-content" id="profileTabsContent">

                            <!-- Tab ទី ១: Profile -->
                            <div class="tab-pane fade {{ $openPw ? '' : 'show active' }}" id="profile_page"
                                role="tabpanel" aria-labelledby="profile-tab">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Name</label>
                                        <input type="text" name="name" class="form-control"
                                            value="{{ old('name', $user->name) }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Email</label>
                                        <input type="email" name="email" class="form-control"
                                            value="{{ old('email', $user->email) }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Phone</label>
                                        <input type="text" name="phone" class="form-control"
                                            value="{{ old('phone', $user->phone) }}">
                                    </div>

                                    {{-- photo --}}
                                    <div class="col-md-12">
                                        <label for="avatar" class="form-label fw-semibold">Photo</label>
                                        <div class="image-upload-wrapper" id="uploadBox">
                                            <input type="file" id="avatar" name="avatar" accept="image/*"
                                                onchange="previewImage(event)">

                                            <!-- Upload Placeholder -->
                                            <div class="upload-content text-center {{ $user->avatar ? 'd-none' : '' }}"
                                                id="uploadContent">
                                                <i class="fa-solid fa-cloud-arrow-up fs-2 text-primary mb-2"></i>
                                                <h6 class="fw-bold mb-1">Click to upload or drag &amp; drop</h6>
                                                <p class="text-muted small mb-0">PNG, JPG, WEBP or GIF (Max: 2MB)</p>
                                            </div>

                                            <!-- Image Preview Container -->
                                            <div class="image-preview-container {{ $user->avatar ? '' : 'd-none' }}"
                                                id="previewContainer">
                                                <img id="imagePreview"
                                                    src="{{ $user->avatar ? $user->avatarUrl() : '#' }}"
                                                    alt="Image Preview">
                                                <button type="button" class="btn-remove" onclick="removeImage(event)">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tab ទី ២: Change Password -->
                            <div class="tab-pane fade {{ $openPw ? 'show active' : '' }}" id="change_pw"
                                role="tabpanel" aria-labelledby="password-tab">
                                <div class="row g-3">
                                    <!-- Current Password -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Current Password</label>
                                        <div class="input-group">
                                            <input type="password" name="current_password" id="current_password"
                                                class="form-control" autocomplete="current-password">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('current_password', this)">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- New Password -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">New Password</label>
                                        <div class="input-group">
                                            <input type="password" name="password" id="new_password"
                                                class="form-control" minlength="8" autocomplete="new-password">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('new_password', this)">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Confirm New Password -->
                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Confirm New Password</label>
                                        <div class="input-group">
                                            <input type="password" name="password_confirmation" id="confirm_password"
                                                class="form-control" minlength="8" autocomplete="new-password">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="togglePassword('confirm_password', this)">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <span class="text-muted small">Leave these three boxes empty if you do not want to
                                            change the password.</span>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <button type="submit" class="btn btn-primary mt-3">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save profile
                        </button>
                    </form>

                </div>
            </div>
        </div>

    </div>

    <script>
        // eye button: show / hide a password
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // show the chosen photo
        function previewImage(event) {
            const input = event.target;
            const uploadContent = document.getElementById('uploadContent');
            const previewContainer = document.getElementById('previewContainer');
            const preview = document.getElementById('imagePreview');

            if (input.files && input.files[0]) {
                if (input.files[0].size > 2 * 1024 * 1024) {
                    alert('The photo is bigger than 2MB.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();

                reader.onload = function(e) {
                    preview.src = e.target.result;
                    uploadContent.classList.add('d-none');
                    previewContainer.classList.remove('d-none');
                    document.getElementById('removeAvatar').value = '0';
                };

                reader.readAsDataURL(input.files[0]);
            }
        }

        // the X button: forget the chosen photo (a saved photo is deleted when you press Save)
        function removeImage(event) {
            event.preventDefault();
            event.stopPropagation();

            document.getElementById('avatar').value = ''; // the input is "avatar" here, not "logo"
            document.getElementById('imagePreview').src = '#';
            document.getElementById('previewContainer').classList.add('d-none');
            document.getElementById('uploadContent').classList.remove('d-none');
            document.getElementById('removeAvatar').value = '1';
        }

        // highlight the box while a file is dragged over it
        (function() {
            const box = document.getElementById('uploadBox');
            ['dragenter', 'dragover'].forEach(function(name) {
                box.addEventListener(name, function() {
                    box.classList.add('dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function(name) {
                box.addEventListener(name, function() {
                    box.classList.remove('dragover');
                });
            });
        })();
    </script>
@endsection