<?php
namespace App\Http\Controllers;
use App\Http\Requests\RespondOrderModificationRequest;
use App\Http\Requests\StoreOrderModificationRequest;
use App\Models\Order;
use App\Models\OrderModificationRequest;
use App\Services\OrderModificationService;
use Illuminate\Http\RedirectResponse;

class OrderModificationController extends Controller
{
    public function __construct(private readonly OrderModificationService $service) {}

    public function store(StoreOrderModificationRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('view', $order);
        $this->service->request($order, $request->user(),
            $request->validated('message'), $request->validated('requested_date'));
        return back()->with('status', __('marketplace.modification_sent'));
    }

    public function respond(RespondOrderModificationRequest $request, OrderModificationRequest $modification): RedirectResponse
    {
        $updated = $this->service->respond($modification, $request->user(), $request->validated('status'));
        return back()->with('status', __('marketplace.modification_'.$updated->status.'_done'));
    }
}
