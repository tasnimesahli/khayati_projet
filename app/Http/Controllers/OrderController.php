<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;
use App\Services\CodeSequenceService;
use App\Services\OrderService;
use App\Support\LikePattern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $service,
        private readonly CodeSequenceService $codes,
    ) {}
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $orders = $request->user()->orders()->with('tailorClient:id,name')
            ->when(in_array($status, Order::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($inner) => LikePattern::whereContains(
                LikePattern::whereContains(
                    LikePattern::whereContains($inner, 'order_code', $search),
                    'tracking_code', $search, 'or'),
                'clothing_type', $search, 'or')
                ->orWhereHas('tailorClient', fn ($c) => LikePattern::whereContains($c, 'name', $search))))
            ->latest()->paginate(12)->withQueryString();
        return view('workshop.orders.index', compact('orders', 'status', 'search'));
    }
    public function create(Request $request): View
    {
        return view('workshop.orders.create', [
            'clients' => $request->user()->tailorClients()->orderBy('name')->get(['id','name','phone']),
            'nextCode' => $this->codes->previewOrderCode(),
            'selectedClient' => $request->integer('client') ?: null,
        ]);
    }
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = $this->service->create($request->user(), $request->validated());
        return redirect()->route('orders.show', $order)->with('status', __('workshop.order_created'));
    }
    public function show(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load(['tailorClient.linkedUser:id,name,email','tailor:id,name,phone','statusHistory.changedBy:id,name','modificationRequests.client:id,name']);
        return view('workshop.orders.show', compact('order'));
    }
    public function edit(Request $request, Order $order): View
    {
        $this->authorize('update', $order);
        return view('workshop.orders.edit', [
            'order' => $order,
            'clients' => $request->user()->tailorClients()->orderBy('name')->get(['id','name','phone']),
        ]);
    }
    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        $this->service->update($order, $request->user(), $request->validated());
        return redirect()->route('orders.show', $order)->with('status', __('workshop.order_updated'));
    }
    public function destroy(Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);
        $this->service->delete($order);
        return redirect()->route('orders.index')->with('status', __('workshop.order_deleted'));
    }
    public function clientIndex(Request $request): View
    {
        $orders = Order::query()->with(['tailor:id,name,phone','tailor.tailorProfile','tailorClient:id,name,linked_user_id'])
            ->whereHas('tailorClient', fn ($q) => $q->where('linked_user_id', $request->user()->id))
            ->latest()->paginate(12);
        return view('workshop.client-orders.index', compact('orders'));
    }
    public function clientShow(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load(['tailorClient','tailor:id,name,phone','tailor.tailorProfile','statusHistory','modificationRequests']);
        $ownReview = \App\Models\Review::where('client_id', auth()->id())->where('tailor_id', $order->tailor_id)->latest()->first();
        return view('workshop.client-orders.show', compact('order', 'ownReview'));
    }
}
