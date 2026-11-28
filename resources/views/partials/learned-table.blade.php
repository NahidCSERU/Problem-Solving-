@php($canRemove = $canRemove ?? false)

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col" class="ps-2 col-id">Problem ID</th>
                    <th scope="col">Problem</th>
                    <th scope="col" class="d-none d-md-table-cell col-date">Learned</th>
                    @if ($canRemove)
                        <th scope="col" class="text-end pe-2 col-actions">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($learned as $problem)
                    <tr>
                        <td class="ps-2">
                            <span class="font-monospace small text-muted">{{ $problem->id }}</span>
                        </td>

                        <td>
                            <a href="{{ route('problems.show', $problem) }}" class="fw-semibold text-body text-decoration-none">
                                {{ $problem->title }}
                            </a>
                            <div class="text-muted small text-truncate problem-snippet">
                                {{ Str::limit(strip_tags($problem->description), 80) }}
                            </div>
                            <div class="d-md-none text-muted problem-dates mt-1">
                                Learned {{ $problem->pivot->learned_at ? \Illuminate\Support\Carbon::parse($problem->pivot->learned_at)->format('M j, y') : $problem->pivot->created_at->format('M j, y') }}
                            </div>
                        </td>

                        <td class="d-none d-md-table-cell text-muted small text-nowrap">
                            {{ $problem->pivot->learned_at ? \Illuminate\Support\Carbon::parse($problem->pivot->learned_at)->format('M j, Y') : $problem->pivot->created_at->format('M j, Y') }}
                        </td>

                        @if ($canRemove)
                            <td class="text-end pe-2">
                                <form action="{{ route('problems.unlearn', $problem) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Remove this problem from your learned list?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            title="Remove from learned list"
                                            aria-label="Remove {{ $problem->title }} from learned list">
                                        <i class="bi bi-bookmark-dash"></i>
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canRemove ? 4 : 3 }}" class="text-center py-5">
                            <div class="text-muted">
                                <i class="bi bi-bookmark-plus fs-1 d-block mb-2 text-secondary"></i>
                                {{ $emptyMessage ?? 'No learned problems yet.' }}
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($learned->hasPages())
    <div class="d-flex justify-content-end mt-3">{{ $learned->links() }}</div>
@endif
