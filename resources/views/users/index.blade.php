@extends('layouts.app')
@section('title', 'User & Role Management')
@section('page_title', 'Users, Roles & Permissions')

@section('content')
<ul class="nav nav-tabs mb-4" id="userRoleTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#usersPane" type="button">
            <i class="bi bi-people me-1"></i>Staff Users ({{ $users->total() }})
        </button>
    </li>
    @if(auth()->user()->hasPermission('roles.manage'))
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="roles-tab" data-bs-toggle="tab" data-bs-target="#rolesPane" type="button">
            <i class="bi bi-shield-check me-1"></i>Roles &amp; Permissions ({{ $roles->count() }})
        </button>
    </li>
    @endif
</ul>

<div class="tab-content">
    <!-- Users Tab -->
    <div class="tab-pane fade show active" id="usersPane">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <form class="d-flex flex-wrap gap-2" method="GET">
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name or email...">
                            <select name="role_id" class="form-select form-select-sm" style="width: 150px;">
                                <option value="">All Roles</option>
                                @foreach($roles as $r)
                                    <option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm btn-outline-primary">Filter</button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                @forelse($users as $u)
                                <tr>
                                    <td class="fw-semibold">{{ $u->name }}<div class="small text-muted">{{ $u->phone }}</div></td>
                                    <td>{{ $u->email }}</td>
                                    <td><span class="badge bg-primary-subtle text-primary">{{ $u->roles->pluck('name')->join(', ') }}</span></td>
                                    <td><span class="badge bg-{{ $u->is_active ? 'success' : 'secondary' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">Edit</button>
                                        @if($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Archive this user?');">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Archive</button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>

                                <!-- Edit User Modal -->
                                <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="{{ route('users.update', $u) }}" class="modal-content">
                                            @csrf @method('PUT')
                                            <div class="modal-header"><h6 class="modal-title">Edit User: {{ $u->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                            <div class="modal-body row g-2">
                                                <div class="col-md-6"><label class="form-label small">Name *</label><input name="name" value="{{ $u->name }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-6"><label class="form-label small">Email *</label><input type="email" name="email" value="{{ $u->email }}" class="form-control form-control-sm" required></div>
                                                <div class="col-md-6"><label class="form-label small">Phone</label><input name="phone" value="{{ $u->phone }}" class="form-control form-control-sm"></div>
                                                <div class="col-md-6">
                                                    <label class="form-label small">Role *</label>
                                                    <select name="role_id" class="form-select form-select-sm" required>
                                                        @foreach($roles as $r)
                                                            <option value="{{ $r->id }}" @selected($u->roles->contains('id', $r->id))>{{ $r->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6"><label class="form-label small">New Password (optional)</label><input type="password" name="password" class="form-control form-control-sm"></div>
                                                <div class="col-md-6"><label class="form-label small">Confirm Password</label><input type="password" name="password_confirmation" class="form-control form-control-sm"></div>
                                                @if($u->id !== auth()->id())
                                                <div class="col-12 mt-2">
                                                    <input type="hidden" name="is_active" value="0">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="active{{ $u->id }}" @checked($u->is_active)>
                                                        <label class="form-check-label small" for="active{{ $u->id }}">Account Active</label>
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                            <div class="modal-footer"><button class="btn btn-primary btn-sm">Update User</button></div>
                                        </form>
                                    </div>
                                </div>
                                @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white">{{ $users->links() }}</div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Register Staff User</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('users.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small">Email *</label><input type="email" name="email" class="form-control form-control-sm" required></div>
                            <div class="mb-2"><label class="form-label small">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                            <div class="mb-2">
                                <label class="form-label small">Role *</label>
                                <select name="role_id" class="form-select form-select-sm" required>
                                    @foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="mb-2"><label class="form-label small">Password *</label><input type="password" name="password" class="form-control form-control-sm" required minlength="8"></div>
                            <div class="mb-3"><label class="form-label small">Confirm Password *</label><input type="password" name="password_confirmation" class="form-control form-control-sm" required minlength="8"></div>
                            <button class="btn btn-primary btn-sm w-100">Create User</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Roles & Permissions Tab -->
    @if(auth()->user()->hasPermission('roles.manage'))
    <div class="tab-pane fade" id="rolesPane">
        <div class="row g-4">
            <div class="col-lg-8">
                @foreach($roles as $role)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <strong>{{ $role->name }}</strong>
                            <span class="badge bg-light text-dark border ms-2">{{ $role->users_count }} user(s)</span>
                            <div class="small text-muted">{{ $role->description }}</div>
                        </div>
                        @if($role->slug !== 'admin' && $role->users_count === 0)
                        <form method="POST" action="{{ route('users.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete Role</button>
                        </form>
                        @endif
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('users.roles.permissions', $role) }}">
                            @csrf @method('PUT')
                            <div class="row g-2 mb-3">
                                @foreach($permissions as $module => $perms)
                                <div class="col-md-4">
                                    <div class="border rounded-2 p-2 h-100 bg-light">
                                        <div class="small fw-bold text-uppercase text-primary mb-1">{{ str_replace('_', ' ', $module) }}</div>
                                        @foreach($perms as $perm)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                id="rp_{{ $role->id }}_{{ $perm->id }}"
                                                @checked($role->permissions->contains('id', $perm->id))>
                                            <label class="form-check-label small" for="rp_{{ $role->id }}_{{ $perm->id }}">{{ $perm->name }}</label>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <button class="btn btn-sm btn-primary">Save Permissions for {{ $role->name }}</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Create Custom Role</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('users.roles.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small">Role Name *</label><input name="name" placeholder="e.g. Front Desk Lead" class="form-control form-control-sm" required></div>
                            <div class="mb-3"><label class="form-label small">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                            <button class="btn btn-primary btn-sm w-100">Create Role</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
