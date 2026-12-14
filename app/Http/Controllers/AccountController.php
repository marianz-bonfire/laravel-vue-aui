<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Self-service account endpoints for the settings pages.
 * Profile fields are edited through the regular users endpoint (api.users.update).
 */
class AccountController extends Controller
{
    public function updatePassword(Request $request): Response
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->password = $validated['password'];
        $user->setRememberToken(Str::random(60)); // invalidates remember-me cookies elsewhere
        $user->save();

        // Other devices must sign in again with the new password.
        $this->otherSessions($request)->delete();

        return response()->noContent();
    }

    /**
     * Active sessions of the signed-in user (requires SESSION_DRIVER=database).
     * Raw session ids never leave the server: each session is identified by a keyed hash.
     */
    public function sessions(Request $request): JsonResponse
    {
        $current = $request->session()->getId();

        $sessions = DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($s) => [
                'id' => $this->publicId($s->id),
                'ip_address' => $s->ip_address,
                'browser' => $this->browser((string) $s->user_agent),
                'platform' => $this->platform((string) $s->user_agent),
                'last_activity' => date(DATE_ATOM, $s->last_activity),
                'is_current' => $s->id === $current,
            ]);

        return response()->json($sessions);
    }

    public function destroySession(Request $request, string $session): Response
    {
        abort_if($session === $this->publicId($request->session()->getId()), 422, 'Use "Log out" to end the current session.');

        $id = DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->pluck('id')
            ->first(fn (string $id) => hash_equals($this->publicId($id), $session));

        abort_if($id === null, 404);

        DB::table(config('session.table'))->where('id', $id)->delete();

        return response()->noContent();
    }

    public function destroyOtherSessions(Request $request): Response
    {
        $this->otherSessions($request)->delete();

        return response()->noContent();
    }

    private function otherSessions(Request $request): Builder
    {
        return DB::table(config('session.table'))
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId());
    }

    private function publicId(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    private function browser(string $agent): string
    {
        foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $token => $name) {
            if (str_contains($agent, $token)) {
                return $name;
            }
        }

        return $agent === '' ? 'Unknown' : 'Other';
    }

    private function platform(string $agent): string
    {
        foreach (['Windows' => 'Windows', 'Android' => 'Android', 'iPhone' => 'iOS', 'iPad' => 'iOS', 'Mac OS' => 'macOS', 'Linux' => 'Linux'] as $token => $name) {
            if (str_contains($agent, $token)) {
                return $name;
            }
        }

        return 'Unknown';
    }
}
