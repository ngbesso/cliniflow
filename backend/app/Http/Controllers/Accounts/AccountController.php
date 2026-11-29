<?php

namespace App\Http\Controllers\Accounts;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Accounts\DeactivateAccount;
use App\Actions\Accounts\LastActiveAdmin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Accounts\StoreAccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

final class AccountController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AccountResource::collection(User::query()->orderBy('name')->get());
    }

    public function store(StoreAccountRequest $request, CreateAccount $createAccount): JsonResponse
    {
        $user = $createAccount(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->role(),
        );

        return (new AccountResource($user))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function deactivate(Request $request, User $user, DeactivateAccount $deactivateAccount): Response|JsonResponse
    {
        try {
            $deactivateAccount($user);
        } catch (LastActiveAdmin $exception) {
            return new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Sinon, la session courante serait réenregistrée à la fin de la requête.
        if ($request->user()?->is($user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
        }

        return response()->noContent();
    }
}
