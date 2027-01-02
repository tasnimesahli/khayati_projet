<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\View\View;
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tailor = $request->user();
        $orders = $tailor->orders();
        return view('workshop.dashboard', [
            'stats' => [
                'clients' => $tailor->tailorClients()->count(),
                'orders' => (clone $orders)->count(),
                'active' => (clone $orders)->active()->count(),
                'completed' => (clone $orders)->where('status', 'completed')->count(),
                'delivered' => (clone $orders)->where('status', 'delivered')->count(),
                'pending_requests' => $tailor->receivedRequests()->pending()->count(),
                'revenue' => (float) (clone $orders)->sum('price'),
                'collected' => (float) (clone $orders)->sum('advance_payment'),
                'outstanding' => (float) (clone $orders)->sum('balance'),
            ],
            'recentOrders' => $tailor->orders()->with('tailorClient:id,name')->latest()->limit(5)->get(),
            'upcoming' => $tailor->orders()->with('tailorClient:id,name')->active()
                ->whereNotNull('delivery_date')->orderBy('delivery_date')->limit(5)->get(),
            'ordersTable' => $tailor->orders()->with('tailorClient:id,name,phone,linked_user_id')->latest()->limit(10)->get(),
            'clientsTable' => $tailor->tailorClients()->withCount('orders')->latest()->limit(10)->get(),
            'requestsTable' => $tailor->receivedRequests()->with('client:id,name,avatar_path,phone')->latest()->limit(10)->get(),
            'pendingModifications' => \App\Models\OrderModificationRequest::where('status', 'pending')
                ->whereHas('order', fn ($q) => $q->where('tailor_id', $tailor->id))
                ->with(['order:id,order_code,tailor_id', 'client:id,name'])->latest()->get(),
        ]);
    }
}
