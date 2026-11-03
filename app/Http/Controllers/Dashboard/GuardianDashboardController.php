<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\StudentTransferRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Guardian Dashboard Controller
 *
 * Provides the guardian's dashboard with children's enrollment and fee information.
 */
class GuardianDashboardController extends Controller
{
    /**
     * Display the guardian dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $children = $user->children()->with([
            'activeEnrollment.section.grade',
            'activeEnrollment.termResults',
        ])->get();

        $unpaidInvoices = FeeInvoice::where('guardian_id', $user->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('due_date')
            ->get();

        $stats = [
            'children_count' => $children->count(),
            'children' => $children,
            'unpaid_invoices' => $unpaidInvoices,
            'total_due' => $unpaidInvoices->sum(fn ($inv) => $inv->total_amount - $inv->paid_amount),
            'transfer_requests' => StudentTransferRequest::query()
                ->with('enrollment.user')
                ->whereHas('enrollment', fn ($query) => $query->whereIn('user_id', $children->modelKeys()))
                ->latest()
                ->get(),
        ];

        return view('dashboard.guardian.index', compact('stats'));
    }
}
