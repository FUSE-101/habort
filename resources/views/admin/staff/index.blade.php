@extends('layouts.app')

@section('title', 'Manage staff')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Admin · Staff</span>
        <h1>Manage staff</h1>
        <p class="lead">Create staff accounts, turn access on or off, and reset a demo password. Staff can receive parcels, update statuses and message customers.</p>
    </div>
</div>

<div class="split">
    <section aria-labelledby="staff-list-heading">
        <h2 id="staff-list-heading">Staff accounts</h2>
        @forelse ($staff as $member)
            <article class="admin-item">
                <div class="admin-item-head">
                    <div>
                        <strong>{{ $member->name }}</strong>
                        <div class="small muted">{{ $member->email }} · {{ $member->phone ?: 'no phone' }}</div>
                    </div>
                    <span class="badge {{ $member->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $member->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <p class="small muted mb-0">Added {{ \App\Support\Format::dateTime($member->created_at) }}</p>

                <details class="edit-panel">
                    <summary>Edit {{ $member->name }}’s account</summary>
                    <div class="edit-body">
                        <form method="POST" action="{{ route('admin.staff.update', $member) }}">
                            @csrf
                            <div class="field-row">
                                <div class="field">
                                    <label for="staff-name-{{ $member->id }}">Full name</label>
                                    <input id="staff-name-{{ $member->id }}" name="name" type="text" value="{{ $member->name }}" maxlength="100" required>
                                </div>
                                <div class="field">
                                    <label for="staff-email-{{ $member->id }}">Email</label>
                                    <input id="staff-email-{{ $member->id }}" name="email" type="email" value="{{ $member->email }}" maxlength="150" required>
                                </div>
                            </div>
                            <div class="field">
                                <label for="staff-phone-{{ $member->id }}">Phone</label>
                                <input id="staff-phone-{{ $member->id }}" name="phone" type="tel" value="{{ $member->phone }}" maxlength="30" required>
                            </div>
                            <input type="hidden" name="is_active" value="0">
                            <label class="check mb-2">
                                <input type="checkbox" name="is_active" value="1" @checked($member->is_active)>
                                <span>Account is active and can sign in</span>
                            </label>
                            <div class="field-row">
                                <div class="field">
                                    <label for="staff-password-{{ $member->id }}">New temporary password <span class="optional">(optional)</span></label>
                                    <input id="staff-password-{{ $member->id }}" name="password" type="password" autocomplete="new-password" minlength="8">
                                </div>
                                <div class="field">
                                    <label for="staff-password-confirm-{{ $member->id }}">Repeat new password</label>
                                    <input id="staff-password-confirm-{{ $member->id }}" name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
                                </div>
                            </div>
                            <p class="small muted">A new password needs at least 8 characters, with letters and numbers. Share it with staff in a safe way. This is demo data.</p>
                            <button type="submit" class="btn btn-primary btn-auto">Save staff account</button>
                        </form>
                    </div>
                </details>
            </article>
        @empty
            <div class="card"><p class="muted mb-0">No staff accounts yet.</p></div>
        @endforelse
    </section>

    <aside>
        <section class="card card-accent" aria-labelledby="new-staff-heading">
            <h2 id="new-staff-heading">Add a staff account</h2>
            <form method="POST" action="{{ route('admin.staff.store') }}">
                @csrf
                <div class="field">
                    <label for="new_staff_name">Full name</label>
                    <input id="new_staff_name" name="name" type="text" value="{{ old('name') }}" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="new_staff_email">Email</label>
                    <input id="new_staff_email" name="email" type="email" value="{{ old('email') }}" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="new_staff_phone">Phone</label>
                    <input id="new_staff_phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" required>
                </div>
                <div class="field">
                    <label for="new_staff_password">Password</label>
                    <input id="new_staff_password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                    <span class="field-hint">At least 8 characters, with letters and numbers.</span>
                </div>
                <div class="field">
                    <label for="new_staff_password_confirmation">Repeat password</label>
                    <input id="new_staff_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Create staff account</button>
            </form>
        </section>
        <div class="card card-flat mt-2">
            <p class="small muted mb-0">Admin accounts cannot be created from this screen. The demo admin is the sample account <span class="mono">admin@demo.hobort.test</span>.</p>
        </div>
    </aside>
</div>
@endsection
