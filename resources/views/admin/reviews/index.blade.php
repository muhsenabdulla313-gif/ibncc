@extends('layouts.admin')

@section('body')
<div class="container-fluid">
    <div class="page-inner">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
            <div>
                <h3 class="fw-bold mb-1">Product Reviews</h3>
                <p class="text-muted mb-0">Moderate verified customer product reviews and ratings.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Search Product or Customer</label>
                        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Product title, customer name, or review text...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Rating</label>
                        <select name="rating" class="form-select">
                            <option value="">All Ratings</option>
                            @for ($r = 5; $r >= 1; $r--)
                                <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>{{ $r }} Star{{ $r > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Approval Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
                            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                        <a href="{{ route('admin.reviews.index') }}" class="btn btn-light">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Verification</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviews as $review)
                            <tr>
                                <td>
                                    @if ($review->product)
                                        <a href="{{ route('products.show', $review->product->slug) }}" target="_blank" class="fw-semibold text-decoration-none">
                                            {{ $review->product->title }}
                                        </a>
                                    @else
                                        <span class="text-muted">Deleted Product</span>
                                    @endif
                                </td>
                                <td>{{ $review->user?->name ?? 'Customer' }}</td>
                                <td class="text-nowrap">
                                    <span class="text-warning">
                                        @for ($s = 1; $s <= 5; $s++)
                                            <i class="{{ $s <= $review->rating ? 'fa-solid fa-star' : 'fa-regular fa-star' }}"></i>
                                        @endfor
                                    </span>
                                    <small class="text-muted ms-1">({{ $review->rating }})</small>
                                </td>
                                <td style="max-width:300px;">
                                    @if ($review->title)
                                        <div class="fw-semibold small">{{ $review->title }}</div>
                                    @endif
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($review->review, 120) }}</div>
                                    @if (strlen($review->review) > 120)
                                        <button type="button" class="btn btn-link btn-sm p-0" data-bs-toggle="modal" data-bs-target="#revModal{{ $review->id }}">Read full</button>
                                        <div class="modal fade" id="revModal{{ $review->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">{{ $review->product?->title }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="mb-1"><strong>Customer:</strong> {{ $review->user?->name }}</p>
                                                        <p class="mb-2"><strong>Rating:</strong> {{ $review->rating }} / 5</p>
                                                        @if ($review->title)
                                                            <h6>{{ $review->title }}</h6>
                                                        @endif
                                                        <p class="mb-0" style="white-space:pre-line;">{{ $review->review }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($review->is_verified_purchase)
                                        <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Verified Purchase</span>
                                        @if ($review->order)
                                            <div class="small text-muted mt-1">{{ $review->order->order_no }}</div>
                                        @endif
                                    @else
                                        <span class="badge bg-secondary">Unverified</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($review->status === 'approved')
                                        <span class="badge bg-success">Approved</span>
                                    @elseif ($review->status === 'rejected')
                                        <span class="badge bg-danger">Rejected</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    @endif
                                </td>
                                <td class="small text-muted text-nowrap">{{ $review->created_at?->format('M d, Y') }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($review->status !== 'approved')
                                        <form method="POST" action="{{ route('admin.reviews.status', $review) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Approve"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                    @endif
                                    @if ($review->status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.reviews.status', $review) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Reject"><i class="fa-solid fa-ban"></i></button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="d-inline" data-confirm="Delete this review?" data-confirm-title="Delete Review?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No product reviews found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-3">
                    {{ $reviews->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
