<?php
namespace App\Http\Controllers;
use App\Http\Requests\LinkTailorClientRequest;
use App\Http\Requests\StoreTailorClientRequest;
use App\Http\Requests\UpdateTailorClientRequest;
use App\Models\TailorClient;
use App\Services\TailorClientService;
use App\Support\LikePattern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class TailorClientController extends Controller
{
    public function __construct(private readonly TailorClientService $service) {}
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $clients = $request->user()->tailorClients()->with('linkedUser:id,name,email')
            ->withCount('orders')
            ->when($search !== '', fn ($q) => $q->where(fn ($inner) => LikePattern::whereContains(
                LikePattern::whereContains(
                    LikePattern::whereContains($inner, 'name', $search),
                    'phone', $search, 'or'),
                'email', $search, 'or')))
            ->latest()->paginate(12)->withQueryString();
        return view('workshop.clients.index', compact('clients', 'search'));
    }
    public function create(): View { return view('workshop.clients.create'); }
    public function store(StoreTailorClientRequest $request): RedirectResponse
    {
        $client = $this->service->create($request->user(), $request->validated());
        return redirect()->route('clients.show', $client)->with('status', __('workshop.client_created'));
    }
    public function show(TailorClient $tailorClient): View
    {
        $this->authorize('view', $tailorClient);
        $tailorClient->load(['linkedUser:id,name,email,phone']);
        return view('workshop.clients.show', [
            'client' => $tailorClient,
            'orders' => $tailorClient->orders()->latest()->paginate(10),
        ]);
    }
    public function edit(TailorClient $tailorClient): View
    {
        $this->authorize('update', $tailorClient);
        return view('workshop.clients.edit', ['client' => $tailorClient]);
    }
    public function update(UpdateTailorClientRequest $request, TailorClient $tailorClient): RedirectResponse
    {
        $this->authorize('update', $tailorClient);
        $this->service->update($tailorClient, $request->validated());
        return redirect()->route('clients.show', $tailorClient)->with('status', __('workshop.client_updated'));
    }
    public function destroy(TailorClient $tailorClient): RedirectResponse
    {
        $this->authorize('delete', $tailorClient);
        $this->service->delete($tailorClient);
        return redirect()->route('clients.index')->with('status', __('workshop.client_deleted'));
    }
    public function link(LinkTailorClientRequest $request, TailorClient $tailorClient): RedirectResponse
    {
        $this->authorize('update', $tailorClient);
        $this->service->linkByEmail($tailorClient, $request->validated('email'));
        return back()->with('status', __('workshop.link_done'));
    }
    public function unlink(TailorClient $tailorClient): RedirectResponse
    {
        $this->authorize('update', $tailorClient);
        $this->service->unlink($tailorClient);
        return back()->with('status', __('workshop.unlink_done'));
    }
}
