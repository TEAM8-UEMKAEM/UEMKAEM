<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeResolution;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Services\DisputeResolutionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DisputeController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $query = Dispute::with(['order', 'user', 'resolver'])
            ->latest('id');

        if ($status === 'active') {
            $query->whereIn('status', Dispute::ACTIVE_STATUSES);
        } elseif ($status === 'resolved') {
            $query->whereNotIn('status', Dispute::ACTIVE_STATUSES);
        } elseif (in_array($status, [
            Dispute::STATUS_PENDING_REVIEW,
            Dispute::STATUS_OPEN,
            Dispute::STATUS_FULL_REFUND,
            Dispute::STATUS_PARTIAL_REFUND,
            Dispute::STATUS_REJECTED,
        ], true)) {
            $query->where('status', $status);
        }

        $disputes = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => Dispute::count(),
            'pending_review' => Dispute::where('status', Dispute::STATUS_PENDING_REVIEW)->count(),
            'open' => Dispute::where('status', Dispute::STATUS_OPEN)->count(),
            'resolved' => Dispute::whereNotIn('status', Dispute::ACTIVE_STATUSES)->count(),
        ];

        return view('admin.disputes.index', compact('disputes', 'status', 'counts'));
    }

    public function show(Dispute $dispute)
    {
        $dispute->load([
            'order.items.artisan',
            'order.artisan',
            'order.revenueShares.artisan',
            'user',
            'resolver',
        ]);

        $evidences = $dispute->evidenceEntries();

        return view('admin.disputes.show', compact('dispute', 'evidences'));
    }

    public function evidence(Request $request, Dispute $dispute, int $index)
    {
        $entries = $dispute->evidenceEntries();
        if (! isset($entries[$index])) {
            abort(404);
        }

        $entry = $entries[$index];
        $path = $entry['path'];
        $filename = $entry['original_name'] ?: basename($path);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                if ($request->boolean('download')) {
                    return Storage::disk($disk)->download($path, $filename);
                }

                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }

    public function review(Dispute $dispute, DisputeResolutionService $service)
    {
        $service->markUnderReview($dispute);

        return redirect()
            ->route('admin.disputes.show', $dispute)
            ->with('success', "Sengketa {$dispute->ticket_code} ditandai sedang ditinjau.");
    }

    public function resolve(Request $request, Dispute $dispute, DisputeResolutionService $service)
    {
        $data = $request->validate([
            'resolution' => ['required', Rule::in([
                DisputeResolution::FULL_REFUND->value,
                DisputeResolution::PARTIAL_REFUND->value,
                DisputeResolution::REJECTED->value,
            ])],
            'refund_amount' => ['nullable', 'integer', 'min:1'],
            'resolution_note' => ['required', 'string', 'min:5', 'max:2000'],
        ], [], [
            'resolution' => 'Keputusan penyelesaian',
            'refund_amount' => 'Nominal refund sebagian',
            'resolution_note' => 'Catatan keputusan',
        ]);

        $resolution = DisputeResolution::from($data['resolution']);
        $refundAmount = isset($data['refund_amount']) && $data['refund_amount'] !== ''
            ? (int) $data['refund_amount']
            : null;

        $service->resolve($dispute, $resolution, $refundAmount, $data['resolution_note'], Auth::user());

        return redirect()
            ->route('admin.disputes.show', $dispute)
            ->with('success', "Sengketa {$dispute->ticket_code} berhasil diselesaikan ({$resolution->label()}).");
    }
}
