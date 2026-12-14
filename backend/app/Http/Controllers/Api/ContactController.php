<?php

namespace App\Http\Controllers\Api;

use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Http\Requests\UpdateContactStatusRequest;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 50);
        $query = Contact::query();

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($search = $request->string('search')->toString()) {
            $likeOp = config('database.default') === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp): void {
                $q->where('name', $likeOp, "%{$search}%")
                    ->orWhere('email', $likeOp, "%{$search}%")
                    ->orWhere('subject', $likeOp, "%{$search}%")
                    ->orWhere('message', $likeOp, "%{$search}%");
            });
        }

        return response()->json($query->latest()->paginate($perPage), 200);
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        if ($request->filled('website') || $request->filled('_hp')) {
            return response()->json(['message' => 'Pesan terkirim'], 201);
        }

        $validated = $request->validated();
        $validated['name'] = strip_tags(trim($validated['name']));
        if (! empty($validated['subject'])) {
            $validated['subject'] = strip_tags(trim($validated['subject']));
        }
        $validated['message'] = strip_tags(trim($validated['message']));
        $validated['status'] = ContactStatus::Unread->value;

        $contact = Contact::create($validated);

        return response()->json(['message' => 'Pesan terkirim', 'data' => $contact], 201);
    }

    public function show(Contact $contact): JsonResponse
    {
        return response()->json($contact, 200);
    }

    public function update(UpdateContactStatusRequest $request, Contact $contact): JsonResponse
    {
        $contact->update($request->validated());

        return response()->json($contact, 200);
    }

    public function destroy(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json(['message' => 'Pesan kontak berhasil dihapus'], 200);
    }
}
