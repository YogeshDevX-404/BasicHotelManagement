@extends('layouts.app')
@section('title', 'Customers')
@section('page_title', 'Customer Directory')

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name, phone, email, ID...">
        <button class="btn btn-sm btn-outline-primary">Search</button>
    </form>
    @if(auth()->user()->hasPermission('customers.manage'))
    <a href="{{ route('customers.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Add Customer</a>
    @endif
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Phone</th><th>Email</th><th>ID Proof</th><th>Bookings</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
                @forelse($customers as $c)
                <tr>
                    <td><a href="{{ route('customers.show', $c) }}" class="fw-semibold text-decoration-none">{{ $c->full_name }}</a></td>
                    <td>{{ $c->phone }}</td>
                    <td>{{ $c->email ?? '-' }}</td>
                    <td>{{ $c->id_proof_type }} {{ $c->id_proof_number }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $c->bookings_count }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('customers.show', $c) }}" class="btn btn-sm btn-outline-secondary">History</a>
                        @if(auth()->user()->hasPermission('customers.manage'))
                        <a href="{{ route('customers.edit', $c) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $customers->links() }}</div>
</div>
@endsection
