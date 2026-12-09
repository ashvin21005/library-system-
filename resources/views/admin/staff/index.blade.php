@extends('layouts.dashboard')

@section('title', 'Staff accounts')

@section('content')
    <div class="page-heading">
        <p class="eyebrow">Admin tools</p>
        <h1>Staff accounts</h1>
    </div>
    <section class="content-panel">
        <div class="inventory-toolbar">
            <p>Staff accounts can use inventory, borrower and circulation tools, but cannot access Admin settings.</p>
            <a class="button" href="{{ route('admin.staff.create') }}">Add staff account</a>
        </div>
        <div class="table-scroll" role="region" aria-label="Staff accounts" tabindex="0">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Username</th>
                        <th scope="col">Email</th>
                        <th scope="col">Status</th>
                        <th scope="col">Password setup</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staffMembers as $staff)
                        <tr>
                            <td>{{ $staff->name }}</td>
                            <td>{{ $staff->username }}</td>
                            <td>{{ $staff->email ?: '—' }}</td>
                            <td>
                                @if ($staff->is_active)
                                    <span class="status-badge status-active">Active</span>
                                @else
                                    <span class="status-badge status-inactive">Inactive</span>
                                @endif
                            </td>
                            <td>
                                @if ($staff->must_change_password)
                                    <span class="status-badge status-open">Change required</span>
                                @else
                                    <span class="status-badge status-neutral">Set</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a class="button button-secondary" href="{{ route('admin.staff.edit', $staff) }}">Edit</a>
                                    @if ($staff->is_active)
                                        <button class="button button-danger" type="button" data-open-dialog="deactivate-staff-{{ $staff->id }}">Deactivate</button>
                                        <dialog class="confirm-dialog" id="deactivate-staff-{{ $staff->id }}" aria-labelledby="deactivate-staff-title-{{ $staff->id }}">
                                            <h2 id="deactivate-staff-title-{{ $staff->id }}">Deactivate staff access?</h2>
                                            <p>{{ $staff->name }} will no longer be able to sign in.</p>
                                            <form method="POST" action="{{ route('admin.staff.active', $staff) }}" data-disable-submit>
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="active" value="0">
                                                <div class="action-row">
                                                    <button class="button button-danger" type="submit">Deactivate account</button>
                                                    <button class="button button-secondary" type="button" data-close-dialog>Cancel</button>
                                                </div>
                                            </form>
                                        </dialog>
                                    @else
                                        <form method="POST" action="{{ route('admin.staff.active', $staff) }}" data-disable-submit>
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="active" value="1">
                                            <button class="button button-secondary" type="submit">Activate</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><span class="empty-state">No staff accounts have been created.</span></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav class="pagination-links" aria-label="Staff account pages">{{ $staffMembers->links() }}</nav>
    </section>
@endsection
