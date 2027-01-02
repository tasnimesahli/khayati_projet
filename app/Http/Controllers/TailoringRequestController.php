<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreTailoringRequestRequest;
use App\Http\Requests\UpdateTailoringRequestRequest;
use App\Http\Requests\UpdateTailoringRequestStatusRequest;
use App\Models\TailoringRequest;
use App\Services\TailorDiscoveryService;
use App\Services\TailoringRequestService;
use App\Support\Cities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TailoringRequestController extends Controller
{
    public function __construct(
        private readonly TailoringRequestService $service,
        private readonly TailorDiscoveryService $discovery,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $user->isTailor()
            ? $user->receivedRequests()->with(['client:id,name,avatar_path,phone'])
            : $user->sentRequests()->with(['tailor:id,name,avatar_path,phone', 'tailor.tailorProfile', 'order']);
        return view('requests.index', [
            'requests' => $query->latest()->paginate(15)->withQueryString(),
            'isTailor' => $user->isTailor(),
            'cities' => Cities::ALL,
        ]);
    }

    public function store(StoreTailoringRequestRequest $request, string $slug): RedirectResponse
    {
        $tailor = $this->discovery->findBySlug($slug);
        $created = $this->service->create($request->user(), $tailor,
            $request->validated(), $request->file('inspiration_photo'));
        return redirect()->route('requests.show', $created)->with('status', __('marketplace.request_sent'));
    }

    public function show(Request $request, TailoringRequest $tailoringRequest): View
    {
        $this->authorize('view', $tailoringRequest);
        $tailoringRequest->load(['client:id,name,avatar_path,phone', 'tailor:id,name,avatar_path,phone', 'tailor.tailorProfile', 'order']);
        return view('requests.show', ['tailoringRequest' => $tailoringRequest, 'cities' => Cities::ALL]);
    }

    public function update(UpdateTailoringRequestRequest $request, TailoringRequest $tailoringRequest): RedirectResponse
    {
        $this->authorize('update', $tailoringRequest);
        $updated = $this->service->updatePending($tailoringRequest, $request->user(),
            $request->validated(), $request->file('inspiration_photo'));
        return redirect()->route('requests.show', $updated)->with('status', __('marketplace.request_updated'));
    }

    public function cancel(Request $request, TailoringRequest $tailoringRequest): RedirectResponse
    {
        $this->authorize('cancel', $tailoringRequest);
        $this->service->cancel($tailoringRequest, $request->user());
        return redirect()->route('requests.index')->with('status', __('marketplace.request_cancelled'));
    }

    public function respond(UpdateTailoringRequestStatusRequest $request, TailoringRequest $tailoringRequest): RedirectResponse
    {
        $this->authorize('respond', $tailoringRequest);
        $updated = $this->service->respond($tailoringRequest, $request->user(), $request->validated('status'));
        return redirect()->route('requests.show', $updated)
            ->with('status', __('marketplace.request_'.$updated->status.'_done'));
    }
}
