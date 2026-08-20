<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientContactLog;
use App\Models\ClientNote;
use App\Models\ClientPhoto;
use App\Models\ClientPreference;
use App\Models\Professional;
use App\Services\ClientInsightService;
use App\Services\RecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request, ClientInsightService $insights): View
    {
        $companyId = Auth::user()->company_id;
        $search = trim($request->string('q')->toString());
        $filter = $request->string('filter')->toString();

        $query = Client::with(['preference.preferredProfessional'])
            ->where('company_id', $companyId)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like);
                });
            });

        if ($filter === 'birthday') {
            $query->whereMonth('birth_date', now()->month);
        }
        if ($filter === 'inactive') {
            $query->where('active', false);
        } else {
            $query->where('active', true);
        }

        if (in_array($filter, ['return_due', 'loyal'], true)) {
            $allClients = $query->orderBy('name')->get();
            $allInsights = $insights->forClients($allClients);
            $filtered = $allClients->filter(function ($client) use ($allInsights, $filter) {
                $segment = $allInsights[$client->id]['segment'] ?? null;
                return $filter === 'return_due' ? in_array($segment, ['return_due', 'inactive'], true) : $segment === $filter;
            })->values();
            $page = max(1, (int) $request->integer('page', 1));
            $perPage = 20;
            $pageClients = $filtered->slice(($page - 1) * $perPage, $perPage)->values();
            $clients = new LengthAwarePaginator($pageClients, $filtered->count(), $perPage, $page, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
            $clientInsights = array_intersect_key($allInsights, array_flip($pageClients->pluck('id')->all()));
        } else {
            $clients = $query->orderBy('name')->paginate(20)->withQueryString();
            $clientInsights = $insights->forClients($clients->getCollection());
        }

        return view('clients.index', compact('clients', 'clientInsights', 'search', 'filter'));
    }

    public function show(Client $client, ClientInsightService $insights, RecurrenceService $recurrence): View
    {
        $this->authorizeCompany($client);
        $client->load([
            'preference.preferredProfessional',
            'photos.uploadedBy',
            'crmNotes.createdBy',
            'contactLogs.createdBy',
            'appointments.professional', 'appointments.service',
            'orders.professional', 'orders.items', 'orders.payments',
        ]);
        $professionals = Professional::where('company_id', $client->company_id)->where('active', true)->orderBy('name')->get();
        $insight = $insights->forClient($client);
        $recurrenceData = $recurrence->availableFor($client);
        return view('clients.show', compact('client', 'professionals', 'insight', 'recurrenceData'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'marketing_opt_in' => ['nullable', 'boolean'],
        ]);
        $companyId = Auth::user()->company_id;
        $exists = Client::where('company_id', $companyId)->where('phone', $data['phone'])->exists();
        if ($exists) return back()->withErrors(['phone' => 'Já existe um cliente com este telefone.'])->withInput();

        $marketing = $request->boolean('marketing_opt_in');
        $client = Client::create(['company_id' => $companyId, ...$data, 'marketing_opt_in' => $marketing, 'marketing_opt_in_at' => $marketing ? now() : null, 'active' => true]);
        return redirect()->route('clients.show', $client)->with('success', 'Cliente cadastrado. Complete a ficha de preferências.');
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeCompany($client);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', Rule::unique('clients', 'phone')->where('company_id', $client->company_id)->ignore($client->id)],
            'email' => ['nullable', 'email', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'active' => ['nullable', 'boolean'],
            'marketing_opt_in' => ['nullable', 'boolean'],
        ]);
        $data['active'] = $request->boolean('active');
        $marketing = $request->boolean('marketing_opt_in');
        if ($marketing !== (bool) $client->marketing_opt_in) {
            $data['marketing_opt_in'] = $marketing;
            $data['marketing_opt_in_at'] = $marketing ? now() : $client->marketing_opt_in_at;
            $data['marketing_opt_out_at'] = $marketing ? null : now();
        }
        $client->update($data);
        return back()->with('success', 'Dados do cliente atualizados.');
    }

    public function updatePreferences(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeCompany($client);
        $data = $request->validate([
            'preferred_professional_id' => ['nullable', Rule::exists('professionals', 'id')->where('company_id', $client->company_id)],
            'return_cycle_days_override' => ['nullable', 'integer', 'min:7', 'max:180'],
            'haircut_style' => ['nullable', 'string', 'max:180'],
            'sides_style' => ['nullable', 'string', 'max:180'],
            'top_style' => ['nullable', 'string', 'max:180'],
            'beard_style' => ['nullable', 'string', 'max:180'],
            'finish_style' => ['nullable', 'string', 'max:180'],
            'product_preferences' => ['nullable', 'string', 'max:1000'],
            'service_notes' => ['nullable', 'string', 'max:1500'],
        ]);
        ClientPreference::updateOrCreate(
            ['client_id' => $client->id],
            ['company_id' => $client->company_id, ...$data]
        );
        return back()->with('success', 'Preferências atualizadas.');
    }

    public function storeNote(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeCompany($client);
        $data = $request->validate([
            'note_type' => ['required', 'in:general,service,contact'],
            'content' => ['required', 'string', 'max:2000'],
        ]);
        ClientNote::create([
            'company_id' => $client->company_id,
            'client_id' => $client->id,
            'created_by_user_id' => Auth::id(),
            ...$data,
        ]);
        return back()->with('success', 'Observação adicionada ao histórico.');
    }

    public function destroyNote(Client $client, ClientNote $note): RedirectResponse
    {
        $this->authorizeCompany($client);
        abort_unless($note->client_id === $client->id && $note->company_id === $client->company_id, 404);
        $note->delete();
        return back()->with('success', 'Observação removida.');
    }

    public function storeContact(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeCompany($client);
        $data = $request->validate([
            'channel' => ['required', 'in:whatsapp,phone,email,in_person,other'],
            'direction' => ['required', 'in:outbound,inbound'],
            'subject' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'contacted_at' => ['required', 'date'],
        ]);
        ClientContactLog::create([
            'company_id' => $client->company_id,
            'client_id' => $client->id,
            'created_by_user_id' => Auth::id(),
            ...$data,
        ]);
        return back()->with('success', 'Contato registrado no CRM.');
    }

    public function storePhoto(Request $request, Client $client): RedirectResponse
    {
        $this->authorizeCompany($client);
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
            'caption' => ['nullable', 'string', 'max:180'],
            'taken_at' => ['nullable', 'date'],
        ]);
        $path = $request->file('photo')->store('clients/'.$client->company_id.'/'.$client->id, 'local');
        ClientPhoto::create([
            'company_id' => $client->company_id,
            'client_id' => $client->id,
            'disk' => 'local',
            'path' => $path,
            'caption' => $data['caption'] ?? null,
            'taken_at' => $data['taken_at'] ?? null,
            'uploaded_by_user_id' => Auth::id(),
        ]);
        return back()->with('success', 'Foto adicionada à ficha.');
    }

    public function photoFile(Client $client, ClientPhoto $photo)
    {
        $this->authorizeCompany($client);
        abort_unless($photo->client_id === $client->id && $photo->company_id === $client->company_id, 404);
        abort_unless(Storage::disk($photo->disk)->exists($photo->path), 404);
        return Storage::disk($photo->disk)->response($photo->path, null, ['Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroyPhoto(Client $client, ClientPhoto $photo): RedirectResponse
    {
        $this->authorizeCompany($client);
        abort_unless($photo->client_id === $client->id && $photo->company_id === $client->company_id, 404);
        Storage::disk($photo->disk)->delete($photo->path);
        $photo->delete();
        return back()->with('success', 'Foto removida.');
    }

    private function authorizeCompany(Client $client): void
    {
        abort_unless($client->company_id === Auth::user()->company_id, 404);
    }
}
